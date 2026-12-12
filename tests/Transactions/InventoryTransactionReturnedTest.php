<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Returned Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionReturnedTest extends FunctionalTestCase
{
    public function test_inventory_transaction_returned_after_sold()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returned(5, 'Returned', 25);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('Returned', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_returned_all_after_sold()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returnedAll();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_returned_partial_after_sold()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returned(3);

        $this->assertEquals(2, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    public function test_inventory_transaction_returned_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->returned();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_returned_all_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->returnedAll();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_returned_partial_after_checkout_rollback()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');
        $transaction->checkout(5)->returned('testing');

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_CHECKOUT, $transaction->state);
    }

    public function test_inventory_transaction_returned_partial_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->returned(2);

        $this->assertEquals(3, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_CHECKOUT, $transaction->state);
    }

    public function test_inventory_transaction_returned_partial_after_sold_roll_back()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->sold(5)->returned('testing');

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    public function test_inventory_transaction_returned_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->returned(5);
    }

    public function test_inventory_transaction_returned_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->twice()->andReturn('test');

        $transaction->sold(5)->returned(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
