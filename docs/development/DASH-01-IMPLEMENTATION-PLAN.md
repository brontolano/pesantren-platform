# Rencana Implementasi DASH-01 — Dashboard Pusat /platform

**Versi:** 0.1 · **Tanggal:** 10 Desember 2026 · **Status:** Implementasi lokal parsial · Menunggu keputusan metrik dan halaman Server/AI

---

## 1. Ringkasan Scope

Irisan **DASH-01** (acuan: TEN-05, SUP-01–05) membangun halaman `/platform` dengan:

- **8 pintasan** (Mitra, Pendaftaran, Domain & Website, Tiket Sistem, Pendampingan, Server, AI, Log Gangguan)
- **Ringkasan pekerjaan** (4 angka pendaftaran, 3 angka pendampingan)
- **Peringatan gangguan kritis** di atas tabel mitra
- **Tabel kondisi semua mitra** (urut: dampak tertinggi → nama; kolom: nama, kendala aktif per kategori, kunjungan terdekat, detail)
- **Agenda** (kalender kunjungan pekan ini, tampilan bulan, pemeliharaan)
- **Kondisi teknis** (kesehatan aplikasi, CPU, RAM, DB, antrean, storage total/per mitra, akun online 5 menit, 3 grafik 24j/7h/30h)
- **AI dan gangguan** (kesehatan penyedia, token per mitra pusat/mandiri, gangguan berlangsung)

**Batas sprint ini:** Pintasan + Ringkasan + Tabel Mitra (dengan data nyata dari snapshot yang sudah ada). Shortcut Log Gangguan sudah menuju halaman insiden, dan tujuh kartu ringkasan sudah membuka daftar dengan filter status. Agenda, grafik Server/AI, dan detail gangguan mengikuti setelah sumber metrik dan adapter eksternal siap.

---

## 2. Perubahan Data & Migrasi

### 2.1 Status Mitra (enum)

| Nilai        | Label        | Arti                                                                    |
| ------------ | ------------ | ----------------------------------------------------------------------- |
| `registered` | Terdaftar    | Pengajuan diterima, tautan aktivasi terkirim, belum diklik              |
| `active`     | Aktif        | Aktivasi diklik, ruang kerja bersih, modul bisa dipilih                 |
| `suspended`  | Ditangguhkan | Login & layanan pilihan pusat tetap jalan, tanpa notifikasi pembatasan  |
| `inactive`   | Nonaktif     | Mode baca dengan peringatan utama dan banner; unduh data tetap tersedia |

**Migrasi baru:** `2026_12_10_000000_add_status_to_tenants_table.php`

```php
$table->string('status')->default('registered')->after('is_active');
// Index untuk filter dashboard
$table->index(['status', 'is_active']);
```

**Backfill:** `is_active=true` → `status='active'`; `is_active=false` → `status='inactive'`. Kolom `is_active` **dibiarkan** untuk kompatibilitas kode lama (middleware, policy), tapi **bukan** sumber kebenaran status bisnis.

### 2.2 Kolom pendukung di `tenants`

| Kolom                  | Tipe                 | Kegunaan                                     |
| ---------------------- | -------------------- | -------------------------------------------- |
| `last_health_check_at` | timestampTz nullable | Waktu pemeriksaan kondisi teknis terakhir    |
| `health_check_payload` | json nullable        | Snapshot ringkas (CPU, RAM, dsb) untuk tabel |
| `suspended_reason`     | text nullable        | Alasan ditangguhkan (audit)                  |
| `suspended_at`         | timestampTz nullable | Waktu ditangguhkan                           |
| `suspended_by_user_id` | foreignId nullable   | Pelaku                                       |

---

## 3. Model & Accessor

### 3.1 `App\Models\Tenant`

