<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Remove Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionRemoveTest extends FunctionalTestCase
{
    public function test_inventory_transaction_remove()
    {
        $transaction = $this->newTransaction();

        $transaction->remove(5, 'Removed from inventory', 25);

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_REMOVED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('Removed from inventory', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_remove_partial()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->remove(2);

        $this->assertEquals(3, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_ON_HOLD, $transaction->state);
    }

    public function test_inventory_transaction_remove_partial_failure_rollback()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->hold(5)->remove('testing');

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_ON_HOLD, $transaction->state);
    }

    public function test_inventory_transaction_remove_partial_all()
    {
        $transaction = $this->newTransaction();

        $transaction->hold(5)->remove(10);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_INVENTORY_REMOVED, $transaction->state);
    }

    public function test_inventory_transaction_remove_invalid_quantity_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->remove('10a');
    }

    public function test_inventory_transaction_remove_blank_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->remove();
    }

    public function test_inventory_transaction_remove_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->ordered(5)->remove();
    }

    public function test_inventory_transaction_remove_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->remove(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
