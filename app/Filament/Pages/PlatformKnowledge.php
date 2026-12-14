<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use App\Support\CentralChatKnowledgeAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\AI\Models\PlatformKnowledgeSource;
use Modules\AI\Services\PlatformKnowledgeApprovalService;
use Throwable;

/** Operator UI untuk korpus knowledge resmi yang dipakai Chat publik pusat. */
class PlatformKnowledge extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'Knowledge Resmi';

    protected static string|\UnitEnum|null $navigationGroup = 'AI Khadim Digital';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Knowledge Resmi Platform';

    protected static ?string $slug = 'knowledge-resmi';

    protected string $view = 'filament.pages.platform-knowledge';

    public string $draftTitle = '';

    public string $draftContent = '';

    public string $rejectionReason = '';

    public ?int $revisionSourceId = null;

    public string $revisionTitle = '';

    public string $revisionContent = '';

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && CentralChatKnowledgeAccess::can(auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function sources(): Collection
    {
        return PlatformKnowledgeSource::query()
            ->withCount('audits')
            ->with(['createdBy', 'audits' => fn ($query) => $query
                ->with('actor')
                ->orderByDesc('created_at')
                ->orderByDesc('id')])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    public function saveDraft(): void
    {
        $this->guardAccess();

        try {
            app(PlatformKnowledgeApprovalService::class)->createDraft(
                auth()->user(),
                $this->draftTitle,
                $this->draftContent,
            );
            $this->draftTitle = '';
            $this->draftContent = '';
            $this->success('Draf knowledge tersimpan.');
        } catch (ValidationException $e) {
            $this->failure($e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $this->failure('Draf knowledge belum tersimpan.');
        }
    }

    public function submitSource(int $sourceId): void
    {
        $this->runAction(fn () => app(PlatformKnowledgeApprovalService::class)->submit($this->source($sourceId), auth()->user()), 'Knowledge diajukan untuk persetujuan.');
    }

    public function approveSource(int $sourceId): void
    {
        $this->runAction(fn () => app(PlatformKnowledgeApprovalService::class)->approve($this->source($sourceId), auth()->user()), 'Knowledge disetujui dan aktif untuk Chat publik.');
    }

    public function rejectSource(int $sourceId): void
    {
        $reason = trim($this->rejectionReason);
        $this->runAction(function () use ($sourceId, $reason): void {
            app(PlatformKnowledgeApprovalService::class)->reject($this->source($sourceId), auth()->user(), $reason);
            $this->rejectionReason = '';
        }, 'Knowledge ditolak dan alasannya dicatat.');
    }

    public function revokeSource(int $sourceId): void
    {
        $this->runAction(fn () => app(PlatformKnowledgeApprovalService::class)->revoke($this->source($sourceId), auth()->user(), 'Dicabut dari halaman Knowledge Resmi.'), 'Knowledge dicabut dari Chat publik.');
    }

    public function prepareRevision(int $sourceId): void
    {
        $this->guardAccess();
        $source = $this->source($sourceId);

        if ($source->status !== PlatformKnowledgeSource::STATUS_APPROVED) {
            $this->failure('Revisi hanya dapat dibuat dari knowledge yang sudah disetujui.');

            return;
        }

        $this->revisionSourceId = $source->getKey();
        $this->revisionTitle = $source->title;
        $this->revisionContent = $source->content;
    }

    public function saveRevision(): void
    {
        $this->guardAccess();

        if ($this->revisionSourceId === null) {
            $this->failure('Pilih sumber approved yang akan direvisi.');

            return;
        }

        try {
            app(PlatformKnowledgeApprovalService::class)->createRevision(
                $this->source($this->revisionSourceId),
                auth()->user(),
                $this->revisionTitle,
                $this->revisionContent,
            );
            $this->revisionSourceId = null;
            $this->revisionTitle = '';
            $this->revisionContent = '';
            $this->success('Revisi knowledge dibuat sebagai draf baru.');
        } catch (ValidationException|\RuntimeException $e) {
            $this->failure($e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $this->failure('Revisi knowledge belum tersimpan.');
        }
    }

    private function source(int $sourceId): PlatformKnowledgeSource
    {
        return PlatformKnowledgeSource::query()->findOrFail($sourceId);
    }

    private function runAction(callable $action, string $success): void
    {
        $this->guardAccess();

        try {
            $action();
            $this->success($success);
        } catch (AuthorizationException|ValidationException|\RuntimeException $e) {
            $this->failure($e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $this->failure('Perubahan knowledge belum tersimpan.');
        }
    }

    private function guardAccess(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    private function success(string $body): void
    {
        Notification::make()->title('Berhasil')->body($body)->success()->send();
    }

    private function failure(string $body): void
    {
        Notification::make()->title('Perubahan belum tersimpan')->body($body)->danger()->send();
    }
}
