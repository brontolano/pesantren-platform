<?php

declare(strict_types=1);

namespace App\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

final class AppendOnlyAuditLogBuilder extends Builder
{
    public function update(array $values)
    {
        $this->denyMutation();
    }

    public function delete()
    {
        $this->denyMutation();
    }

    public function forceDelete()
    {
        $this->denyMutation();
    }

    public function upsert(array $values, $uniqueBy, $update = null)
    {
        $this->denyMutation();
    }

    public function touch($column = null)
    {
        $this->denyMutation();
    }

    public function increment($column, $amount = 1, array $extra = [])
    {
        $this->denyMutation();
    }

    public function decrement($column, $amount = 1, array $extra = [])
    {
        $this->denyMutation();
    }

    public function incrementEach(array $columns, array $extra = [])
    {
        $this->denyMutation();
    }

    public function decrementEach(array $columns, array $extra = [])
    {
        $this->denyMutation();
    }

    public function __call($method, $parameters)
    {
        if (in_array(strtolower((string) $method), ['truncate', 'updateorinsert'], true)) {
            $this->denyMutation();
        }

        return parent::__call($method, $parameters);
    }

    private function denyMutation(): never
    {
        throw new LogicException('Audit log records are append-only.');
    }
}
