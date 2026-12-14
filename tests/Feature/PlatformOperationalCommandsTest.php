<?php

namespace Tests\Feature;

use App\Contracts\CentralChatRetentionRunner;
use App\Contracts\CentralChatSlaEscalationRunner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Tests\TestCase;

class PlatformOperationalCommandsTest extends TestCase
{
    public function test_sla_command_mengembalikan_failure_saat_service_gagal(): void
    {
        $service = Mockery::mock(CentralChatSlaEscalationRunner::class);
        $service->shouldReceive('run')->once()->andThrow(new \RuntimeException('service gagal'));
        $this->app->instance(CentralChatSlaEscalationRunner::class, $service);

        $this->assertSame(Command::FAILURE, Artisan::call('platform:chat-sla-escalate'));
    }

    public function test_anonymization_command_mengembalikan_failure_saat_service_gagal(): void
    {
        $service = Mockery::mock(CentralChatRetentionRunner::class);
        $service->shouldReceive('anonymize')->once()->andThrow(new \RuntimeException('service gagal'));
        $this->app->instance(CentralChatRetentionRunner::class, $service);

        $this->assertSame(Command::FAILURE, Artisan::call('platform:chat-anonymize'));
    }
}
