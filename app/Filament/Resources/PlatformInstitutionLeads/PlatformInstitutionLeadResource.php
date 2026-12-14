<?php

namespace App\Filament\Resources\PlatformInstitutionLeads;

use App\Filament\Resources\PlatformInstitutionLeads\Pages\ListPlatformInstitutionLeads;
use App\Mail\PlatformInstitutionRejectionMail;
use App\Models\PlatformInstitutionLead;
use App\Services\AuditLogger;
use App\Services\PlatformInstitutionActivationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use UnitEnum;
use Throwable;

class PlatformInstitutionLeadResource extends Resource
{
    protected static ?string $model = PlatformInstitutionLead::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Pendaftaran';

    protected static ?string $modelLabel = 'Pengajuan lembaga';

    protected static ?string $pluralModelLabel = 'Pengajuan lembaga';

    protected static string|UnitEnum|null $navigationGroup = 'Pesantren';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isPlatformSuperAdmin() ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')->label('Referensi')->searchable()->copyable()->weight('bold'),
                TextColumn::make('organization')->label('Lembaga')->searchable()->limit(44),
                TextColumn::make('institution_type')->label('Jenis')->searchable(),
                TextColumn::make('contact_name')->label('Kontak')->searchable()->toggleable(),
                TextColumn::make('email')->label('Email')->searchable()->toggleable(),
                TextColumn::make('whatsapp')->label('WhatsApp')->searchable()->toggleable(),
                TextColumn::make('location')->label('Lokasi')->searchable()->sortable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'new' => 'Baru',
                    'processing' => 'Diproses',
                    'accepted' => 'Diterima',
                    'rejected' => 'Ditolak',
                    default => $state,
                })->color(fn (string $state): string => match ($state) {
                    'new' => 'info',
                    'processing' => 'warning',
                    'accepted' => 'success',
                    'rejected' => 'danger',
                    default => 'gray',
                })->sortable(),
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'new' => 'Baru',
                    'processing' => 'Diproses',
                    'accepted' => 'Diterima',
                    'rejected' => 'Ditolak',
                ]),
            ])
            ->actions([
                Action::make('process')
                    ->label('Mulai pemeriksaan')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->visible(fn (PlatformInstitutionLead $record): bool => $record->status === 'new')
                    ->requiresConfirmation()
                    ->action(function (PlatformInstitutionLead $record): void {
                        abort_unless(static::canAccess(), 403);

                        $record->forceFill([
                            'status' => 'processing',
                            'processed_by_user_id' => auth()->id(),
                            'processed_at' => now(),
                        ])->save();

                        app(AuditLogger::class)->log('institution_lead.processing_started', auth()->user(), $record, [
                            'lead_reference' => $record->reference,
                            'status' => 'processing',
                        ]);

                        Notification::make()->title('Pemeriksaan dimulai')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PlatformInstitutionLead $record): bool => in_array($record->status, ['new', 'processing'], true))
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Alasan penolakan')
                            ->required()
                            ->maxLength(2000)
                            ->helperText('Alasan ini akan menjadi dasar pengajuan ulang dan harus dikirimkan kepada pemohon.'),
                    ])
                    ->action(function (PlatformInstitutionLead $record, array $data): void {
                        abort_unless(static::canAccess(), 403);

                        $record->forceFill([
                            'status' => 'rejected',
                            'rejection_reason' => trim((string) $data['rejection_reason']),
                            'rejected_at' => now(),
                            'processed_by_user_id' => auth()->id(),
                            'processed_at' => $record->processed_at ?? now(),
                        ])->save();

                        $deliveryStatus = 'sent';
                        try {
                            Mail::to($record->email)->send(new PlatformInstitutionRejectionMail(
                                $record->fresh() ?? $record,
                                (string) $record->rejection_reason,
                            ));
                        } catch (Throwable $exception) {
                            $deliveryStatus = 'failed';
                            Log::warning('Pengiriman alasan penolakan lembaga gagal.', [
                                'lead_reference' => $record->reference,
                                'exception' => class_basename($exception),
                            ]);
                        }

                        app(AuditLogger::class)->log('institution_lead.rejected', auth()->user(), $record, [
                            'lead_reference' => $record->reference,
                            'status' => 'rejected',
                            'rejection_delivery_status' => $deliveryStatus,
                        ]);

                        $notification = Notification::make()
                            ->title($deliveryStatus === 'sent' ? 'Pengajuan ditolak' : 'Pengajuan ditolak, tetapi email gagal dikirim')
                            ->body($deliveryStatus === 'sent'
                                ? 'Alasan penolakan dikirim kepada pemohon.'
                                : 'Simpan alamat yang sudah dikonfirmasi lalu hubungi pemohon melalui kanal yang disepakati.')
                            ->persistent();

                        ($deliveryStatus === 'sent' ? $notification->warning() : $notification->danger())->send();
                    }),
                Action::make('accept')
                    ->label('Terima')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (PlatformInstitutionLead $record): bool => in_array($record->status, ['new', 'processing'], true))
                    ->requiresConfirmation()
                    ->modalHeading('Terima pengajuan lembaga?')
                    ->modalDescription('Status menjadi Diterima dan tautan aktivasi terbaru dikirim. Tenant baru dibuat setelah pemohon mengklik tautan tersebut.')
                    ->action(function (PlatformInstitutionLead $record): void {
                        abort_unless(static::canAccess(), 403);

                        $record->forceFill([
                            'status' => 'accepted',
                            'accepted_at' => now(),
                            'processed_by_user_id' => auth()->id(),
                            'processed_at' => $record->processed_at ?? now(),
                        ])->save();

                        $delivery = app(PlatformInstitutionActivationService::class)->issue($record, 'accepted');

                        app(AuditLogger::class)->log('institution_lead.accepted', auth()->user(), $record, [
                            'lead_reference' => $record->reference,
                            'status' => 'accepted',
                            'activation_delivery_status' => $delivery['delivery_status'],
                            'activation_expires_at' => $delivery['expires_at']->toIso8601String(),
                        ]);

                        $notification = Notification::make()
                            ->title($delivery['delivery_status'] === 'sent'
                                ? 'Pengajuan diterima dan tautan aktivasi dikirim'
                                : 'Pengajuan diterima, tetapi email aktivasi gagal')
                            ->body($delivery['delivery_status'] === 'sent'
                                ? 'Pemohon dapat memakai tautan aktivasi terbaru selama tujuh hari.'
                                : 'Gunakan Kirim ulang setelah alamat email dikonfirmasi.')
                            ->persistent();

                        ($delivery['delivery_status'] === 'sent' ? $notification->success() : $notification->warning())->send();
                    }),
                Action::make('resend_activation')
                    ->label('Kirim ulang aktivasi')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (PlatformInstitutionLead $record): bool => $record->status === 'accepted' && $record->tenant_id === null)
                    ->requiresConfirmation()
                    ->modalHeading('Kirim ulang tautan aktivasi?')
                    ->modalDescription('Tautan lama akan langsung tidak berlaku. Pastikan alamat email pemohon sudah dikonfirmasi.')
                    ->action(function (PlatformInstitutionLead $record): void {
                        abort_unless(static::canAccess(), 403);

                        $delivery = app(PlatformInstitutionActivationService::class)->issue($record, 'manual_resend');
                        app(AuditLogger::class)->log('institution_lead.activation_resent', auth()->user(), $record, [
                            'lead_reference' => $record->reference,
                            'activation_delivery_status' => $delivery['delivery_status'],
                            'activation_expires_at' => $delivery['expires_at']->toIso8601String(),
                        ]);

                        $notification = Notification::make()
                            ->title($delivery['delivery_status'] === 'sent' ? 'Tautan aktivasi dikirim ulang' : 'Email aktivasi gagal dikirim ulang')
                            ->body($delivery['delivery_status'] === 'sent'
                                ? 'Tautan sebelumnya sudah dicabut.'
                                : 'Periksa alamat email pemohon sebelum mencoba lagi.')
                            ->persistent();

                        ($delivery['delivery_status'] === 'sent' ? $notification->success() : $notification->danger())->send();
                    }),
                Action::make('replace_activation_email')
                    ->label('Ganti email aktivasi')
                    ->icon('heroicon-o-envelope')
                    ->color('gray')
                    ->visible(fn (PlatformInstitutionLead $record): bool => $record->status === 'accepted' && $record->tenant_id === null)
                    ->form([
                        TextInput::make('email')
                            ->label('Email pengganti')
                            ->email()
                            ->required()
                            ->default(fn (PlatformInstitutionLead $record): string => (string) $record->email),
                    ])
                    ->action(function (PlatformInstitutionLead $record, array $data): void {
                        abort_unless(static::canAccess(), 403);
                        $before = (string) $record->email;
                        $updated = app(PlatformInstitutionActivationService::class)->replaceEmail($record, (string) $data['email']);
                        app(AuditLogger::class)->log('institution_lead.activation_email_replaced', auth()->user(), $updated, [
                            'lead_reference' => $updated->reference,
                            'old_email' => $before,
                            'new_email' => $updated->email,
                        ]);
                        Notification::make()->title('Email aktivasi diperbarui')->body('Kirim ulang tautan aktivasi setelah alamat dikonfirmasi.')->success()->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformInstitutionLeads::route('/'),
        ];
    }
}
