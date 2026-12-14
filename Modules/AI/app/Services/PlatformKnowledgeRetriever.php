<?php

namespace Modules\AI\Services;

use Illuminate\Database\QueryException;
use Modules\AI\Models\PlatformKnowledgeSource;

/** Membaca hanya knowledge resmi platform yang approved dari koneksi central. */
class PlatformKnowledgeRetriever
{
    /** @return array{available: bool, context: string|null, source_ids: list<int>, source_versions: list<string>, citations: list<array{title:string,version:int}>} */
    public function retrieve(): array
    {
        if (! (bool) config('ai.central_chat.official_knowledge_enabled', true)) {
            return ['available' => true, 'context' => null, 'source_ids' => [], 'source_versions' => [], 'citations' => []];
        }

        try {
            $sources = PlatformKnowledgeSource::query()
                ->where('status', PlatformKnowledgeSource::STATUS_APPROVED)
                ->orderBy('approved_at')
                ->orderBy('id')
                ->get();
        } catch (QueryException) {
            return ['available' => false, 'context' => null, 'source_ids' => [], 'source_versions' => [], 'citations' => []];
        }

        $maxChars = max(1000, (int) config('ai.central_chat.official_knowledge_max_chars', 24000));
        $parts = [];
        $sourceIds = [];
        $sourceVersions = [];
        $citations = [];
        $length = 0;

        foreach ($sources as $source) {
            $part = "## {$source->title}\n{$source->content}";
            $remaining = $maxChars - $length;
            if ($remaining <= 0) {
                break;
            }

            $chunk = mb_substr($part, 0, $remaining);
            $parts[] = $chunk;
            $length += mb_strlen($chunk);
            $sourceIds[] = (int) $source->getKey();
            $sourceVersions[] = $source->source_key.':'.$source->version;
            $citations[] = [
                'title' => trim((string) $source->title),
                'version' => (int) $source->version,
            ];
        }

        return [
            'available' => true,
            'context' => $parts === [] ? null : implode("\n\n", $parts),
            'source_ids' => $sourceIds,
            'source_versions' => $sourceVersions,
            'citations' => $citations,
        ];
    }
}
