<?php

namespace Tests\Unit;

use Modules\Kegiatan\Services\SuratIzinSantriService;
use PHPUnit\Framework\TestCase;

class SuratIzinSantriServiceTest extends TestCase
{
    public function test_cache_key_memuat_tenant_dan_id_izin(): void
    {
        $method = new \ReflectionMethod(SuratIzinSantriService::class, 'cacheKeyFor');

        $keyA = $method->invoke(null, 'pesantren-a', '7');
        $keyB = $method->invoke(null, 'pesantren-b', '7');

        $this->assertSame('surat_izin_pesantren-a_7_v1', $keyA);
        $this->assertSame('surat_izin_pesantren-b_7_v1', $keyB);
        $this->assertNotSame($keyA, $keyB);
    }
}
