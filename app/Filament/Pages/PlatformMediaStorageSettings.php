<?php

namespace App\Filament\Pages;

use App\Services\CentralMediaQuotaService;
use Filament\Facades\Filament;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class PlatformMediaStorageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationLabel = 'Kuota Media Pusat';
    protected static string|\UnitEnum|null $navigationGroup = 'Blog Pusat';
    protected static ?int $navigationSort = 4;
    protected static ?string $title = 'Kuota Media Blog Pusat';
    protected string $view = 'filament.pages.platform-media-storage-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && (auth()->user()?->isPlatformSuperAdmin() ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Pengaturan storage adalah detail operasional Blog Pusat, bukan item
        // sidebar terpisah.
        return false;
    }

    public function mount(): void
    {
        $this->form->fill(['quota_gb' => app(CentralMediaQuotaService::class)->quotaGb()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Kapasitas Pustaka Media Pusat')->schema([
                Placeholder::make('usage')
                    ->label('Pemakaian saat ini')
                    ->content(function (): string {
                        $quota = app(CentralMediaQuotaService::class);

                        return $this->humanBytes($quota->usedBytes()).' dari '.$quota->quotaGb().' GB';
                    }),
                TextInput::make('quota_gb')
                    ->label('Kuota media (GB)')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->helperText('Ubah setelah tier server resmi dinaikkan melalui SOP kantor. Perubahan ini tidak melakukan upgrade server otomatis.'),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        try {
            app(CentralMediaQuotaService::class)->setQuotaGb(
                (int) ($this->data['quota_gb'] ?? 0),
                auth()->id(),
            );
            Notification::make()->title('Kuota media pusat disimpan')->success()->send();
        } catch (ValidationException|Throwable $exception) {
            report($exception);
            Notification::make()->title('Kuota media belum disimpan')->body('Periksa nilai kuota dan koneksi database pusat.')->danger()->send();
        }
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1024, 1).' KB';
    }
}
