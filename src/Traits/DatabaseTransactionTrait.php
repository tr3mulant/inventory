<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Trait DatabaseTransactionTrait.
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
     * throws an exception. Rolls back and rethrows any other throwable.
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
     */
    protected function dbTransaction(callable $write, $event = '', $args = [])
    {
        $this->dbStartTransaction();

        $level = DB::transactionLevel();

        try {
            if ($result = $write()) {
                $this->dbCommitTransaction();

                if ($event) {
                    $this->fireEvent($event, $args);
                }

                return $result;
            }
        } catch (\Exception $e) {
        } catch (\Throwable $e) {
            if (DB::transactionLevel() >= $level) {
                $this->dbRollbackTransaction();
            }

            throw $e;
        }

        if (DB::transactionLevel() >= $level) {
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
        DB::beginTransaction();
    }

    /**
     * Alias for committing a database transaction.
     *
     * @return void
     */
    protected function dbCommitTransaction()
    {
        DB::commit();
    }

    /**
     * Alias for rolling back a transaction.
     *
     * @return void
     */
    protected function dbRollbackTransaction()
    {
        DB::rollback();
    }
}
