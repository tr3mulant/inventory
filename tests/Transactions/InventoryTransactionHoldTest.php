<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Hold Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionHoldTest extends FunctionalTestCase
{
    public function test_inventory_transaction_hold()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(10, 'Holding', 25);

        $this->assertEquals(10, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_ON_HOLD, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('Holding', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_hold_invalid_quantity_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->hold('40a');
    }

    public function test_inventory_transaction_hold_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->ordered(5)->hold(5);
    }

    public function test_inventory_transaction_hold_not_enough_stock_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\NotEnoughStockException');

        $transaction->hold(500);
    }

    public function test_inventory_transaction_hold_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->hold(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
