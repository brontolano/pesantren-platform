<?php

namespace App\Console\Commands;

use App\Models\PlatformOperator;
use App\Services\Platform\PlatformOwnerAccessLock;
use App\Support\PlatformAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BootstrapPlatformOwner extends Command
{
    protected $signature = 'platform:bootstrap-owner';

    protected $description = 'Buat atau tetapkan pemilik pertama platform dari konsol server.';

    public function handle(PlatformAudit $audit, PlatformOwnerAccessLock $ownerAccessLock): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Perintah bootstrap pemilik harus dijalankan secara interaktif.');

            return self::FAILURE;
        }

        if (PlatformOperator::query()->where('role', 'owner')->where('is_active', true)->exists()) {
            $this->error('Pemilik platform aktif sudah ada. Gunakan menu Akun Operator untuk menambah anggota tim.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama pemilik platform'));
        $email = mb_strtolower(trim((string) $this->ask('Email pemilik platform')));
        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Nama dan alamat email yang valid wajib diisi.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (minimal 16 karakter)');
        $confirmation = (string) $this->secret('Ulangi kata sandi');
        if (strlen($password) < 16 || ! hash_equals($password, $confirmation)) {
            $this->error('Kata sandi minimal 16 karakter dan kedua isian harus sama.');

            return self::FAILURE;
        }

        $operator = DB::connection('central')->transaction(function () use ($name, $email, $password, $audit, $ownerAccessLock): PlatformOperator {
            $ownerAccessLock->acquire();
            abort_if(PlatformOperator::query()->where('role', 'owner')->where('is_active', true)->exists(), 409, 'Pemilik platform aktif sudah dibuat.');
            $operator = PlatformOperator::query()->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($operator) {
                $operator->forceFill([
                    'name' => $name,
                    'password' => $password,
                    'role' => 'owner',
                    'is_active' => true,
                    'access_version' => $operator->access_version + 1,
                ])->save();
                $audit->record('operator.owner_bootstrapped', null, ['role' => 'owner'], PlatformOperator::class, $operator->getKey());

                return $operator;
            }

            $operator = PlatformOperator::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'owner',
                'is_active' => true,
            ]);
            $audit->record('operator.owner_bootstrapped', null, ['role' => 'owner'], PlatformOperator::class, $operator->getKey());

            return $operator;
        });

        $this->info('Pemilik platform berhasil disiapkan. Kata sandi tidak dicatat. Aktifkan MFA setelah masuk.');

        return self::SUCCESS;
    }
}
