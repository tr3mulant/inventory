<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Traits\DatabaseTransactionTrait;

/**
 * An inventory event fires only for a write the database kept.
 */
#[CoversTrait(DatabaseTransactionTrait::class)]
class EventAfterCommitTest extends FunctionalTestCase
{
    private int $added = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Event::listen('inventory.stock.added', function () {
            $this->added++;
        });
    }

    public function test_event_fires_before_the_call_returns_without_an_outer_transaction()
    {
        $this->newInventoryStock()->put(10);

        $this->assertSame(1, $this->added);
    }

    public function test_event_fires_once_after_the_outer_transaction_commits()
    {
        $stock = $this->newInventoryStock();

        DB::beginTransaction();
        $stock->put(10);

        $this->assertSame(0, $this->added);

        DB::commit();

        $this->assertSame(1, $this->added);
    }

    public function test_event_does_not_fire_when_the_outer_transaction_rolls_back()
    {
        $stock = $this->newInventoryStock();

        DB::beginTransaction();
        $stock->put(10);
        DB::rollBack();

        $this->assertSame(0, $this->added);
        $this->assertEquals(20, $stock->fresh()->quantity);
    }

    public function test_event_does_not_fire_when_the_library_rolls_back_a_nested_write()
    {
        $transaction = $this->newTransaction();
        $transaction->sold(5);

        InventoryTransaction::saving(fn () => false);

        $this->assertFalse($transaction->returned(5));
        $this->assertSame(0, $this->added);
        $this->assertEquals(15, $transaction->getStockRecord()->fresh()->quantity);
    }
}
