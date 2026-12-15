<?php

namespace Modules\AI\Services\Gateway;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\AI\Models\AiAuditLog;
use Modules\AI\Services\Audit\AuditRecorder;
use Modules\AI\Services\Audit\StepTimer;
use Modules\AI\Services\Guardrails\PolicyDecision;
use Modules\AI\Services\Guardrails\PolicyEngine;
use Modules\AI\Services\Metering\BudgetGuard;
use Modules\AI\Services\Metering\CreditMeter;
use Modules\AI\Services\Privacy\ContentSanitizer;
use Modules\AI\Services\Privacy\PiiRedactor;
use Modules\AI\Services\Prompts\PromptRegistry;
use Throwable;

/**
 * SATU-SATUNYA pintu panggilan LLM di seluruh platform (Aturan Emas #4).
 *
 * Tanggung jawab:
 *  - meneruskan (agent, tier) ke ModelRouter → provider + model;
 *  - timeout (config), retry idempoten 1x HANYA untuk kegagalan KONEKSI
 *    (bukan timeout — hindari beban inferensi dobel di CPU 2 core);
 *  - circuit breaker per provider (Cache): sirkuit terbuka → langsung fallback;
 *  - fallback berantai ke provider berikutnya, lalu NullProvider — kegagalan
 *    PROVIDER tidak pernah menjadi exception bagi pemanggil, hanya degraded=true.
 *
 * Catatan kontrak: kesalahan PEMAKAIAN tetap melempar (fail-fast programmer
 * error) — tier tak dikenal (InvalidArgumentException dari ModelRouter) dan
 * config router/providers korup (RuntimeException/AiProviderException).
 */
class AiGateway
{
    public function __construct(
        private readonly ModelRouter $router,
        private readonly CircuitBreaker $breaker,
        private readonly AuditRecorder $audit,
        private readonly BudgetGuard $budgetGuard,
        private readonly CreditMeter $meter,
        private readonly PromptRegistry $prompts,
        private readonly PiiRedactor $redactor,
        private readonly ContentSanitizer $sanitizer,
        private readonly PolicyEngine $policy,
        private readonly AiRuntimeResolver $runtime,
    ) {}

    public function generate(AiGenerateRequest $request): AiGenerateResult
    {
        // T-A003: setiap panggilan generate menulis tepat 1 baris ai_audit_log
        // (sukses / degradasi / gagal) dengan breakdown latensi per langkah.
        $timer = new StepTimer;
        $runtime = $this->runtime->resolve();

        // T-A002 pre-check anggaran: kill-switch aktif → balas santun "anggaran
        // habis" TANPA menyentuh provider (nol HTTP ke Ollama). Hanya berlaku
        // dalam konteks tenant — panggilan central (ai:health CLI) tak dimeter.
        $tenantId = tenancy()->initialized ? (string) tenant()?->getTenantKey() : null;

        // Mode mandiri fail-closed: jangan diam-diam berpindah ke provider
        // pusat karena itu mengubah batas data yang dipilih tenant.
        if ($runtime->isIndependent() && ! $runtime->ready) {
            $result = $this->runtimeUnavailableResult($runtime);
            $meteran = $tenantId !== null ? $this->meterUsage($tenantId, $request, $result) : null;
            $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran);

            return $result;
        }

        $policyDecision = null;

        if ($tenantId !== null) {
            $status = $timer->measure('budget', fn () => $this->budgetGuard->cekOrLog($tenantId));

            if ($status->killSwitch) {
                $result = new AiGenerateResult(
                    text: (string) config(
                        $runtime->isIndependent()
                            ? 'ai.runtime.tenant_independent_unavailable_message'
                            : 'ai.metering.kill_switch_message',
                        'Mohon maaf, anggaran AI bulan ini telah habis. Silakan hubungi admin untuk top-up kredit.',
                    ),
                    provider: 'null',
                    model: 'null',
                    degraded: true,
                    runtimeScope: $runtime->scope,
                    recommendCentral: $runtime->isIndependent(),
                );

                // Pagar #5: penolakan anggaran pun TETAP termeter (0 kredit).
                $meteran = $this->meterUsage($tenantId, $request, $result);
                $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran);

                return $result;
            }

