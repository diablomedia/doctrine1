<?php

declare(strict_types=1);

use Eris\TestTrait;

abstract class WritePropertyTestBase extends Doctrine_UnitTestCase
{
    use TestTrait;

    // Roll back each example, including the smaller examples Eris retries on failure.
    protected function isolated(callable $check): Closure
    {
        return function (...$args) use ($check): void {
            $this->conn->beginTransaction();
            try {
                $check(...$args);
            } finally {
                $this->conn->rollback();
                $this->conn->clear();
            }
        };
    }
}
