<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AuditLog;
use Illuminate\Database\Query\Builder;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class AuditLogBuilderTest extends TestCase
{
    #[TestWith(['update', [['action' => 'changed']]])]
    #[TestWith(['delete'])]
    #[TestWith(['forceDelete'])]
    #[TestWith(['upsert', [[['id' => 1, 'action' => 'changed']], 'id']])]
    #[TestWith(['touch'])]
    #[TestWith(['increment', ['id']])]
    #[TestWith(['decrement', ['id']])]
    #[TestWith(['incrementEach', [['id' => 1]]])]
    #[TestWith(['decrementEach', [['id' => 1]]])]
    #[TestWith(['truncate'])]
    #[TestWith(['updateOrInsert', [['id' => 1], ['action' => 'changed']]])]
    public function test_audit_log_rejects_bulk_mutations(string $method, array $arguments = []): void
    {
        $query = (new AuditLog)->newEloquentBuilder($this->createStub(Builder::class));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audit log records are append-only.');

        $query->{$method}(...$arguments);
    }
}