- Tambah `status` ke `$fillable` dan `$casts` (string enum).
- Accessor `getActiveAttribute()` → `return $this->status === 'active';` (kompatibilitas `is_active`).
- Scope `active()`, `suspended()`, `inactive()`, `registered()`.
- Method `getActiveIssues()` → mengembalikan koleksi kendala aktif (domain, tiket, kunjungan) dengan label dampak.
- Method `getHighestImpact()` → `critical > high > medium > low` untuk sorting tabel.

### 3.2 `App\Models\PlatformSupportTicket`

- Sudah ada `priority` (low/medium/high/urgent) dan `status` (open/waiting/closed).
- Tambah scope `affectingTenant($tenantId)` untuk korelasi tiket ↔ mitra.

### 3.3 `App\Models\PlatformVisitSchedule` (baru, minimal)

| Kolom                | Tipe                                                                 |
| -------------------- | -------------------------------------------------------------------- |
| `id`                 | bigIncrements                                                        |
| `tenant_id`          | string (FK tenants)                                                  |
| `type`               | enum: technical, workshop, tutoring                                  |
| `scheduled_at`       | timestampTz                                                          |
| `status`             | enum: waiting_contact, coordinating, scheduled, cancelled, completed |
| `officer_user_id`    | foreignId nullable                                                   |
| `superadmin_contact` | json (nama, wa, email)                                               |
| `notes`              | text nullable                                                        |
| `created_by_user_id` | foreignId                                                            |
| `completed_at`       | timestampTz nullable                                                 |

Migrasi: `2026_12_10_000001_create_platform_visit_schedules_table.php`

---

## 4. Service & Snapshot

### 4.1 `App\Services\PlatformOperationsSnapshot` (perluas)

Tambah ke `capture()`:

```php
'registration' => [
    'new' => PlatformInstitutionLead::where('status', 'new')->count(),
    'processing' => PlatformInstitutionLead::where('status', 'processing')->count(),
    'accepted' => PlatformInstitutionLead::where('status', 'accepted')->count(),
    'rejected' => PlatformInstitutionLead::where('status', 'rejected')->count(),
],
'mentoring' => [
    'waiting_contact' => PlatformVisitSchedule::where('status', 'waiting_contact')->count(),
    'coordinating' => PlatformVisitSchedule::where('status', 'coordinating')->count(),
    'scheduled' => PlatformVisitSchedule::where('status', 'scheduled')->count(),
],
'critical_alerts' => PlatformSupportTicket::whereIn('status', ['open','waiting'])
    ->whereIn('priority', ['high','urgent'])
    ->with('tenant:id,name')
    ->latest()
    ->limit(5)
    ->get()
    ->map(fn ($t) => [
        'tenant' => $t->tenant?->name,
        'tenant_id' => $t->tenant_id,
        'title' => $t->subject,
        'priority' => $t->priority,
        'category' => $t->category, // domain, system, mentoring
        'created_at' => $t->created_at,
    ]),
'tenants_table' => Tenant::with(['domains', 'visitSchedules' => fn ($q) => $q->where('status', '!=', 'completed')->orderBy('scheduled_at')])
    ->get()
    ->map(fn ($tenant) => [
        'id' => $tenant->id,
        'name' => $tenant->name,
        'status' => $tenant->status,
        'domains' => $tenant->domains->pluck('domain')->implode(', '),
        'issues' => $tenant->getActiveIssues(), // collection dengan impact, category
        'highest_impact' => $tenant->getHighestImpact(),
        'next_visit' => $tenant->visitSchedules->first()?->only(['scheduled_at', 'type', 'officer_user_id']),
        'last_health_check' => $tenant->last_health_check_at,
    ])
    ->sortByDesc('highest_impact')
    ->sortBy('name')
    ->values(),
'server_health' => [
    'app' => $this->checkAppHealth(),
    'cpu' => $this->getCpuUsage(), // placeholder adapter
    'ram' => $this->getRamUsage(),
    'database' => $this->getDbHealth(),
    'queue' => $this->getQueueHealth(),
    'storage_total' => $this->getTotalStorage(),
    'storage_per_tenant' => $this->getStoragePerTenant(),
    'online_accounts_5min' => $this->countOnlineAccounts(),
],
'ai_health' => [
    'providers' => $this->getAiProvidersHealth(),
    'tokens_per_tenant' => $this->getTokensPerTenant(),
    'active_incidents' => $this->getActiveAiIncidents(),
],
```

