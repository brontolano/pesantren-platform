<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Heartbeat satu menit sekali agar dasbor pusat dapat membedakan scheduler dan
// worker hidup, diam, atau belum pernah mengirim sinyal.
Schedule::command('platform:heartbeat')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('platform:metrics-sample')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('platform:ai-tenant-health')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('platform:domain-health-check')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('platform:metrics-prune')
    ->dailyAt('03:30')
    ->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rekonsiliasi harian lintas-tenant (invarian I-7): deteksi & alarmkan anomali
// status tagihan setiap dini hari. withoutOverlapping mencegah tumpang tindih
// bila eksekusi sebelumnya belum selesai (cukup untuk deploy 1 VPS).
// Pengingat daftar ulang (PPDB): calon lulus yang belum daftar ulang, tiap pagi.
Schedule::command('ppdb:ingatkan-daftar-ulang')
    ->dailyAt('08:00')
    ->withoutOverlapping();

// WP-16: pengingat kontrak/SK pegawai akan habis (ambang per-tenant via
// Setting payroll.kontrak_reminder_hari, default 60; idempoten per hari).
Schedule::command('payroll:cek-kontrak-habis')
    ->dailyAt('07:30')
    ->withoutOverlapping();

// 2a Dasbor Mutu: hitung lampu kuning semua santri aktif per tenant (cache
// mutu_lampu) + notifikasi mustahiq/wali sesuai saklar Setting mutu.notif
// (idempoten harian — guard last_notified_at).
Schedule::command('mutu:hitung-lampu')
    ->dailyAt('05:00')
    ->withoutOverlapping();

Schedule::command('keuangan:rekonsiliasi-harian')
    ->dailyAt('01:30')
    ->withoutOverlapping();

// Blueprint §16: rekonsiliasi Ledger — deteksi transaksi terverifikasi tanpa
// jurnal pasangan (drift akibat listener posting fail-silent) & alarmkan via log.
// DETEKSI saja (tanpa --repost) agar penyembuhan tetap keputusan sadar operator.
Schedule::command('ledger:rekonsiliasi')
    ->dailyAt('01:45')
    ->withoutOverlapping();

// T-A002: alarm anomali biaya kredit AI per tenant (hari ini vs rata-rata
// 7 hari) — sore hari agar pemakaian harian sudah cukup terkumpul.
Schedule::command('ai:anomali')
    ->dailyAt('17:00')
    ->withoutOverlapping();

// T-A023: antrean Tanya Ustadz — auto-assign eskalasi menggantung + pengingat
// SLA per jam (loop semua tenant; pengingat hanya terkirim SEKALI per tenggat).
Schedule::command('ai:eskalasi-pengingat')
    ->hourly()
    ->withoutOverlapping();

// SLA 15 menit Live Chat pusat: tiket internal dibuat idempoten per percakapan.
// Jalur WhatsApp tetap dipisahkan agar kegagalan gateway tidak menghapus tiket.
Schedule::command('platform:chat-sla-escalate')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('platform:chat-notification-prune')
    ->dailyAt('03:10')
    ->withoutOverlapping();

Schedule::command('platform:chat-handoff-prune')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('platform:chat-handoff-timeout')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('platform:chat-anonymize')
    ->dailyAt('02:45')
    ->withoutOverlapping();

Schedule::command('platform:maintenance-deliver')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('platform:maintenance-prune')
    ->dailyAt('03:15')
    ->withoutOverlapping();

Schedule::command('platform:broadcast-prune')
    ->dailyAt('03:20')
    ->withoutOverlapping();

// T-A023: laporan bulanan Tanya Ustadz untuk kyai/pimpinan — tanggal 1 pagi,
// merangkum bulan sebelumnya (idempoten per tenant+periode).
Schedule::command('ai:laporan-eskalasi')
    ->monthlyOn(1, '06:00')
    ->withoutOverlapping();

// T-A050: retensi percakapan WA chatbot — hapus ai_message lebih tua dari
// retensi_hari setting tenant (default 90), tiap dini hari per tenant.
Schedule::command('ai:bersihkan-percakapan')
    ->dailyAt('02:30')
    ->withoutOverlapping();

// Tagihan Rutin: terbitkan SPP/makan/asrama dll otomatis per tenant tiap pagi.
// Hanya aturan yang `tanggal_terbit`-nya == hari ini yang diproses; idempoten
// berlapis (guard periode aturan + cek per-santri) → aman jalan tiap hari.
Schedule::command('keuangan:terbitkan-tagihan-rutin')
    ->dailyAt('06:30')
    ->withoutOverlapping();

// FAQ-Mining: tambang pertanyaan berulang → usulan FAQ per tenant, MINGGUAN
// (Senin pagi). Human-in-the-loop: hanya mengusulkan + notifikasi pengelola;
// masuk RAG hanya setelah disahkan manusia di halaman Usulan FAQ.
Schedule::command('ai:faq-mining')
    ->weeklyOn(1, '05:30')
    ->withoutOverlapping();

// Pengerasan WA: health-check sesi WAHA per tenant tiap pagi (jendela ~06:30,
// setelah tagihan rutin). Alarm via Log::warning bila sesi ≠ WORKING (nomor
// logout / QR perlu di-scan ulang) agar WA tak "diam-diam mati". Fail-soft:
// probe timeout pendek, error ditelan, selalu exit 0 → tak ganggu penjadwal
// maupun jalur kirim notifikasi.
Schedule::command('wa:health-check')
    ->dailyAt('06:40')
    ->withoutOverlapping();
