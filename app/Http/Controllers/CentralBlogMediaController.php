<?php

namespace App\Http\Controllers;

use App\Models\CentralMediaFile;
use App\Support\CentralBlogAccess;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CentralBlogMediaController extends Controller
{
    public function show(string $key): Response
    {
        $this->ensureCentralHost();

        $media = CentralMediaFile::query()->where('key', $key)->firstOrFail();
        $isPublished = $media->status === 'ready' && $media->references()
            ->where('version', 'published')
            ->whereHas('article', fn ($query) => $query->published())
            ->exists();

        $canPrivatePreview = CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PREVIEW)
            || CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE);
        abort_unless($isPublished || $canPrivatePreview, $isPublished ? 404 : 403);

        $disk = Storage::disk($media->disk);
        abort_unless($disk->exists($media->path), 404);

        return $disk->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => $isPublished ? 'public, max-age=3600' : 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ensureCentralHost(): void
    {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);
    }
}
