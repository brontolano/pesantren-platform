<?php

use Illuminate\Support\Facades\Route;
use Modules\AI\Http\Controllers\DrafIkhtisarCetakController;
use Modules\AI\Http\Controllers\DrafRppCetakController;
use Modules\AI\Http\Controllers\DrafSoalCetakController;
use Modules\AI\Http\Controllers\KhadimChatController;
use Modules\AI\Http\Controllers\CentralChatController;
use Modules\AI\Http\Controllers\RatingJawabanController;
use Modules\AI\Http\Controllers\RingkasanKebijakanController;
use Modules\AI\Http\Controllers\TanyaUstadzController;

// Modul AI web routes.
// Filament menangani route admin secara otomatis via Pages (T-A011).

// T-A012 — ringkasan kebijakan untuk kyai/pimpinan via tautan bertanda
// tangan (temporarySignedRoute, umur config ai.settings.tautan_ringkasan_jam).
// BACA-SAJA: tanpa login hanya membaca ringkasan; persetujuan tetap lewat
// panel (login + permission ai.setting.setujui). Tenancy diinisialisasi
// middleware web global (InitializeTenancyForWebRequests) di domain tenant.
Route::get('/ai/ringkasan-kebijakan/{approval}', RingkasanKebijakanController::class)
    ->middleware('signed')
    ->whereNumber('approval')
    ->name('ai.ringkasan.signed');

// T-A090 — route kecil komponen UI AI standar. Keduanya WAJIB login (auth
// eksisting, Hukum #2) + konteks tenant (dicek controller; tenancy datang
// dari middleware web global di domain tenant). Throttle santun anti-spam.

// Tombol "Tanya Ustadz": eskalasi MANUAL — idempoten per user+hash pertanyaan
// (EscalationService::buatManual), pertanyaan diredaksi PII sebelum disimpan.
Route::post('/ai/tanya-ustadz', TanyaUstadzController::class)
    ->middleware(['auth', 'throttle:20,1'])
    ->name('ai.tanya-ustadz.eskalasi');

// Bintang 1–5 kepuasan jawaban → ResearchTelemetry::rekamRating (T-A013;
// no-op senyap bila tenant tidak opt-in riset).
Route::post('/ai/rating-jawaban', RatingJawabanController::class)
    ->middleware(['auth', 'throttle:60,1'])
    ->name('ai.rating-jawaban');

// Muara widget chat "Khadim Digital" (plugin alkoumi/filament-n8n-chat).
// KRUSIAL: chat BERMUARA ke AiGateway (audit+budget+policy) — bukan webhook
// n8n/LLM eksternal. WAJIB login (auth eksisting) + konteks tenant + gerbang
// modul 'ai' + flag ai.n8n_chat.enabled (default OFF, dicek controller).
// Throttle santun anti-spam.
Route::post('/ai/khadim-chat', KhadimChatController::class)
    ->middleware(['auth', 'throttle:30,1'])
    ->name('ai.khadim-chat');

// CHAT-01 — guest chat platform. Default OFF until knowledge/retention/CS
// policy is approved; controller also enforces central host server-side.
Route::post('/chat/central/session', [CentralChatController::class, 'session'])
    ->middleware('throttle:central-chat-session')
    ->name('public.chat.central.session');
Route::post('/chat/central/handoff/issue', [CentralChatController::class, 'issueHandoff'])
    ->middleware('throttle:central-chat-handoff')
    ->name('public.chat.central.handoff.issue');
Route::post('/chat/central/handoff/accept', [CentralChatController::class, 'acceptHandoff'])
    ->middleware('throttle:central-chat-handoff')
    ->name('public.chat.central.handoff.accept');
Route::post('/chat/central/status', [CentralChatController::class, 'status'])
    ->middleware('throttle:central-chat-status')
    ->name('public.chat.central.status');
Route::post('/chat/central/message', [CentralChatController::class, 'message'])
    ->middleware('throttle:central-chat-message')
    ->name('public.chat.central.message');
Route::post('/chat/central/handoff', [CentralChatController::class, 'handoff'])
    ->middleware('throttle:central-chat-handoff')
    ->name('public.chat.central.handoff');

// T-A040 — lembar cetak paket draf soal Generator Soal (print-friendly,
// dibuka tab baru dari halaman GeneratorSoal). WAJIB login; permission
// ai.generator.soal + gating modul dicek controller; tenancy datang dari
// middleware web global di domain tenant.
Route::get('/ai/draf-soal/{draf}/cetak', DrafSoalCetakController::class)
    ->middleware('auth')
    ->whereNumber('draf')
    ->name('ai.draf-soal.cetak');

// T-A041 — lembar cetak & unduhan dokumen draf RPP Generator RPP. WAJIB
// login; permission ai.generator.rpp + gating modul dicek controller;
// tenancy datang dari middleware web global di domain tenant. Unduhan =
// HTML ber-MIME Word (tanpa dependency phpword — lihat docblock controller).
Route::get('/ai/draf-rpp/{draf}/cetak', [DrafRppCetakController::class, 'cetak'])
    ->middleware('auth')
    ->whereNumber('draf')
    ->name('ai.draf-rpp.cetak');

Route::get('/ai/draf-rpp/{draf}/unduh', [DrafRppCetakController::class, 'unduh'])
    ->middleware('auth')
    ->whereNumber('draf')
    ->name('ai.draf-rpp.unduh');

// T-A042 — handout cetak draf ikhtisar materi kitab / kerangka kultum
// (print-friendly, dibuka tab baru dari halaman IkhtisarKitab). WAJIB login;
// permission ai.generator.ikhtisar + gating modul dicek controller; tenancy
// datang dari middleware web global di domain tenant.
Route::get('/ai/draf-ikhtisar/{draf}/cetak', DrafIkhtisarCetakController::class)
    ->middleware('auth')
    ->whereNumber('draf')
    ->name('ai.draf-ikhtisar.cetak');
