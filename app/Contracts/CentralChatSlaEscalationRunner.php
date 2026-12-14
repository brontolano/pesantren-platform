<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface CentralChatSlaEscalationRunner
{
    /** @return array{checked:int, escalated:int, ticket_ids:array<int,int>} */
    public function run(?CarbonInterface $now = null): array;
}
