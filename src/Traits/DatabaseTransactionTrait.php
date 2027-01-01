<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Stevebauman\Inventory\Exceptions\NotEnoughStockException;

/**
 * Trait DatabaseTransactionTrait.
 *
 * @phpstan-require-extends Model
 */
trait DatabaseTransactionTrait
{
    /**
     * Fires an event once the database has kept the write it reports: at
     * once when no transaction is open, otherwise when the outermost
     * transaction commits. Never fires if that transaction rolls back.
     *
     * @param  string  $name
     * @param  array<string, mixed>  $args
     * @return void
     */
    protected function fireEvent($name, $args = [])
    {
        DB::afterCommit(fn () => Event::dispatch((string) $name, (array) $args));
    }

    /**
     * Runs a write inside a database transaction. Commits, fires the event
     * through fireEvent() and returns the write's result when that result
     * is truthy. Rolls back and returns false when it is falsy or the write
     * throws an exception. Rolls back and rethrows a NotEnoughStockException
     * and any other throwable.
     *
     * The rollback only runs while this helper's own transaction level is
     * still open. A listener that throws does so after the commit has closed
     * that level, where a rollback would undo the caller's transaction.
     *
     * @template T
     *
     * @param  callable(): T  $write
     * @param  string  $event
     * @param  array<string, mixed>  $args
     * @return T|false
     *
     * @throws NotEnoughStockException
     */
    protected function dbTransaction(callable $write, $event = '', $args = [])
    {
        $this->dbStartTransaction();

        $level = $this->getConnection()->transactionLevel();

        try {
            if ($result = $write()) {
                $this->dbCommitTransaction();

                if ($event) {
                    $this->fireEvent($event, $args);
                }

                return $result;
            }
        } catch (\Throwable $e) {
            if ($this->getConnection()->transactionLevel() >= $level) {
                $this->dbRollbackTransaction();
            }

            if (! $e instanceof \Exception || $e instanceof NotEnoughStockException) {
                throw $e;
            }

            return false;
        }

        if ($this->getConnection()->transactionLevel() >= $level) {
            $this->dbRollbackTransaction();
        }

        return false;
    }

    /**
     * Alias for beginning a database transaction.
     *
     * @return void
     */
    protected function dbStartTransaction()
    {
        $this->getConnection()->beginTransaction();
    }

    /**
     * Alias for committing a database transaction.
     *
     * @return void
     */
    protected function dbCommitTransaction()
    {
        $this->getConnection()->commit();
    }

    /**
     * Alias for rolling back a transaction.
     *
     * @return void
     */
    protected function dbRollbackTransaction()
    {
        $this->getConnection()->rollBack();
    }
}
