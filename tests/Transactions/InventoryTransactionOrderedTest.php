<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Ordered Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionOrderedTest extends FunctionalTestCase
{
    public function test_inventory_transaction_ordered()
    {
        $transaction = $this->newTransaction();

        $transaction->ordered(5);

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_ORDERED_PENDING, $transaction->state);
    }

    public function test_inventory_transaction_ordered_received()
    {
        $transaction = $this->newTransaction();

        $transaction->ordered(5)->received(5, 'Received Order', 25);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_ORDERED_RECEIVED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('Received Order', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_ordered_received_partial()
    {
        $transaction = $this->newTransaction();

        $transaction->ordered(5)->received(2);

        $this->assertEquals(3, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_ORDERED_PENDING, $transaction->state);
    }

    public function test_inventory_transaction_ordered_received_partial_all()
    {
        $transaction = $this->newTransaction();

        $transaction->ordered(5)->received(10);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_ORDERED_RECEIVED, $transaction->state);
    }

    public function test_inventory_transaction_ordered_invalid_quantity_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->ordered('40a');
    }

    public function test_inventory_transaction_ordered_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->reserved(5)->ordered(10);
    }

    public function test_inventory_transaction_received_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->ordered(5)->received(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
