<?php

namespace Modules\AI\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\AI\Models\PlatformKnowledgeAudit;
use Modules\AI\Models\PlatformKnowledgeSource;
use RuntimeException;

/** Lifecycle approval knowledge resmi platform, terpisah dari korpus tenant. */
class PlatformKnowledgeApprovalService
{
    public function __construct(private readonly DatabaseManager $database) {}

    public function createDraft(?User $actor, string $title, string $content, ?string $sourceKey = null): PlatformKnowledgeSource
    {
        $title = trim($title);
        $content = trim($content);

        if ($title === '' || $content === '') {
            throw ValidationException::withMessages(['content' => 'Judul dan isi knowledge wajib diisi.']);
        }

        return $this->database->connection($this->connection())->transaction(function () use ($actor, $title, $content, $sourceKey): PlatformKnowledgeSource {
            $source = PlatformKnowledgeSource::query()->create([
                'source_key' => $sourceKey !== null && Str::isUuid($sourceKey) ? $sourceKey : (string) Str::uuid(),
                'version' => 1,
                'title' => $title,
                'content' => $content,
                'content_hash' => hash('sha256', $title."\n".$content),
                'status' => PlatformKnowledgeSource::STATUS_DRAFT,
                'created_by_user_id' => $actor?->getAuthIdentifier(),
            ]);

            $this->audit($source, 'created', null, $source->status, $actor);

            return $source;
        });
    }

    public function createRevision(PlatformKnowledgeSource $source, ?User $actor, string $title, string $content): PlatformKnowledgeSource
    {
        if ($source->status !== PlatformKnowledgeSource::STATUS_APPROVED) {
            throw new RuntimeException('Revisi hanya dapat dibuat dari knowledge yang sudah disetujui.');
        }

        $title = trim($title);
        $content = trim($content);
        if ($title === '' || $content === '') {
            throw ValidationException::withMessages(['content' => 'Judul dan isi knowledge wajib diisi.']);
        }

        return $this->database->connection($this->connection())->transaction(function () use ($source, $actor, $title, $content): PlatformKnowledgeSource {
            $latestVersion = (int) (PlatformKnowledgeSource::query()
                ->where('source_key', $source->source_key)
                ->orderByDesc('version')
                ->lockForUpdate()
                ->value('version') ?? 0);

            $revision = PlatformKnowledgeSource::query()->create([
                'source_key' => $source->source_key,
                'version' => $latestVersion + 1,
                'title' => $title,
                'content' => $content,
                'content_hash' => hash('sha256', $title."\n".$content),
                'status' => PlatformKnowledgeSource::STATUS_DRAFT,
                'created_by_user_id' => $actor?->getAuthIdentifier(),
                'meta' => $source->meta,
            ]);
            $this->audit($revision, 'revision_created', null, $revision->status, $actor, 'Revisi dari versi '.$source->version);

            return $revision;
        });
    }

    public function submit(PlatformKnowledgeSource $source, ?User $actor): PlatformKnowledgeSource
    {
        return $this->database->connection($this->connection())->transaction(function () use ($source, $actor): PlatformKnowledgeSource {
            $source = PlatformKnowledgeSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $from = $source->status;
            $this->transition($source, [PlatformKnowledgeSource::STATUS_DRAFT, PlatformKnowledgeSource::STATUS_REJECTED], PlatformKnowledgeSource::STATUS_PENDING_APPROVAL);

            $source->forceFill([
                'status' => PlatformKnowledgeSource::STATUS_PENDING_APPROVAL,
                'submitted_by_user_id' => $actor?->getAuthIdentifier(),
                'submitted_at' => now(),
                'rejection_reason' => null,
                'rejected_by_user_id' => null,
                'rejected_at' => null,
            ])->save();
            $this->audit($source, 'submitted', $from, $source->status, $actor);

            return $source->fresh();
        });
    }

