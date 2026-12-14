<?php

namespace App\Services;

use App\Models\CentralArticle;
use Illuminate\Validation\ValidationException;

/** Prevents a stale editorial form from overwriting a newer article revision. */
final class CentralArticleConcurrencyGuard
{
    public function token(CentralArticle $article): string
    {
        return (int) ($article->editor_revision ?: 1).'|'.($article->updated_at?->format('Y-m-d H:i:s.uP') ?? '');
    }

    public function assertUnchanged(CentralArticle $article, ?string $expectedToken): void
    {
        $expectedToken = trim((string) $expectedToken);
        if ($expectedToken === '') {
            return;
        }

        $current = CentralArticle::query()->findOrFail($article->getKey());
        $currentToken = $this->token($current);

        if (! hash_equals($expectedToken, $currentToken)) {
            throw ValidationException::withMessages([
                'editor_loaded_at' => 'Artikel berubah sejak editor ini dibuka. Muat ulang artikel untuk melihat perubahan terbaru sebelum menyimpan.',
            ]);
        }
    }
}
