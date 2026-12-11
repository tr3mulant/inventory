<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Cancelled Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionCancelledTest extends FunctionalTestCase
{
    public function test_inventory_transaction_cancel_after_reserved()
    {
        $transaction = $this->newTransaction();

        $transaction->reserved(5)->cancel();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_CANCELLED, $transaction->state);
    }

    public function test_inventory_transaction_cancel_after_on_hold()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->cancel();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_CANCELLED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals(20, $stock->quantity);
    }

    public function test_inventory_transaction_cancel_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->cancel();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_CANCELLED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals(20, $stock->quantity);
    }

    public function test_inventory_transaction_cancel_after_back_order()
    {
        $transaction = $this->newTransaction();

        $transaction->backOrder(500)->cancel();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_CANCELLED, $transaction->state);
    }

    public function test_inventory_transaction_cancel_after_ordered()
    {
        $transaction = $this->newTransaction();

        $transaction->ordered(500)->cancel();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_CANCELLED, $transaction->state);
    }

    public function test_inventory_transaction_cancel_after_opened()
    {
        $transaction = $this->newTransaction();

        $transaction->cancel();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_CANCELLED, $transaction->state);
    }

    public function test_inventory_transaction_cancel_after_cancel_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->cancel()->cancel();
    }

    public function test_inventory_transaction_cancelled_default_reason()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5);

        $stock = $transaction->getStockRecord();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->cancel();

        $this->assertEquals('test', $stock->reason);
    }
}
