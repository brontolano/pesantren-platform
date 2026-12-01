<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PlatformAnnouncement;
use App\Support\DomainCanonicalizer;
use App\Support\PlatformAudit;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlatformAnnouncementController extends Controller
{
    private const PREVIEW_KEY = 'platform_announcement_preview';

    public function index(): View
    {
        $announcements = PlatformAnnouncement::query()->with(['organization', 'createdBy'])->latest('created_at')->paginate(15);

        return view('platform.announcements.index', compact('announcements'));
    }

    public function create(): View
    {
        return view('platform.announcements.create');
    }

    public function preview(Request $request, DomainCanonicalizer $domains): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:all,organization'],
            'organization_domain' => ['nullable', 'string', 'max:253', 'required_if:audience,organization'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'in:informasi,teknis,pemeliharaan'],
            'urgency' => ['required', 'in:normal,penting,mendesak'],
            'starts_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'expires_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'after:starts_at'],
        ]);
        $startsAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['starts_at'], config('app.timezone'));
        $expiresAt = filled($data['expires_at'] ?? null)
            ? CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['expires_at'], config('app.timezone'))
            : null;
        $organization = null;
        if ($data['audience'] === 'organization') {
            try {
                $canonicalDomain = $domains->normalize((string) $data['organization_domain']);
            } catch (ValidationException $exception) {
                return back()->withInput()->withErrors(['organization_domain' => $exception->errors()['canonical_domain'][0] ?? 'Nama domain tidak valid.']);
            }
            $organization = Organization::query()->where('canonical_domain', $canonicalDomain)->where('setup_state', 'ready')->first();
            if (! $organization) {
                return back()->withInput()->withErrors(['organization_domain' => 'Pesantren tujuan tidak ditemukan atau belum siap menerima pengumuman.']);
            }
        }
        $recipientSnapshot = $this->recipientSnapshot($data['audience'], $organization?->getKey());
        if ($recipientSnapshot['count'] < 1) {
            return back()->withInput()->withErrors(['audience' => 'Belum ada pesantren siap yang dapat menerima pengumuman ini.']);
        }

        $draft = [
            'token' => Str::random(48),
            'created_at' => now()->timestamp,
            'audience' => $data['audience'],
            'organization_id' => $organization?->getKey(),
            'organization_name' => $organization?->name,
            'recipient_count' => $recipientSnapshot['count'],
            'recipient_fingerprint' => $recipientSnapshot['fingerprint'],
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'category' => $data['category'],
            'urgency' => $data['urgency'],
            'starts_at' => $startsAt->toIso8601String(),
            'expires_at' => $expiresAt?->toIso8601String(),
        ];
        $request->session()->put(self::PREVIEW_KEY, $draft);

        return redirect()->route('platform.announcements.preview');
    }

    public function showPreview(Request $request): View
    {
        $draft = $request->session()->get(self::PREVIEW_KEY);
        abort_unless(is_array($draft) && (int) ($draft['created_at'] ?? 0) >= now()->subMinutes(20)->timestamp, 404);
        $snapshot = $this->recipientSnapshot($draft['audience'], $draft['organization_id']);
        $recipientCount = $snapshot['count'];
        $recipientChanged = ! hash_equals($draft['recipient_fingerprint'], $snapshot['fingerprint']);

        return view('platform.announcements.preview', compact('draft', 'recipientCount', 'recipientChanged'));
    }

    public function publish(Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'preview_token' => ['required', 'string', 'size:48'],
            'confirmation' => ['required', 'accepted'],
        ]);
        $draft = $request->session()->get(self::PREVIEW_KEY);
        abort_unless(
            is_array($draft)
            && (int) ($draft['created_at'] ?? 0) >= now()->subMinutes(20)->timestamp
            && hash_equals((string) ($draft['token'] ?? ''), $data['preview_token']),
            409,
            'Pratinjau telah kedaluwarsa. Periksa kembali audiens sebelum membuat pengumuman.',
        );
        $recipientSnapshot = $this->recipientSnapshot($draft['audience'], $draft['organization_id']);
        abort_unless(
            $recipientSnapshot['count'] === (int) $draft['recipient_count']
            && hash_equals($draft['recipient_fingerprint'], $recipientSnapshot['fingerprint']),
            409,
            'Daftar pesantren yang siap berubah setelah pratinjau. Tinjau ulang audiens sebelum menerbitkan.',
        );

        $announcement = DB::connection('central')->transaction(function () use ($draft, $request, $audit, $recipientSnapshot): PlatformAnnouncement {
            if ($draft['audience'] === 'organization') {
                $organization = Organization::query()->whereKey($draft['organization_id'])->where('setup_state', 'ready')->firstOrFail();
            }
            $announcement = PlatformAnnouncement::query()->create([
                'organization_id' => $draft['audience'] === 'organization' ? $organization->getKey() : null,
                'created_by_operator_id' => $request->user('platform')->getAuthIdentifier(),
                'audience' => $draft['audience'],
                'title' => $draft['title'],
                'body' => $draft['body'],
                'category' => $draft['category'],
                'urgency' => $draft['urgency'],
                'state' => 'published',
                'starts_at' => CarbonImmutable::parse($draft['starts_at']),
                'expires_at' => $draft['expires_at'] ? CarbonImmutable::parse($draft['expires_at']) : null,
                'published_at' => now(),
            ]);
            $recipientOrganizations = Organization::query()->where('setup_state', 'ready');
            if ($draft['audience'] === 'organization') {
                $recipientOrganizations->whereKey($draft['organization_id']);
            }
            DB::connection('central')->table('announcement_recipients')->insertUsing(
                ['platform_announcement_id', 'organization_id'],
                $recipientOrganizations->selectRaw('? as platform_announcement_id, id as organization_id', [$announcement->getKey()]),
            );
            $publishedSnapshot = $this->fingerprintRecipients(
                DB::connection('central')->table('announcement_recipients')
                    ->where('platform_announcement_id', $announcement->getKey())
                    ->orderBy('organization_id')->select('organization_id')->cursor(),
            );
            abort_unless(
                $publishedSnapshot['count'] === $recipientSnapshot['count']
                && hash_equals($recipientSnapshot['fingerprint'], $publishedSnapshot['fingerprint']),
                409,
                'Daftar tujuan berubah saat diterbitkan. Tidak ada pengumuman yang disimpan; buat pratinjau baru.',
            );
            $audit->record('platform.announcement_published', $announcement->organization_id, [
                'audience' => $announcement->audience,
                'category' => $announcement->category,
                'urgency' => $announcement->urgency,
                'target_organization_id' => $announcement->organization_id,
                'eligible_tenant_count_at_publish' => $recipientSnapshot['count'],
                'starts_at' => $announcement->starts_at?->toIso8601String(),
                'expires_at' => $announcement->expires_at?->toIso8601String(),
            ], PlatformAnnouncement::class, $announcement->getKey());

            return $announcement;
        });
        $request->session()->forget(self::PREVIEW_KEY);

        return redirect()->route('platform.announcements.index')->with('success', 'Pengumuman dipublikasikan dan akan terlihat saat waktu berlakunya dimulai.');
    }

    /** @return array{count:int,fingerprint:string} */
    private function recipientSnapshot(string $audience, ?int $organizationId): array
    {
        $organizations = Organization::query()->where('setup_state', 'ready')->orderBy('id');
        if ($audience === 'organization') {
            $organizations->whereKey($organizationId);
        }

        return $this->fingerprintRecipients($organizations->select('id')->toBase()->cursor(), 'id');
    }

    /** @param iterable<object> $recipients @return array{count:int,fingerprint:string} */
    private function fingerprintRecipients(iterable $recipients, string $column = 'organization_id'): array
    {
        $hash = hash_init('sha256');
        $count = 0;
        foreach ($recipients as $recipient) {
            hash_update($hash, (string) $recipient->{$column}.'|');
            $count++;
        }

        return ['count' => $count, 'fingerprint' => hash_final($hash)];
    }
}
