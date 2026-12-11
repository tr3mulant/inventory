<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Release Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionReleaseTest extends FunctionalTestCase
{
    public function test_inventory_transaction_release()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->release(null, 'Released', 25);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_RELEASED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('Released', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_release_partial()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->release(2);

        $this->assertEquals(3, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_ON_HOLD, $transaction->state);
    }

    public function test_inventory_transaction_release_all()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->releaseAll();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_RELEASED, $transaction->state);
    }

    public function test_inventory_transaction_release_partial_all()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->release(10);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_RELEASED, $transaction->state);
    }

    public function test_inventory_transaction_release_invalid_quantity()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');
        $transaction->hold(5)->release('asddsa');

        $this->assertEquals(5, $transaction->quantity);
    }

    public function test_inventory_transaction_release_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->ordered(5)->release();
    }

    public function test_inventory_transaction_release_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->twice()->andReturn('test');

        $transaction->hold(5)->release(3);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