            // T-A020: PolicyEngine pre — SETELAH budget, SEBELUM prompt
            // registry/pii/provider. Rule-based murni TANPA LLM; blokir =
            // respons template santun TANPA HTTP ke provider (AC utama),
            // termeter 0 kredit di namespace 'policy-', audit ditolak_policy.
            $policyDecision = $timer->measure(
                'policy',
                fn (): PolicyDecision => $this->policy->pre($request, $tenantId),
            );

            if (! $policyDecision->boleh) {
                $result = new AiGenerateResult(
                    text: $policyDecision->responsTemplate
                        ?? (string) config('ai.guardrails.pesan.blacklist_topik'),
                    provider: 'null',
                    model: 'null',
                    degraded: false, // BUKAN degradasi — penolakan kebijakan.
                    ditolakPolicy: true,
                    runtimeScope: $runtime->scope,
                    recommendCentral: $runtime->isIndependent(),
                );

                $meteran = $this->meterUsage($tenantId, $request, $result);
                $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran, policy: $policyDecision);

                return $result;
            }
        }

        // T-A004: resolusi prompt registry SEBELUM router. enabled=false untuk
        // tenant → balasan santun TANPA HTTP (jalur degraded, termeter 0 di
        // namespace degraded-). systemPrompt diteruskan ke provider; versi
        // prompt dicatat di ai_audit_log.prompt_version_id.
        $prompt = $timer->measure(
            'prompt',
            fn () => $this->prompts->resolve($request->agent, $tenantId),
        );

        if (! $prompt->enabled) {
            $result = new AiGenerateResult(
                text: (string) config(
                    'ai.prompts.disabled_message',
                    'Mohon maaf, fitur asisten ini tidak diaktifkan untuk pesantren Anda. Silakan hubungi admin bila membutuhkannya.',
                ),
                provider: 'null',
                model: 'null',
                degraded: true,
                runtimeScope: $runtime->scope,
                recommendCentral: $runtime->isIndependent(),
            );

            $meteran = $tenantId !== null ? $this->meterUsage($tenantId, $request, $result) : null;
            $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran, promptVersionId: $prompt->promptVersionId);

            return $result;
        }

        // System prompt eksplisit dari pemanggil menang; selain itu pakai registry.
        if ($request->system === null && $prompt->systemPrompt !== null) {
            $request = $request->withSystem($prompt->systemPrompt);
        }

        // T-A005: langkah privasi SETELAH resolusi prompt & SEBELUM provider —
        // konteks eksternal disanitasi + dibungkus blok DATA, lalu prompt
        // gabungan diredaksi PII. Hanya versi TERREDAKSI yang menyentuh
        // provider & audit; peta de-redaksi hidup in-memory request ini saja.
        [$request, $petaPii, $piiMeta] = $timer->measure(
            'pii',
            fn (): array => $this->terapkanPrivasi($request),
        );

        try {
            $selection = $timer->measure(
                'router',
                fn (): ?ModelSelection => $runtime->selection($this->router, $request->agent, $request->tier),
            );

            if ($selection === null) {
                $result = $this->runtimeUnavailableResult($runtime);
                $meteran = $tenantId !== null ? $this->meterUsage($tenantId, $request, $result) : null;
                $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran, promptVersionId: $prompt->promptVersionId, pii: $piiMeta);

                return $result;
            }

            foreach ($this->chainFor($selection, $runtime) as $name) {
                $result = $timer->measure('provider', fn (): ?AiGenerateResult => $this->attempt(
                    $name,
                    fn (LlmProvider $provider, ModelSelection $sel): AiGenerateResult => $provider->generate($request, $sel),
                    $selection,
                    $runtime,
                ));

                if ($result !== null) {
                    // T-A005: pulihkan token PII pada jawaban model (de-redaksi)
                    // — metering & audit terjadi SETELAHNYA, tapi audit hanya
                    // menyimpan ringkasan terredaksi, bukan teks jawaban.
                    $result = $this->deredactResult($result, $petaPii);
                    // Runtime scope is part of the usage/audit contract. Set
                    // it before metering and audit, not only on the value
                    // returned to the caller, otherwise tenant-central
                    // traffic is incorrectly recorded as platform-central.
                    $result = $result->withRuntime($runtime->scope, $runtime->isIndependent());

                    // T-A020: hook post-response (v1 pass-through; injeksi
                    // disclaimer & penegakan sitasi = T-A022).
                    if ($policyDecision !== null) {
                        $this->policy->post($result, $policyDecision);
                    }

                    $meteran = $tenantId !== null ? $this->meterUsage($tenantId, $request, $result) : null;
                    $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran, promptVersionId: $prompt->promptVersionId, pii: $piiMeta);

                    return $result;
                }
            }

            // Semua provider nyata gagal/terbuka sirkuitnya → degradasi anggun.
            $result = $this->makeProvider('null')->generate($request, $selection)
                ->withRuntime($runtime->scope, $runtime->isIndependent());
            $meteran = $tenantId !== null ? $this->meterUsage($tenantId, $request, $result) : null;
            $this->recordGenerateAudit($request, $timer, $result, meteran: $meteran, promptVersionId: $prompt->promptVersionId, pii: $piiMeta);

            return $result;
        } catch (Throwable $e) {
            // Kesalahan pemakaian (tier tak dikenal, config korup) tetap
            // dilempar — tapi jejaknya tercatat dulu untuk forensik.
            $this->recordGenerateAudit($request, $timer, null, $e, promptVersionId: $prompt->promptVersionId, pii: $piiMeta);

            throw $e;
        }
    }

    /**
     * T-A005: terapkan langkah privasi pada satu request.
     *
     *  1. context (bila ada) → ContentSanitizer::sanitize + wrapAsData('konteks'),
     *     ditempel ke prompt — konten eksternal masuk SELALU sebagai blok DATA;
     *  2. prompt gabungan → PiiRedactor::redact — hanya versi terredaksi yang
     *     keluar ke provider;
     *  3. ringkasanKonteks (kolom audit) ikut diredaksi — jaring pengaman bila
     *     pemanggil lalai meredaksi di hulu.
     *
     * Peta de-redaksi TIDAK dipersist — in-memory selama request ini saja
     * (TODO enkripsi bila kelak menyeberang proses: lihat PiiRedactor).
     *
     * @return array{0: AiGenerateRequest, 1: array<string, string>, 2: array{jumlah_redaksi: int, jenis: list<string>}}
     */
    private function terapkanPrivasi(AiGenerateRequest $request): array
    {
        $prompt = $request->prompt;

        if ($request->context !== null && trim($request->context) !== '') {
            $prompt .= "\n\n".$this->sanitizer->wrapAsData(
                $this->sanitizer->sanitize($request->context),
                'konteks',
            );
        }

        $redaksi = $this->redactor->redact($prompt);

        $ringkasan = $request->ringkasanKonteks !== null
            ? $this->redactor->redact($request->ringkasanKonteks)->text
            : null;

        return [
            $request->withPiiTerredaksi($redaksi->text, $ringkasan),
            $redaksi->map,
            ['jumlah_redaksi' => $redaksi->total(), 'jenis' => $redaksi->jenis()],
        ];
    }

    /** T-A005: pulihkan token PII pada teks jawaban (field lain apa adanya). */
    private function deredactResult(AiGenerateResult $result, array $petaPii): AiGenerateResult
    {
        if ($petaPii === []) {
            return $result;
        }

        return new AiGenerateResult(
            text: $this->redactor->deredact($result->text, $petaPii),
            provider: $result->provider,
            model: $result->model,
            degraded: $result->degraded,
            promptTokens: $result->promptTokens,
            completionTokens: $result->completionTokens,
            latencyMs: $result->latencyMs,
            raw: $result->raw,
            ditolakPolicy: $result->ditolakPolicy,
            sitasi: $result->sitasi,
            verdictSitasi: $result->verdictSitasi,
            runtimeScope: $result->runtimeScope,
            recommendCentral: $result->recommendCentral,
        );
    }

    private function runtimeUnavailableResult(?AiRuntimeProfile $runtime = null): AiGenerateResult
    {
        $runtime ??= new AiRuntimeProfile(scope: AiRuntimeProfile::CENTRAL);
        $message = $runtime->isIndependent()
            ? (string) config(
                'ai.runtime.tenant_independent_unavailable_message',
                'AI mandiri pesantren sedang tidak tersedia. Silakan gunakan AI pusat atau hubungi admin pesantren.',
            )
            : (string) config(
                'ai.gateway.degraded_message',
                'Mohon maaf, asisten sedang sibuk. Silakan coba beberapa saat lagi.',
            );

        return new AiGenerateResult(
            text: $message,
            provider: 'null',
            model: 'null',
            degraded: true,
            runtimeScope: $runtime->scope,
            recommendCentral: $runtime->isIndependent(),
        );
    }

    /**
     * T-A002: meter satu pemakaian via CreditMeter (semua termeter — pagar #5;
     * degradasi = 0 kredit tapi tetap tercatat). Kunci idempotensi deterministik:
     * kunci request bila ada, fallback ULID unik per panggilan. Kegagalan
     * metering TIDAK menggagalkan permintaan utama (catatOrLog → log keras)
     * dan tercermin di audit (biaya 0 + penanda metering gagal).
     *
     * @return array{kredit: float, gagal: bool}
     */
    private function meterUsage(string $tenantId, AiGenerateRequest $request, AiGenerateResult $result): array
    {
        // Penolakan kebijakan (T-A020) = 0 kredit, sama seperti degradasi —
        // tapi TETAP termeter (pagar #5) dengan namespace kunci sendiri.
        $kredit = $this->meter->hitungKredit(
            $request->tier,
            $result->promptTokens,
            $result->completionTokens,
            $result->degraded || $result->ditolakPolicy,
        );

        $ledger = $this->meter->catatOrLog($tenantId, [
            'agent_key' => $request->agent,
            'channel' => $request->channel,
            'provider' => $result->provider,
            'model' => $result->model,
            'tier' => $request->tier,
            'token_masuk' => $result->promptTokens,
            'token_keluar' => $result->completionTokens,
            'kredit' => $kredit,
            'degraded' => $result->degraded,
            'runtime_scope' => $result->runtimeScope,
        ], $this->meteringKey($request, $result));

        // Pada duplikat, nilai tertagih = baris ledger lama (bukan hitungan
        // baru) supaya audit selalu rekonsiliasi dengan ledger.
        return [
            'kredit' => $ledger !== null ? abs((float) $ledger->jumlah_kredit) : 0.0,
            'gagal' => $ledger === null,
        ];
    }

    /**
     * Dedup idempotensi hanya boleh berlaku PER-OUTCOME: jalur 0-kredit
     * (kill-switch/degradasi) memakai namespace kunci sendiri. Tanpa ini,
     * retry sah atas request yang dulunya ditolak/degradasi ter-dedup
     * terhadap baris 0 kredit — token provider nyata terbakar tanpa tertagih.
     */
    private function meteringKey(AiGenerateRequest $request, AiGenerateResult $result): string
    {
        $base = $request->idempotencyKey ?? 'gen-'.Str::ulid();

        return match (true) {
            // T-A020: penolakan kebijakan punya namespace sendiri — retry sah
            // setelah kebijakan berubah TIDAK boleh ter-dedup ke baris 0 kredit.
            $result->ditolakPolicy => 'policy-'.$base,
            $result->degraded => 'degraded-'.$base,
            default => $base,
        };
    }

    /**
     * Tulis baris audit T-A003. recordOrLog: kegagalan tulis audit TIDAK
     * menggagalkan permintaan utama (hanya log error keras).
     */
    /** @param  array{kredit: float, gagal: bool}|null  $meteran  Hasil meterUsage (T-A002). */
    private function recordGenerateAudit(
        AiGenerateRequest $request,
        StepTimer $timer,
        ?AiGenerateResult $result,
        ?Throwable $error = null,
        ?array $meteran = null,
        ?int $promptVersionId = null,
        ?array $pii = null,
        ?PolicyDecision $policy = null,
    ): void {
        $status = match (true) {
            $error !== null => AiAuditLog::STATUS_GAGAL,
            $result?->ditolakPolicy === true => AiAuditLog::STATUS_DITOLAK_POLICY, // T-A020
            $result?->degraded === true => AiAuditLog::STATUS_DEGRADASI,
            default => AiAuditLog::STATUS_SUKSES,
        };

        // keputusan_kebijakan (jsonb): gabungan penanda metering gagal (T-A002)
        // + statistik redaksi PII (T-A005). null bila tak ada keduanya.
        $kebijakan = [];

        if ($meteran['gagal'] ?? false) {
            $kebijakan['metering'] = 'gagal';
        }

        if ($pii !== null) {
            $kebijakan['pii'] = $pii;
        }

        // T-A020: keputusan PolicyEngine (rule yang menyala) — blokir maupun
        // info rule pada keputusan lolos, untuk forensik kebijakan.
        if ($policy !== null && (! $policy->boleh || $policy->ruleId !== null)) {
            $kebijakan['policy'] = [
                'rule_id' => $policy->ruleId,
                'kategori' => $policy->kategori,
                'alasan' => $policy->alasan,
            ];
        }

        $this->audit->recordOrLog([
            'user_id' => $request->userId,
            'agent_key' => $request->agent,
            'channel' => $request->channel,
            'ringkasan_konteks' => $request->ringkasanKonteks,
            'prompt_version_id' => $promptVersionId, // registry T-A004

            'provider' => $result->provider ?? 'tidak-terpilih',
            'model' => $result->model ?? 'tidak-terpilih',
            'tier' => $request->tier,
            'degraded' => $result->degraded ?? false,
            'token_masuk' => $result?->promptTokens,
            'token_keluar' => $result?->completionTokens,
            'biaya_kredit' => $meteran['kredit'] ?? 0, // T-A002 (CreditMeter)
            // Kegagalan metering tercermin di audit (kontrak T-A002).
            'keputusan_kebijakan' => $kebijakan === [] ? null : $kebijakan,
            'latency' => $timer->breakdown(),
            'status' => $status,
            'error_ringkas' => $error !== null
                ? mb_substr($error::class.': '.$error->getMessage(), 0, 500)
                : null,
            'idempotency_key' => $request->idempotencyKey,
        ]);
    }

    /**
     * [T-A020/K2] Input embed dalam konteks tenant dipindai rule blacklist
     * yang sama dengan generate(): match = kembali KOSONG + log keras, TANPA
     * HTTP ke provider (konten terlarang tidak boleh ter-index ke vektor).
     * embed BUKAN jawaban kepada pengguna — TIDAK ada injeksi disclaimer /
     * gerbang level fatwa / eskalasi di jalur ini.
     *
     * @param  string|list<string>  $input
     * @return list<list<float>> Kosong = degradasi (tidak ada provider embedding sehat)
     *                           ATAU input diblokir kebijakan blacklist tenant.
     */
    public function embed(string|array $input, string $agent = 'default'): array
    {
        $inputs = is_string($input) ? [$input] : array_values($input);

        if ($inputs === []) {
            return [];
        }

        $tenantId = tenancy()->initialized ? (string) tenant()?->getTenantKey() : null;

        if ($this->policy->embedDiblokir($inputs, $tenantId)) {
            return []; // [K2] blokir kebijakan — NOL HTTP ke provider
        }

        $runtime = $this->runtime->resolve();
        $selection = $runtime->selection($this->router, $agent, 'embedding');

        if ($selection === null) {
            return [];
        }

        foreach ($this->chainFor($selection, $runtime) as $name) {
            $result = $this->attempt(
                $name,
                fn (LlmProvider $provider, ModelSelection $sel): array => $provider->embed($inputs, $sel),
                $selection,
                $runtime,
            );

            if ($result !== null) {
                return $result;
            }
        }

        Log::warning('AiGateway: semua provider embedding gagal — kembali kosong (degradasi).');

        return $this->makeProvider('null')->embed($inputs, $selection);
    }

    /** Status circuit breaker per provider nyata (dipakai ai:health). */
    public function circuitStates(): array
    {
        $states = [];
        $runtime = $this->runtime->resolve();

        if ($runtime->isIndependent() && ! $runtime->ready) {
            return [];
        }

        foreach ($this->providerNamesForRuntime() as $name) {
            $states[$name] = $this->breaker->state($this->breakerKey($name, $runtime));
        }

        return $states;
    }

    /** Laporan kesehatan tiap provider nyata (dipakai ai:health). */
    public function providerHealth(): array
    {
        $report = [];
        $runtime = $this->runtime->resolve();

        if ($runtime->isIndependent() && ! $runtime->ready) {
            return [
                $runtime->provider ?? 'compatible' => [
                    'ok' => false,
                    'detail' => $runtime->detail,
                    'models' => [],
                    'latency_ms' => null,
                ],
            ];
        }

        foreach ($this->providerNamesForRuntime() as $name) {
            $report[$name] = $this->makeProvider($name)->health();
        }

        return $report;
    }

    public function router(): ModelRouter
    {
        return $this->router;
    }

    /**
     * Satu percobaan ke satu provider: hormati circuit breaker, retry koneksi
     * 1x, catat sukses/gagal. null = gagal → lanjut provider berikutnya.
     *
     * @template T
     *
     * @param  callable(LlmProvider, ModelSelection): T  $call
     * @return T|null
     */
    private function attempt(string $name, callable $call, ModelSelection $selection, AiRuntimeProfile $runtime): mixed
    {
        // AI pusat berbagi breaker global; AI mandiri harus terisolasi per
        // tenant agar kegagalan provider tenant A tidak memblokir tenant B.
        $breakerKey = $this->breakerKey($name, $runtime);

        if (! $this->breaker->allowRequest($breakerKey)) {
            Log::info("AiGateway: sirkuit provider '{$name}' terbuka — dilewati, lanjut fallback.");

            return null;
        }

        $sel = $this->selectionFor($name, $selection);

        if ($sel === null) {
            Log::warning("AiGateway: provider fallback '{$name}' dilewati — tidak ada model default miliknya untuk tier '{$selection->tier}'.");

            return null;
        }

        $provider = $this->makeProvider($name);

        try {
            $result = $this->callWithConnectionRetry(fn () => $call($provider, $sel), $name);
            $this->breaker->recordSuccess($breakerKey);

            return $result;
        } catch (Throwable $e) {
            if ($this->isClientError($e)) {
                // HTTP 4xx = kesalahan konfigurasi/permintaan (mis. model belum
                // di-pull), BUKAN provider sakit — jangan racuni circuit breaker,
                // cukup log keras lalu lanjut fallback.
                Log::error("AiGateway: provider '{$name}' menolak permintaan (4xx) — periksa konfigurasi model.", [
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);

                return null;
            }

            $this->breaker->recordFailure($breakerKey);
            Log::warning("AiGateway: provider '{$name}' gagal — fallback ke berikutnya.", [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function breakerKey(string $name, AiRuntimeProfile $runtime): string
    {
        if ($runtime->isIndependent() && $runtime->tenantId !== null) {
            return 'tenant:'.rawurlencode($runtime->tenantId).':provider:'.$name;
        }

        return "provider:{$name}";
    }

    private function isClientError(Throwable $e): bool
    {
        return $e instanceof AiProviderException
            && $e->statusCode !== null
            && $e->statusCode >= 400
            && $e->statusCode < 500;
    }

    /**
     * Retry idempoten: HANYA kegagalan koneksi murni (refused/DNS/reset) yang
     * diulang maksimal retry_connection_max kali. Timeout TIDAK diulang —
     * inferensi mungkin masih berjalan di server, mengulang = beban dobel.
     */
    private function callWithConnectionRetry(callable $call, string $providerName): mixed
    {
        $maxRetries = (int) config('ai.gateway.retry_connection_max', 1);

        for ($attempt = 0; ; $attempt++) {
            try {
                return $call();
            } catch (ConnectionException $e) {
                if ($attempt >= $maxRetries || ! $this->isRetryableConnectionError($e)) {
                    throw $e;
                }

                Log::info("AiGateway: kegagalan koneksi provider '{$providerName}', retry ke-".($attempt + 1).'.');
            }
        }
    }

    private function isRetryableConnectionError(ConnectionException $e): bool
    {
        $message = $e->getMessage();

        // Timeout BUKAN kandidat retry (cURL error 28 / "timed out").
        if (preg_match('/timed?\s?out|timeout|cURL error 28/i', $message)) {
            return false;
        }

        // HANYA kegagalan PRA-KIRIM yang aman di-retry: refused, DNS, SSL
        // handshake (cURL 6/7/35) — request belum sampai ke server, inferensi
        // pasti belum dimulai. Connection reset / empty reply / recv failure
        // (cURL 52/56) terjadi SETELAH request terkirim: inferensi mungkin
        // masih berjalan di server, retry = beban inferensi dobel → JANGAN.
        // Klasifikasi berbasis pesan memang rapuh terhadap variasi cURL/locale;
        // default saat tak dikenali = TIDAK retry (fail-safe).
        return (bool) preg_match(
            '/connection refused|failed to connect|could not resolve|couldn\'?t connect|'
            .'couldn\'?t resolve|cURL error (6|7|35)\b/i',
            $message,
        );
    }

    /**
     * Urutan provider yang dicoba: pilihan router lebih dulu, lalu sisa rantai
     * fallback config (tanpa duplikat). NullProvider tidak pernah masuk rantai
     * — ia jaring pengaman terakhir di generate()/embed().
     *
     * @return list<string>
     */
    private function chainFor(ModelSelection $selection, AiRuntimeProfile $runtime): array
    {
        if ($runtime->isIndependent()) {
            return array_values(array_filter(
                [$selection->provider],
                fn (string $name): bool => $name !== 'null' && $this->providerClass($name) !== null,
            ));
        }

        $chain = array_values(array_unique(array_merge(
            [$selection->provider],
            (array) config('ai.gateway.chain', []),
        )));

        return array_values(array_filter(
            $chain,
            fn (string $name): bool => $name !== 'null' && $this->providerClass($name) !== null,
        ));
    }

    /**
     * Model yang dipakai saat fallback ke provider LAIN: ambil model default
     * config tier terkait MILIK provider fallback itu. Model provider A tidak
     * boleh dikirim ke provider B (mis. baris config 'openai/gpt-4o' jatuh ke
     * Ollama → 404 model not found → breaker Ollama teracuni padahal sehat).
     * Tidak ada model milik provider fallback → null = provider dilewati.
     */
    private function selectionFor(string $providerName, ModelSelection $selection): ?ModelSelection
    {
        if ($providerName === $selection->provider) {
            return $selection;
        }

        $default = config("ai.router.defaults.{$selection->tier}");

        if (
            ! is_array($default)
            || ($default['provider'] ?? null) !== $providerName
            || ! isset($default['model'])
        ) {
            return null;
        }

        return new ModelSelection(
            provider: $providerName,
            model: (string) $default['model'],
            maxContextTokens: (int) ($default['max_context_tokens'] ?? 4096),
            options: (array) ($default['options'] ?? []),
            source: 'fallback-default',
            tier: $selection->tier,
        );
    }

    /** @return list<string> */
    private function realProviderNames(): array
    {
        $active = array_merge(
            (array) config('ai.gateway.chain', []),
            array_map(
                static fn (array $default): string => (string) ($default['provider'] ?? ''),
                array_filter((array) config('ai.router.defaults', []), 'is_array'),
            ),
        );

        return array_values(array_filter(
            array_unique($active),
            fn (string $name): bool => $name !== 'null' && $this->providerClass($name) !== null,
        ));
    }

    /** @return list<string> */
    private function providerNamesForRuntime(): array
    {
        $runtime = $this->runtime->resolve();

        if ($runtime->isIndependent()) {
            return $runtime->provider !== null ? [$runtime->provider] : [];
        }

        return $this->realProviderNames();
    }

    private function providerClass(string $name): ?string
    {
        $class = config("ai.gateway.providers.{$name}");

        return is_string($class) && is_a($class, LlmProvider::class, true) ? $class : null;
    }

    private function makeProvider(string $name): LlmProvider
    {
        $class = $this->providerClass($name);

        if ($class === null) {
            throw new AiProviderException("Provider AI tidak terdaftar di config: '{$name}'.", provider: $name);
        }

        return app($class);
    }
}
