<?php

namespace App\Filament\Resources\CentralChatConversations;

use App\Filament\Resources\CentralChatConversations\Pages\ListCentralChatConversations;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use App\Support\CentralChatAccess;
use Modules\AI\Models\CentralChatConversation;
use Modules\AI\Services\CentralChatService;

class CentralChatConversationResource extends Resource
{
    protected static ?string $model = CentralChatConversation::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Live Chat Pusat';

    protected static ?string $modelLabel = 'Percakapan pusat';

    protected static ?string $pluralModelLabel = 'Percakapan pusat';

    protected static string|\UnitEnum|null $navigationGroup = 'Customer Service';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return CentralChatAccess::can(auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['user', 'assignedTo'])
            ->withCount([
                'messages as unread_guest_messages_count' => fn (Builder $query): Builder => $query
                    ->where('sender', 'guest')
                    ->whereNull('read_at'),
            ])
            ->orderByRaw("CASE WHEN status = ? OR meta->>'follow_up_pending' = 'true' THEN 0 ELSE 1 END", [CentralChatConversation::STATUS_HANDOFF])
            ->orderByRaw("CASE WHEN status = ? OR meta->>'follow_up_pending' = 'true' THEN handoff_at END ASC NULLS LAST", [CentralChatConversation::STATUS_HANDOFF])
            ->orderByDesc('last_activity_at');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('user.name')
                    ->label('Akun')
                    ->placeholder('Tamu')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state, CentralChatConversation $record): string => $state === CentralChatConversation::STATUS_AI && $record->hasPendingFollowUp()
                        ? 'AI aktif · perlu tindak lanjut'
                        : match ($state) {
                            CentralChatConversation::STATUS_AI => 'AI aktif',
                        CentralChatConversation::STATUS_HANDOFF => 'Menunggu petugas',
                        CentralChatConversation::STATUS_CLOSED => 'Ditutup',
                        default => $state,
                        })
                    ->color(fn (string $state, CentralChatConversation $record): string => $state === CentralChatConversation::STATUS_AI && $record->hasPendingFollowUp()
                        ? 'warning'
                        : match ($state) {
                            CentralChatConversation::STATUS_AI => 'info',
                        CentralChatConversation::STATUS_HANDOFF => 'warning',
                        CentralChatConversation::STATUS_CLOSED => 'gray',
                        default => 'gray',
                        })
                    ->sortable(),
                TextColumn::make('assignedTo.name')
                    ->label('Petugas')
                    ->placeholder('Belum ditugaskan')
                    ->toggleable(),
                TextColumn::make('unread_guest_messages_count')
                    ->label('Belum dibaca')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('handoff_at')
                    ->label('Menunggu sejak')
                    ->dateTime('d M Y H:i')
                    ->since()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('wait_duration')
                    ->label('Durasi menunggu')
                    ->state(function (CentralChatConversation $record): ?string {
                        if ($record->handoff_at === null || ! ($record->status === CentralChatConversation::STATUS_HANDOFF || $record->hasPendingFollowUp())) {
                            return null;
                        }

                        $seconds = max(0, $record->handoff_at->diffInSeconds(now()));
                        if ($seconds < 60) {
                            return '< 1 menit';
                        }

                        $minutes = intdiv($seconds, 60);
                        $hours = intdiv($minutes, 60);

                        return $hours > 0
                            ? $hours.' jam '.($minutes % 60).' menit'
                            : $minutes.' menit';
                    })
                    ->placeholder('—'),
                TextColumn::make('last_activity_at')->label('Aktivitas terakhir')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->since()->sortable()->toggleable(),
            ])
            ->defaultSort('handoff_at', 'asc')
            ->actions([
                Action::make('thread')
                    ->label('Lihat chat')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (CentralChatConversation $record): string => 'Percakapan #'.$record->getKey())
                    ->modalContent(fn (CentralChatConversation $record): View => view(
                        'filament.resources.central-chat-conversations.thread',
                        ['conversationId' => $record->getKey()],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('claim')
                    ->label('Ambil antrean')
                    ->icon('heroicon-o-hand-raised')
                    ->color('warning')
                    ->visible(fn (CentralChatConversation $record): bool => ($record->status === CentralChatConversation::STATUS_HANDOFF || $record->hasPendingFollowUp())
                        && $record->assigned_to_user_id === null)
                    ->requiresConfirmation()
                    ->action(function (CentralChatConversation $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(CentralChatService::class)->claim($record, auth()->user());
                        Notification::make()->title('Percakapan diambil alih')->success()->send();
                    }),
                Action::make('reply')
                    ->label('Balas')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (CentralChatConversation $record): bool => ($record->status === CentralChatConversation::STATUS_HANDOFF || $record->hasPendingFollowUp())
                        && ($record->assigned_to_user_id === null || (int) $record->assigned_to_user_id === (int) auth()->id()))
                    ->form([
                        Textarea::make('text')
                            ->label('Balasan petugas')
                            ->required()
                            ->maxLength(2000)
                            ->rows(5)
                            ->helperText('PII akan diredaksi sebelum disimpan.'),
                    ])
                    ->action(function (CentralChatConversation $record, array $data): void {
                        abort_unless(static::canAccess(), 403);
                        app(CentralChatService::class)->agentReply($record, (string) $data['text'], auth()->user());
                        Notification::make()->title('Balasan petugas tersimpan')->success()->send();
                    }),
                Action::make('return_to_ai')
                    ->label('Kembalikan ke AI')
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->visible(fn (CentralChatConversation $record): bool => $record->status === CentralChatConversation::STATUS_HANDOFF
                        && (int) $record->assigned_to_user_id === (int) auth()->id())
                    ->requiresConfirmation()
                    ->modalHeading('Kembalikan percakapan ke AI?')
                    ->modalDescription('Balasan AI akan aktif kembali dan percakapan dilepas dari petugas ini.')
                    ->action(function (CentralChatConversation $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(CentralChatService::class)->returnToAi($record, auth()->user());
                        Notification::make()->title('Percakapan dikembalikan ke AI')->success()->send();
                    }),
                Action::make('mark_read')
                    ->label('Tandai dibaca')
                    ->icon('heroicon-o-check')
                    ->visible(fn (CentralChatConversation $record): bool => (int) $record->unread_guest_messages_count > 0)
                    ->action(function (CentralChatConversation $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(CentralChatService::class)->markGuestMessagesRead($record);
                        Notification::make()->title('Pesan ditandai sudah dibaca')->success()->send();
                    }),
                Action::make('close')
                    ->label('Tutup chat')
                    ->icon('heroicon-o-check-circle')
                    ->color('gray')
                    ->visible(fn (CentralChatConversation $record): bool => $record->status !== CentralChatConversation::STATUS_CLOSED)
                    ->requiresConfirmation()
                    ->action(function (CentralChatConversation $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(CentralChatService::class)->close($record);
                        Notification::make()->title('Percakapan ditutup')->success()->send();
                    }),
                Action::make('reopen')
                    ->label('Buka kembali')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (CentralChatConversation $record): bool => $record->status === CentralChatConversation::STATUS_CLOSED)
                    ->requiresConfirmation()
                    ->action(function (CentralChatConversation $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(CentralChatService::class)->reopen($record);
                        Notification::make()->title('Percakapan masuk antrean kembali')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCentralChatConversations::route('/'),
        ];
    }
}
