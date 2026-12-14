<?php

namespace App\Filament\Resources\CentralArticles\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

trait ValidatesCentralArticleSchedule
{
    /** @param array<string, mixed> $data */
    protected function assertCentralArticlePublicationData(array $data): void
    {
        $status = (string) ($data['status'] ?? 'draft');

        if (! in_array($status, ['published', 'scheduled'], true)) {
            return;
        }

        $errors = [];

        if (blank(trim((string) ($data['title'] ?? '')))) {
            $errors['title'] = 'Judul wajib diisi sebelum artikel diterbitkan.';
        }

        if (blank(trim((string) ($data['slug'] ?? '')))) {
            $errors['slug'] = 'Slug URL wajib diisi sebelum artikel diterbitkan.';
        }

        $content = html_entity_decode(strip_tags((string) ($data['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $content = preg_replace('/\s+/u', '', $content) ?? $content;

        if ($content === '') {
            $errors['content'] = 'Isi artikel wajib diisi sebelum artikel diterbitkan.';
        }

        if ($status === 'scheduled') {
            try {
                $value = $data['published_at'] ?? null;
                $scheduledAt = $value instanceof CarbonInterface
                    ? Carbon::instance($value)
                    : (filled($value) ? Carbon::parse((string) $value) : null);

                if ($scheduledAt === null || ! $scheduledAt->isFuture()) {
                    $errors['published_at'] = 'Waktu jadwal harus berada di masa depan.';
                }
            } catch (\Throwable) {
                $errors['published_at'] = 'Waktu jadwal tidak valid.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(
                collect($errors)->mapWithKeys(fn (string $message, string $key): array => ["data.{$key}" => $message])->all(),
            );
        }
    }

}