**Adapter metrik eksternal** (CPU, RAM, storage, AI) dibuat sebagai **interface + implementasi dummy** yang mengembalikan `null` + label "Belum ada data". Kredensial tidak disimpan di kode.

---

## 5. Widget & View

### 5.1 `PlatformOverview` widget (perluas)

View: `resources/views/filament/widgets/platform-overview.blade.php`

Struktur:

1. **Pintasan 8 ikon** (grid 4×2 desktop, 2×4 mobile) → link ke resource/halaman.
2. **Ringkasan pekerjaan** (4 kotak pendaftaran, 3 kotak pendampingan) → link ke resource terfilter.
3. **Peringatan kritis** (jika ada) → card merah di atas tabel.
4. **Tabel mitra** (Livewire table atau Filament Table di widget) → kolom: Nama, Status, Kendala Aktif (badge per kategori), Kunjungan Terdekat, Detail (action ke TenantResource::view).
5. **Agenda** (kalender pekan ini) → FullCalendar atau blade sederhana.
6. **Kondisi teknis** (3 card: App/DB/Queue, Storage, Grafik placeholder).
7. **AI & Gangguan** (2 card: Provider health, Token chart placeholder).

### 5.2 `PlatformDashboard` page

- `getColumns()` → `['md' => 2, 'xl' => 3]` agar widget overview full-width di atas, sisanya grid.
- Hanya menampilkan `PlatformOverview` widget (lazy=false).

---

## 6. Authorization & Tenant Isolation

- `PlatformDashboard::canAccess()` → `isPlatformSuperAdmin()`.
- `PlatformOverview::canView()` → sama.
- Semua query di `PlatformOperationsSnapshot` **hanya** database pusat (central connection).
- Data tenant (storage, health) diambil via `TenantRecoveryService::size()` dan `TenantHealthCheck` yang sudah tenant-scoped.
- **Tidak ada** query lintas database tenant.

---

## 7. Rute & Navigasi

| Pintasan         | Rute / Aksi                                                                       |
| ---------------- | --------------------------------------------------------------------------------- |
| Mitra            | `TenantResource::getUrl('index')`                                                 |
| Pendaftaran      | `PlatformInstitutionLeadResource::getUrl('index')` (buat resource jika belum ada) |
| Domain & Website | `TenantResource::getUrl('index')` + tab Domain                                    |
| Tiket Sistem     | `PlatformSupportTicketResource::getUrl('index')`                                  |
| Pendampingan     | `PlatformVisitScheduleResource::getUrl('index')` (buat resource)                  |
| Server           | `PlatformServerHealthPage::getUrl()` (buat page)                                  |
| AI               | `PlatformAiHealthPage::getUrl()` (buat page)                                      |
| Log Gangguan     | `LogGangguan::getUrl()`                                                            |

---

## 8. Acceptance Criteria (DASH-01)

| Kriteria                                                                          | Verifikasi                                      |
| --------------------------------------------------------------------------------- | ----------------------------------------------- |
| 8 pintasan tampil dan mengarah ke halaman benar                                   | Regresi URL shortcut + test browser (belum penuh) |
| 7 kartu ringkasan membuka daftar dengan filter status                             | Test widget URL + test browser (URL terarah lulus) |
| 4 angka pendaftaran cocok dengan DB                                               | `PlatformInstitutionLead` count per status      |
| 3 angka pendampingan cocok dengan DB                                              | `PlatformVisitSchedule` count per status        |
| Gangguan kritis (priority high/urgent) muncul di atas tabel                       | Seed 2 tiket urgent → cek tampil                |
| Tabel mitra urut: dampak tertinggi → nama                                         | Seed 3 tenant dengan issue berbeda → cek urutan |
| Kolom kendala aktif menampilkan badge per kategori (domain, sistem, pendampingan) | Seed issue per kategori → cek badge             |
| Klik kendala buka panel samping baca-saja; tabel tetap terlihat                   | Livewire panel test                             |
| Status mitra (registered/active/suspended/inactive) tersimpan & ditampilkan       | CRUD TenantResource → cek enum                  |
| Data server menampilkan "Belum ada data" bila adapter belum siap                  | Nonaktifkan adapter → cek label                 |
| Tidak ada query lintas tenant                                                     | Log query / telescope                           |

