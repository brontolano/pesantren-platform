<?php

namespace App\Jobs;

use App\Models\CentralMediaFile;
use App\Services\CentralMediaMetadataExtractor;
use App\Services\CentralMediaScanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

class ScanCentralMediaFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $mediaId) {}

    public function handle(CentralMediaScanner $scanner, CentralMediaMetadataExtractor $metadataExtractor): void
    {
        $media = CentralMediaFile::query()->find($this->mediaId);
        if ($media === null || $media->status !== 'scanning') {
            return;
        }

        if ($scanner->requiresScan()) {
            $result = $scanner->scan($media);
            if ($result['status'] === 'infected') {
                $media->forceFill(['status' => 'rejected'])->saveQuietly();

                return;
            }

            if ($result['status'] !== 'clean') {
                throw new RuntimeException($result['detail']);
            }
        }

        $metadata = $metadataExtractor->extract($media);
        if ($metadata['status'] === 'too_long') {
            $media->forceFill(['status' => 'rejected', 'duration_seconds' => $metadata['seconds']])->saveQuietly();

            return;
        }

        if ($metadata['status'] === 'unavailable'
            && $metadataExtractor->needsDuration($media->mime_type)
            && app()->environment('production')
            && (bool) config('central_media.metadata.required_in_production', true)) {
            throw new RuntimeException($metadata['detail']);
        }

        $media->forceFill([
            'status' => 'ready',
            'duration_seconds' => $metadata['seconds'],
        ])->saveQuietly();
    }
}
