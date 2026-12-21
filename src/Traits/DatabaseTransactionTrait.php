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
