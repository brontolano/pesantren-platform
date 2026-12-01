<?php

namespace App\Services\Tenancy;

interface DomainTxtRecordResolver
{
    /** @return list<string> */
    public function values(string $host): array;
}