---

## 9. Urutan Kerja (Dev → QA Loop)

| Step | Tugas                                                                    | Output                           | QA Gate                            |
| ---- | ------------------------------------------------------------------------ | -------------------------------- | ---------------------------------- |
| 1    | Migrasi status + kolom pendukung                                         | Migration file + seeder backfill | `php artisan migrate --pretend`    |
| 2    | Update `Tenant` model (enum, scope, accessor, method issues)             | Model file                       | Unit test scope & accessor         |
| 3    | Buat `PlatformVisitSchedule` model + migrasi + resource Filament         | Model, migration, resource       | CRUD resource + scope tenant       |
| 4    | Perluas `PlatformOperationsSnapshot::capture()`                          | Service file                     | Snapshot return shape test         |
| 5    | Perluas `PlatformOverview` widget view + data                            | Blade view + widget class        | Visual regression (desktop/mobile) |
| 6    | Update `PlatformDashboard` page                                          | Page class                       | Akses superadmin only              |
| 7    | Buat resource `PlatformInstitutionLead` (jika belum)                     | Resource                         | List + filter status               |
| 8    | Buat placeholder page `PlatformServerHealthPage`, `PlatformAiHealthPage` | Page class                       | Route accessible                   |
| 9    | Adapter metrik dummy (interface + null implementation)                   | Service classes                  | Snapshot shows "Belum ada data"    |
| 10   | End-to-end browser test (15 route + dashboard)                           | Playwright/Pest test             | Semua hijau                        |

---

## 10. Catatan Teknis

- **Tidak** menambah dependency baru. Pakai `stancl/tenancy`, `spatie/laravel-permission`, `filament/tables`, `livewire` yang sudah ada.
- **Tidak** menjalankan Docker, build penuh, atau test suite berat tanpa permintaan.
- **Semua** perubahan di branch `main` lokal; commit/push hanya jika user minta.
- **Blueprint** arsitektur tenancy akan diupdate terpisah setelah sprint ini (single DB vs database-per-tenant).

---

## 11. Risiko & Mitigasi

| Risiko                                               | Mitigasi                                                                                                                |
| ---------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `is_active` boolean dipakai banyak middleware/policy | Accessor `getActiveAttribute()` memetakan `status === 'active'`; biarkan kolom `is_active` untuk kompatibilitas mundur. |
| Data health check tenant butuh akses DB tenant       | Pakai `TenantHealthCheck` yang sudah tenant-scoped; jangan query langsung.                                              |
| Adapter metrik eksternal belum siap                  | Interface + dummy implementation; dashboard tetap render "Belum ada data".                                              |
| Sorting tabel mitra kompleks                         | Hitung `highest_impact` di PHP (collection) karena data snapshot kecil (<100 tenant).                                   |

---

## 12. Next Step

Kemajuan lokal saat ini menutup routing `Log Gangguan` dan filter status pada kartu ringkasan. Langkah berikutnya yang tidak boleh diasumsikan adalah menyepakati sumber/interval metrik Server–AI dan apakah halaman khusus Server/AI wajib dibuat sebelum DASH-01 ditutup; setelah itu lanjutkan adapter atau pindah ke `MSG-01`/`BLOG-03` sesuai keputusan pemilik produk.
