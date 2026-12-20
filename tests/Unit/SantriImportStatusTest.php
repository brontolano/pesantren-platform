<?php

namespace Tests\Unit;

use Modules\Kesantrian\Services\SantriImportService;
use ReflectionMethod;
use Tests\TestCase;

class SantriImportStatusTest extends TestCase
{
    public function test_pengabdian_import_value_is_not_normalized_to_lulus(): void
    {
        $normalizer = new ReflectionMethod(SantriImportService::class, 'normalizeStatus');
        $service = new SantriImportService;

        $this->assertSame('pengabdian', $normalizer->invoke($service, 'Pengabdian'));
        $this->assertSame('lulus', $normalizer->invoke($service, 'Alumni'));
    }
}
