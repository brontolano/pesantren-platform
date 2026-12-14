<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface CentralChatRetentionRunner
{
    /** @return array{scanned:int, anonymized:int, messages:int} */
    public function anonymize(?CarbonInterface $now = null): array;
}
