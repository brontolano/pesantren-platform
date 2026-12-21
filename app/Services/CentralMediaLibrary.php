<?php

namespace App\Services;

use App\Jobs\ScanCentralMediaFile;
use App\Models\CentralArticle;
use App\Models\CentralArticleMedia;
use App\Models\CentralMediaFile;
use App\Models\CentralMediaUploadAttempt;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CentralMediaLibrary
{
    public function storeUploadedFile(UploadedFile $file, ?int $userId = null, ?string $altText = null): CentralMediaFile
    {
        $scanner = app(CentralMediaScanner::class);
        $metadataExtractor = app(CentralMediaMetadataExtractor::class);
        $scanner->assertUploadAllowed();
        $mimeType = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        $acceptedMimes = (array) config('central_media.accepted_mimes', []);
        $maxBytes = $this->maxBytesForMime($mimeType);
        $metadataExtractor->assertUploadAllowedForMime($mimeType);

        if ($acceptedMimes !== [] && ! in_array($mimeType, $acceptedMimes, true)) {
            throw ValidationException::withMessages(['content' => 'Format file media pusat belum diizinkan.']);
        }

        if (($file->getSize() ?: 0) > $maxBytes) {
            throw ValidationException::withMessages(['content' => $this->fileSizeFailure($mimeType)]);
        }

        app(CentralMediaQuotaService::class)->ensureCapacity((int) ($file->getSize() ?: 0));

        $key = (string) Str::uuid();
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $directory = trim((string) config('central_media.directory', 'blog/media'), '/');
        $path = $directory.'/'.$key.'.'.strtolower($extension);
        $diskName = (string) config('central_media.disk', 'platform-private');
        $disk = Storage::disk($diskName);

        if (! $file->storeAs($directory, basename($path), $diskName) || ! $disk->exists($path)) {
            throw ValidationException::withMessages(['content' => 'File media pusat gagal disimpan.']);
        }

        try {
            return $this->registerStoredPath(
                $path,
                $file->getClientOriginalName() ?: basename($path),
                $userId,
                $altText,
            );
        } catch (Throwable $exception) {
            // Pre-registration checks can fail before registerStoredPath() enters
            // its transaction handler. Keep committed rows and their files when
            // a post-commit queue dispatch fails, but remove unregistered uploads.
            try {
                $isRegistered = CentralMediaFile::withTrashed()
                    ->where('disk', $diskName)
                    ->where('path', $path)
                    ->exists();
            } catch (Throwable) {
                $isRegistered = true;
            }

            if (! $isRegistered) {
                $disk->delete($path);
            }

            throw $exception;
        }
    }

    public function registerStoredPath(
        string $path,
        ?string $originalName = null,
        ?int $userId = null,
        ?string $altText = null,
        bool $preserveFileOnFailure = false,
    ): CentralMediaFile {
        $diskName = (string) config('central_media.disk', 'platform-private');
        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($path), 422);

        $mimeType = (string) $disk->mimeType($path);
        $acceptedMimes = (array) config('central_media.accepted_mimes', []);
        $maxBytes = $this->maxBytesForMime($mimeType);
        $size = (int) $disk->size($path);
        $metadataExtractor = app(CentralMediaMetadataExtractor::class);

        if ($acceptedMimes !== [] && ! in_array($mimeType, $acceptedMimes, true)) {
            $disk->delete($path);
            throw ValidationException::withMessages(['content' => 'Format file media pusat belum diizinkan.']);
        }

        if ($size > $maxBytes) {
            $disk->delete($path);
            throw ValidationException::withMessages(['content' => $this->fileSizeFailure($mimeType)]);
        }

        $existing = CentralMediaFile::withTrashed()
            ->where('disk', $diskName)
            ->where('path', $path)
            ->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                throw ValidationException::withMessages([
                    'upload' => 'Berkas media sudah pernah dihapus. Unggah ulang berkas tersebut.',
                ]);
            }

            return $existing;
        }

        $scanner = app(CentralMediaScanner::class);
        $scanner->assertUploadAllowed();
        $metadataExtractor->assertUploadAllowedForMime($mimeType);
        app(CentralMediaQuotaService::class)->ensureCapacity($size, $path);

        try {
            $media = DB::connection($this->centralConnection())->transaction(function () use ($disk, $diskName, $path, $originalName, $userId, $altText, $mimeType, $size, $scanner, $metadataExtractor): CentralMediaFile {
                $media = CentralMediaFile::query()->create([
                    'key' => (string) Str::uuid(),
                    'disk' => $diskName,
                    'path' => $path,
                    'original_name' => Str::limit($originalName ?: basename($path), 255, ''),
                    'mime_type' => $mimeType,
                    'size_bytes' => $size,
                    ...$this->imageDimensions($disk, $path, $mimeType),
                    'visibility' => 'private',
                    'status' => $this->requiresBackgroundProcessing($mimeType, $scanner, $metadataExtractor) ? 'scanning' : 'ready',
                    'alt_text' => $altText,
                    'uploaded_by_user_id' => $userId,
                ]);
                $actor = $userId !== null
                    ? User::on($this->centralConnection())->withoutGlobalScopes()->find($userId)
                    : null;
                app(AuditLogger::class)->log('platform.media.file_registered', $actor, $media, [
                    'media_id' => $media->getKey(),
                    'mime_type' => $media->mime_type,
                    'size_bytes' => (int) $media->size_bytes,
                    'status' => $media->status,
                ]);

                return $media;
            });
        } catch (Throwable $exception) {
            // A retry can race with another registration of the same temporary
            // path. Preserve the existing file/row instead of deleting it.
            $existing = CentralMediaFile::withTrashed()
                ->where('disk', $diskName)
                ->where('path', $path)
                ->first();

            if ($existing !== null && ! $existing->trashed()) {
                return $existing;
            }

            if (! $preserveFileOnFailure) {
                $disk->delete($path);
            }
            throw $exception;
        }

        // A queue dispatch failure must not delete a file whose database row
        // and audit record have already committed.
        $this->dispatchProcessingIfNeeded($media, $scanner, $metadataExtractor);

        return $media;
    }

    /**
     * Register paths uploaded by a multi-file form independently.
     *
     * @param  array<int, string>  $paths
     * @param  array<string|int, mixed>  $originalNames
     * @return array{created: array<int, CentralMediaFile>, failures: array<string, string>, retry_tokens: array<string, string>}
     */
    public function registerStoredPaths(
        array $paths,
        array $originalNames = [],
        ?int $userId = null,
        ?string $altText = null,
    ): array {
        $paths = array_values(array_unique(array_filter(
            $paths,
            static fn (mixed $path): bool => is_string($path) && $path !== '',
        )));
        if ($paths === []) {
            throw ValidationException::withMessages(['upload' => 'Pilih setidaknya satu berkas media.']);
        }

        $diskName = (string) config('central_media.disk', 'platform-private');
        $disk = Storage::disk($diskName);
        $created = [];
        $failures = [];
        $retryTokens = [];

        foreach ($paths as $index => $path) {
            $originalName = $originalNames[$path] ?? $originalNames[$index] ?? basename($path);
            $originalName = is_string($originalName) && $originalName !== '' ? $originalName : basename($path);
            $attempt = $this->createUploadAttempt($path, $originalName, $userId, $altText);

            try {
                if (! $disk->exists($path)) {
                    throw ValidationException::withMessages(['upload' => 'Berkas media tidak ditemukan atau sudah kedaluwarsa.']);
                }

                $media = $this->registerStoredPath(
                    $path,
                    $originalName,
                    $userId,
                    $altText,
                    true,
                );
                $created[] = $media;
                $attempt->forceFill([
                    'status' => 'registered',
                    'attempts' => 1,
                    'central_media_file_id' => $media->getKey(),
                    'failure_reason' => null,
                ])->save();
            } catch (Throwable $exception) {
                $retryable = $this->isRetryableRegistrationFailure($exception, $disk, $path);
                if (! $retryable) {
                    $disk->delete($path);
                }

                $message = $this->mediaRegistrationFailure($exception);
                $failures[$path] = $this->mediaRegistrationFailure($exception);
                $attempt->forceFill([
                    'status' => $retryable
                        ? CentralMediaUploadAttempt::STATUS_FAILED
                        : CentralMediaUploadAttempt::STATUS_REJECTED,
                    'attempts' => 1,
                    'failure_reason' => $message,
                ])->save();

                if ($retryable) {
                    $retryTokens[$path] = $attempt->token;
                }
            }
        }

        if ($created === []) {
            throw ValidationException::withMessages([
                'upload' => 'Tidak ada berkas media yang berhasil disimpan. '.implode(' ', array_values($failures)),
            ]);
        }

        return ['created' => $created, 'failures' => $failures, 'retry_tokens' => $retryTokens];
    }

    /**
     * Retry one transient registration without re-registering files that already
     * succeeded. The token is scoped to the uploader and expires automatically.
     *
     * @return array{status: string, media: CentralMediaFile|null, message: string}
     */
    public function retryRegistration(string $token, ?int $userId = null): array
    {
        $attempt = CentralMediaUploadAttempt::query()->where('token', $token)->first();

        if ($attempt === null) {
            throw ValidationException::withMessages(['upload' => 'Token retry media tidak ditemukan.']);
        }

        if ($userId !== null && $attempt->uploaded_by_user_id !== null && $attempt->uploaded_by_user_id !== $userId) {
            abort(403);
        }

        if ($attempt->status === CentralMediaUploadAttempt::STATUS_REGISTERED) {
            return [
                'status' => CentralMediaUploadAttempt::STATUS_REGISTERED,
                'media' => $attempt->media,
                'message' => 'Media sudah berhasil didaftarkan.',
            ];
        }

        if ($attempt->status === CentralMediaUploadAttempt::STATUS_REJECTED) {
            return [
                'status' => CentralMediaUploadAttempt::STATUS_REJECTED,
                'media' => null,
                'message' => $attempt->failure_reason ?: 'Berkas ditolak secara permanen. Unggah ulang berkas tersebut.',
            ];
        }

        if ($attempt->status === CentralMediaUploadAttempt::STATUS_EXHAUSTED) {
            return [
                'status' => CentralMediaUploadAttempt::STATUS_EXHAUSTED,
                'media' => null,
                'message' => $attempt->failure_reason ?: 'Batas percobaan retry media sudah tercapai. Unggah ulang berkas tersebut.',
            ];
        }

        if ($attempt->expires_at?->isPast()) {
            $attempt->forceFill([
                'status' => CentralMediaUploadAttempt::STATUS_EXPIRED,
                'failure_reason' => 'Berkas media sudah kedaluwarsa. Unggah ulang berkas tersebut.',
            ])->save();

            return [
                'status' => CentralMediaUploadAttempt::STATUS_EXPIRED,
                'media' => null,
                'message' => 'Berkas media sudah kedaluwarsa. Unggah ulang berkas tersebut.',
            ];
        }

        $maxAttempts = max(1, (int) config('central_media.registration_retry_max_attempts', 3));
        if ($attempt->attempts >= $maxAttempts) {
            $message = 'Batas percobaan retry media sudah tercapai. Unggah ulang berkas tersebut.';
            $attempt->forceFill([
                'status' => CentralMediaUploadAttempt::STATUS_EXHAUSTED,
                'failure_reason' => $message,
            ])->save();

            return [
                'status' => CentralMediaUploadAttempt::STATUS_EXHAUSTED,
                'media' => null,
                'message' => $message,
            ];
        }

        $disk = Storage::disk($attempt->disk);
        if (! $disk->exists($attempt->path)) {
            $attempt->forceFill([
                'status' => CentralMediaUploadAttempt::STATUS_EXPIRED,
                'failure_reason' => 'Berkas media sudah kedaluwarsa. Unggah ulang berkas tersebut.',
            ])->save();

            return [
                'status' => CentralMediaUploadAttempt::STATUS_EXPIRED,
                'media' => null,
                'message' => 'Berkas media sudah kedaluwarsa. Unggah ulang berkas tersebut.',
            ];
        }

        $attempt->increment('attempts');
        $attempt->refresh();

        try {
            $media = $this->registerStoredPath(
                $attempt->path,
                $attempt->original_name,
                $attempt->uploaded_by_user_id,
                $attempt->alt_text,
                true,
            );
            $attempt->forceFill([
                'status' => CentralMediaUploadAttempt::STATUS_REGISTERED,
                'central_media_file_id' => $media->getKey(),
                'failure_reason' => null,
            ])->save();

            return ['status' => CentralMediaUploadAttempt::STATUS_REGISTERED, 'media' => $media, 'message' => 'Media berhasil didaftarkan.'];
        } catch (Throwable $exception) {
            $retryable = $this->isRetryableRegistrationFailure($exception, $disk, $attempt->path);
            if (! $retryable) {
                $disk->delete($attempt->path);
            }
            $message = $this->mediaRegistrationFailure($exception);
            $status = ! $retryable
                ? CentralMediaUploadAttempt::STATUS_REJECTED
                : ($attempt->attempts >= $maxAttempts
                    ? CentralMediaUploadAttempt::STATUS_EXHAUSTED
                    : CentralMediaUploadAttempt::STATUS_FAILED);
            $attempt->forceFill([
                'status' => $status,
                'failure_reason' => $status === CentralMediaUploadAttempt::STATUS_EXHAUSTED
                    ? 'Batas percobaan retry media sudah tercapai. Unggah ulang berkas tersebut.'
                    : $message,
            ])->save();

            return [
                'status' => $status,
                'media' => null,
                'message' => $status === CentralMediaUploadAttempt::STATUS_EXHAUSTED
                    ? 'Batas percobaan retry media sudah tercapai. Unggah ulang berkas tersebut.'
                    : $message,
            ];
        }
    }

    public function syncFeaturedReference(CentralArticle $article, string $version, ?int $mediaId): void
    {
        abort_unless(in_array($version, ['draft', 'published'], true), 500);

        CentralArticleMedia::query()
            ->where('central_article_id', $article->getKey())
            ->where('usage', 'cover')
            ->where('version', $version)
            ->delete();

        if ($mediaId === null || ! CentralMediaFile::query()->whereKey($mediaId)->exists()) {
            return;
        }

        CentralArticleMedia::query()->create([
            'central_article_id' => $article->getKey(),
            'central_media_file_id' => $mediaId,
            'usage' => 'cover',
            'version' => $version,
        ]);
    }

    public function findByKey(?string $key): ?CentralMediaFile
    {
        return filled($key) ? CentralMediaFile::query()->where('key', $key)->first() : null;
    }

    /** @return array<int, string> */
    public function extractKeys(mixed $content): array
    {
        $keys = [];

        if (is_array($content)) {
            $this->walkDocument($content, $keys);
        } elseif (is_string($content)) {
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                $this->walkDocument($decoded, $keys);
            } else {
                preg_match_all('/data-id=["\']([^"\']+)["\']/i', $content, $matches);
                $keys = array_merge($keys, $matches[1] ?? []);
            }
        }

        return array_values(array_unique(array_filter(
            $keys,
            fn (mixed $key): bool => is_string($key) && Str::isUuid($key),
        )));
    }

    public function syncArticleReferences(CentralArticle $article, string $version, mixed $content): void
    {
        abort_unless(in_array($version, ['draft', 'published'], true), 500);

        $keys = $this->extractKeys($content);
        $mediaIds = CentralMediaFile::query()->whereIn('key', $keys)->pluck('id')->all();

        CentralArticleMedia::query()
            ->where('central_article_id', $article->getKey())
            ->where('version', $version)
            ->delete();

        foreach ($mediaIds as $mediaId) {
            CentralArticleMedia::query()->create([
                'central_article_id' => $article->getKey(),
                'central_media_file_id' => $mediaId,
                'usage' => 'body',
                'version' => $version,
            ]);
        }
    }

    public function isPublishedForArticle(CentralArticle $article, string $key): bool
    {
        if (! $article->published_at || $article->published_at->isFuture() || ! in_array($article->status, ['published', 'scheduled'], true)) {
            return false;
        }

        $media = $this->findByKey($key);

        return $media !== null && $media->status === 'ready' && CentralArticleMedia::query()
            ->where('central_article_id', $article->getKey())
            ->where('central_media_file_id', $media->getKey())
            ->where('version', 'published')
            ->exists();
    }

    /** Reject publishing content that still references an unscanned media item. */
    public function assertPublishableContent(mixed $content, ?int $featuredMediaId = null): void
    {
        $keys = $this->extractKeys($content);
        $mediaIds = $keys === []
            ? []
            : CentralMediaFile::query()->whereIn('key', $keys)->pluck('id')->all();

        if ($featuredMediaId !== null) {
            $mediaIds[] = $featuredMediaId;
        }

        $mediaIds = array_values(array_unique(array_map('intval', $mediaIds)));
        if ($mediaIds === []) {
            return;
        }

        if (CentralMediaFile::query()->whereIn('id', $mediaIds)->where('status', '!=', 'ready')->exists()) {
            throw ValidationException::withMessages([
                'content' => 'Artikel belum dapat diterbitkan karena ada media yang masih dipindai atau ditolak.',
            ]);
        }
    }

    public function url(string $key): string
    {
        return route('public.blog.media', ['key' => $key]);
    }

    /** @param array<string, mixed> $node */
    private function walkDocument(array $node, array &$keys): void
    {
        if (($node['type'] ?? null) === 'image' && filled($node['attrs']['id'] ?? null)) {
            $keys[] = (string) $node['attrs']['id'];
        }

        if (($node['type'] ?? null) === 'customBlock' && filled($node['attrs']['config']['media_key'] ?? null)) {
            $keys[] = (string) $node['attrs']['config']['media_key'];
        }

        if (($node['type'] ?? null) === 'customBlock' && is_array($node['attrs']['config']['media_keys'] ?? null)) {
            foreach ($node['attrs']['config']['media_keys'] as $key) {
                if (is_string($key)) {
                    $keys[] = $key;
                }
            }
        }

        if (($node['type'] ?? null) === 'customBlock' && is_array($node['attrs']['config']['items'] ?? null)) {
            foreach ($node['attrs']['config']['items'] as $item) {
                if (is_array($item) && is_string($item['media_key'] ?? null)) {
                    $keys[] = $item['media_key'];
                }
            }
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $this->walkDocument($value, $keys);
            }
        }
    }

    /** @return array{width: int|null, height: int|null} */
    private function imageDimensions(object $disk, string $path, string $mimeType): array
    {
        if (! str_starts_with($mimeType, 'image/')) {
            return ['width' => null, 'height' => null];
        }

        try {
            $size = @getimagesizefromstring((string) $disk->get($path));

            return [
                'width' => is_array($size) ? (int) ($size[0] ?? 0) ?: null : null,
                'height' => is_array($size) ? (int) ($size[1] ?? 0) ?: null : null,
            ];
        } catch (Throwable) {
            return ['width' => null, 'height' => null];
        }
    }

    private function mediaRegistrationFailure(Throwable $exception): string
    {
        if ($exception instanceof ValidationException) {
            $message = collect($exception->errors())->flatten()->first();

            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return 'Berkas ditolak saat validasi atau gagal disimpan.';
    }

    private function createUploadAttempt(string $path, string $originalName, ?int $userId, ?string $altText): CentralMediaUploadAttempt
    {
        return CentralMediaUploadAttempt::query()->create([
            'token' => Str::random(64),
            'disk' => (string) config('central_media.disk', 'platform-private'),
            'path' => $path,
            'original_name' => Str::limit($originalName, 255, ''),
            'alt_text' => $altText,
            'status' => 'pending',
            'attempts' => 0,
            'uploaded_by_user_id' => $userId,
            'expires_at' => now()->addHours(max(1, (int) config('central_media.registration_retry_ttl_hours', 24))),
        ]);
    }

    private function isRetryableRegistrationFailure(Throwable $exception, object $disk, string $path): bool
    {
        if ($exception instanceof ValidationException || $exception instanceof HttpExceptionInterface) {
            return false;
        }

        return $disk->exists($path);
    }

    private function maxBytesForMime(string $mimeType): int
    {
        $limits = (array) config('central_media.limits_mb', []);
        $megabytes = null;

        foreach ($limits as $type => $limit) {
            if (($type === 'image' && str_starts_with($mimeType, 'image/'))
                || ($type === 'audio' && str_starts_with($mimeType, 'audio/'))
                || ($type === 'video' && str_starts_with($mimeType, 'video/'))
                || $type === $mimeType) {
                $megabytes = (int) $limit;
                break;
            }
        }

        $megabytes ??= (int) config('central_media.max_file_mb', 50);

        return max(1, $megabytes) * 1024 * 1024;
    }

    private function fileSizeFailure(string $mimeType): string
    {
        $bytes = $this->maxBytesForMime($mimeType);
        $megabytes = (int) floor($bytes / 1024 / 1024);

        return "Ukuran file media pusat untuk {$mimeType} melebihi batas {$megabytes} MB.";
    }

    private function requiresBackgroundProcessing(
        string $mimeType,
        CentralMediaScanner $scanner,
        CentralMediaMetadataExtractor $metadataExtractor,
    ): bool {
        return $scanner->requiresScan()
            || ($metadataExtractor->needsDuration($mimeType)
                && strtolower((string) config('central_media.metadata.driver', 'disabled')) !== 'disabled');
    }

    private function dispatchProcessingIfNeeded(
        CentralMediaFile $media,
        CentralMediaScanner $scanner,
        CentralMediaMetadataExtractor $metadataExtractor,
    ): void {
        if ($this->requiresBackgroundProcessing($media->mime_type, $scanner, $metadataExtractor)) {
            ScanCentralMediaFile::dispatch($media->getKey());
        }
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }
}
