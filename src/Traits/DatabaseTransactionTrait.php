<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Stevebauman\Inventory\Exceptions\NotEnoughStockException;

/**
 * Trait DatabaseTransactionTrait.
 */
trait DatabaseTransactionTrait
{
    /**
     * Alias for firing events easily that implement this trait.
     *
     * @param  string  $name
     * @param  array<string, mixed>  $args
     * @return mixed
     */
    protected function fireEvent($name, $args = [])
    {
        return Event::dispatch((string) $name, (array) $args);
    }

    /**
     * Runs a write inside a database transaction. Commits, fires the event
     * and returns the write's result when that result is truthy. Rolls back
     * and returns false when it is falsy or the write throws an exception.
     * Rolls back and rethrows a NotEnoughStockException and any other
     * throwable.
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

        $committed = false;

        try {
            if ($result = $write()) {
                $this->dbCommitTransaction();

                $committed = true;

                if ($event) {
                    $this->fireEvent($event, $args);
                }

                return $result;
            }
        } catch (\Throwable $e) {
            if (! $committed) {
                $this->dbRollbackTransaction();
            }

            if (! $e instanceof \Exception || $e instanceof NotEnoughStockException) {
                throw $e;
            }

            return false;
        }

        $this->dbRollbackTransaction();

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