    public function approve(PlatformKnowledgeSource $source, User $actor): PlatformKnowledgeSource
    {
        $this->transition($source, [PlatformKnowledgeSource::STATUS_PENDING_APPROVAL], PlatformKnowledgeSource::STATUS_APPROVED);

        if ((int) $source->created_by_user_id === (int) $actor->getAuthIdentifier()) {
            throw new AuthorizationException('Knowledge harus disetujui oleh pengguna yang berbeda dari pembuatnya.');
        }

        return $this->database->connection($this->connection())->transaction(function () use ($source, $actor): PlatformKnowledgeSource {
            $from = $source->status;
            $previouslyApproved = PlatformKnowledgeSource::query()
                ->where('source_key', $source->source_key)
                ->where('status', PlatformKnowledgeSource::STATUS_APPROVED)
                ->where('id', '<>', $source->getKey())
                ->lockForUpdate()
                ->get();

            foreach ($previouslyApproved as $previous) {
                $previous->forceFill([
                    'status' => PlatformKnowledgeSource::STATUS_REVOKED,
                    'revoked_at' => now(),
                ])->save();
                $this->audit($previous, 'revoked', PlatformKnowledgeSource::STATUS_APPROVED, $previous->status, $actor, 'Digantikan oleh versi '.$source->version);
            }

            $source->forceFill([
                'status' => PlatformKnowledgeSource::STATUS_APPROVED,
                'approved_by_user_id' => $actor->getAuthIdentifier(),
                'approved_at' => now(),
                'rejection_reason' => null,
                'rejected_by_user_id' => null,
                'rejected_at' => null,
            ])->save();
            $this->audit($source, 'approved', $from, $source->status, $actor);

            return $source->fresh();
        });
    }

    public function reject(PlatformKnowledgeSource $source, User $actor, string $reason): PlatformKnowledgeSource
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penolakan wajib diisi.']);
        }

        return $this->database->connection($this->connection())->transaction(function () use ($source, $actor, $reason): PlatformKnowledgeSource {
            $source = PlatformKnowledgeSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $from = $source->status;
            $this->transition($source, [PlatformKnowledgeSource::STATUS_PENDING_APPROVAL], PlatformKnowledgeSource::STATUS_REJECTED);
            $source->forceFill([
                'status' => PlatformKnowledgeSource::STATUS_REJECTED,
                'rejected_by_user_id' => $actor->getAuthIdentifier(),
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ])->save();
            $this->audit($source, 'rejected', $from, $source->status, $actor, $reason);

            return $source->fresh();
        });
    }

    public function revoke(PlatformKnowledgeSource $source, User $actor, string $reason): PlatformKnowledgeSource
    {
        return $this->database->connection($this->connection())->transaction(function () use ($source, $actor, $reason): PlatformKnowledgeSource {
            $source = PlatformKnowledgeSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $from = $source->status;
            $this->transition($source, [PlatformKnowledgeSource::STATUS_APPROVED], PlatformKnowledgeSource::STATUS_REVOKED);
            $source->forceFill(['status' => PlatformKnowledgeSource::STATUS_REVOKED, 'revoked_at' => now()])->save();
            $this->audit($source, 'revoked', $from, $source->status, $actor, trim($reason) ?: null);

            return $source->fresh();
        });
    }

    private function transition(PlatformKnowledgeSource $source, array $allowed, string $to): void
    {
        if (! in_array($source->status, $allowed, true)) {
            throw new RuntimeException("Knowledge berstatus '{$source->status}' tidak dapat menjadi '{$to}'.");
        }
    }

    private function audit(PlatformKnowledgeSource $source, string $action, ?string $from, ?string $to, ?User $actor, ?string $note = null): void
    {
        PlatformKnowledgeAudit::query()->create([
            'platform_knowledge_source_id' => $source->getKey(),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor?->getAuthIdentifier(),
            'note' => $note,
            'meta' => ['content_hash' => $source->content_hash, 'version' => $source->version],
            'created_at' => now(),
        ]);
    }

    private function connection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }
}
