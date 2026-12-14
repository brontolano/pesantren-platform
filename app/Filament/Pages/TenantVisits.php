<?php

namespace App\Filament\Pages;

use App\Models\PlatformVisitSchedule;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformVisitService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Tenant-facing request, read-only calendar, and visit report history. */
class TenantVisits extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'Pendampingan';
    protected static ?string $title = 'Pendampingan';
    protected static string|\UnitEnum|null $navigationGroup = 'Komunikasi';
    protected static ?int $navigationSort = -3;
    protected string $view = 'filament.pages.tenant-visits';

    public string $type = 'technical';
    public string $needs = '';
    public string $cancellationReason = '';
    public string $calendarMonth = '';
    public string $calendarView = 'month';

    public function mount(): void
    {
        $this->calendarMonth = now()->format('Y-m');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return Filament::getCurrentPanel()?->getId() === 'tenant'
            && tenant() !== null
            && ($user?->isTenantStaff() ?? false)
            && ($user?->hasAnyRole(['super_admin', 'admin_pesantren']) || $user?->can('manage_tenant_settings'));
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $count = static::queryForCurrentTenant()
            ->whereIn('status', ['waiting_contact', 'coordinating', 'scheduled'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getViewData(): array
    {
        $visits = static::queryForCurrentTenant()
            ->with('reports')
            ->orderByRaw("CASE status WHEN 'waiting_contact' THEN 0 WHEN 'coordinating' THEN 1 WHEN 'scheduled' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderByRaw('scheduled_at IS NULL DESC')
            ->orderBy('scheduled_at')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $reference = $this->calendarReference();
        $calendarStart = $this->calendarView === 'week'
            ? $reference->copy()->startOfWeek(Carbon::MONDAY)
            : $reference->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $this->calendarView === 'week'
            ? $calendarStart->copy()->endOfWeek(Carbon::SUNDAY)
            : $reference->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $scheduledVisits = $visits->filter(fn (PlatformVisitSchedule $visit): bool => $visit->scheduled_at !== null
            && $visit->status !== 'cancelled');
        $calendarDays = [];
        for ($cursor = $calendarStart->copy(); $cursor->lte($calendarEnd); $cursor->addDay()) {
            $date = $cursor->copy();
            $calendarDays[] = [
                'date' => $date->toDateString(),
                'label' => $date->format('j'),
                'is_today' => $date->isToday(),
                'is_current_month' => $date->month === $reference->month && $date->year === $reference->year,
                'visits' => $scheduledVisits
                    ->filter(fn (PlatformVisitSchedule $visit): bool => $visit->scheduled_at?->isSameDay($date) ?? false)
                    ->values(),
            ];
        }

        return [
            'visits' => $visits,
            'calendarDays' => $calendarDays,
            'calendarLabel' => $reference->translatedFormat('F Y'),
        ];
    }

    public function previousCalendarMonth(): void
    {
        $this->calendarMonth = $this->calendarReference()->subMonth()->format('Y-m');
    }

    public function nextCalendarMonth(): void
    {
        $this->calendarMonth = $this->calendarReference()->addMonth()->format('Y-m');
    }

    public function currentCalendarMonth(): void
    {
        $this->calendarMonth = now()->format('Y-m');
    }

    public function setCalendarView(string $view): void
    {
        $this->calendarView = in_array($view, ['week', 'month'], true) ? $view : 'month';
    }

    public function requestVisit(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->validate([
            'type' => ['required', 'in:technical,workshop,tutoring,case_handling'],
            'needs' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $tenantId = (string) tenant()->getTenantKey();
        $profile = Tenant::query()->findOrFail($tenantId);
        $user = auth()->user();
        $superadmin = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereHas('roles', fn ($query) => $query->where('name', 'super_admin')->where('guard_name', 'web'))
            ->orderBy('id')
            ->first();

        if ($superadmin === null) {
            throw ValidationException::withMessages([
                'needs' => 'Profil Superadmin Mitra belum memiliki akun kontak yang dapat dihubungi.',
            ]);
        }

        app(PlatformVisitService::class)->request([
            'tenant_id' => $tenantId,
            'type' => $data['type'],
            'needs' => ['description' => trim($data['needs'])],
            'location' => $this->locationSnapshot($profile),
            'superadmin_contact' => [
                'name' => (string) $superadmin->name,
                'email' => (string) ($superadmin->email ?? ''),
                'wa' => (string) ($superadmin->phone ?? ''),
            ],
            'created_by_user_id' => null,
            'created_by_tenant_user_id' => (int) $user->getKey(),
            'created_by_tenant_user_snapshot' => $this->tenantActorSnapshot($user),
        ], (int) $user->getKey());

        $this->needs = '';
        Notification::make()
            ->title('Permintaan pendampingan dikirim')
            ->body('Tim pusat akan menghubungi Superadmin Mitra untuk koordinasi jadwal.')
            ->success()
            ->send();
    }

    public function cancelVisit(int $visitId): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->validate([
            'cancellationReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $visit = static::queryForCurrentTenant()->whereKey($visitId)->firstOrFail();

        if ($visit->status !== 'waiting_contact') {
            throw ValidationException::withMessages([
                'cancellationReason' => 'Setelah masuk koordinasi, pembatalan hanya dapat dilakukan tim pusat.',
            ]);
        }

        app(PlatformVisitService::class)->cancel(
            $visit,
            (int) auth()->id(),
            trim($data['cancellationReason']),
            $this->tenantActorSnapshot(auth()->user()),
        );
        $this->cancellationReason = '';
        Notification::make()->title('Permintaan pendampingan dibatalkan')->warning()->send();
    }

    private static function queryForCurrentTenant(): \Illuminate\Database\Eloquent\Builder
    {
        return PlatformVisitSchedule::query()->where('tenant_id', (string) tenant()->getTenantKey());
    }

    private function locationSnapshot(Tenant $tenant): ?string
    {
        $address = trim((string) ($tenant->contact_address ?? ''));
        $coordinates = collect([$tenant->location_latitude, $tenant->location_longitude])
            ->filter(fn ($value): bool => filled($value))->implode(', ');

        return collect([$address, $coordinates !== '' ? 'Koordinat: '.$coordinates : null])
            ->filter(fn ($value): bool => filled($value))->implode("\n") ?: null;
    }

    private function calendarReference(): Carbon
    {
        try {
            return Carbon::createFromFormat('!Y-m', $this->calendarMonth)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    /** @return array{id: int, name: string, email: string, phone: string} */
    private function tenantActorSnapshot(User $user): array
    {
        return [
            'id' => (int) $user->getKey(),
            'name' => (string) $user->name,
            'email' => (string) ($user->email ?? ''),
            'phone' => (string) ($user->phone ?? ''),
        ];
    }
}
