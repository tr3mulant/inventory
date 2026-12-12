<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Back Order Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionBackOrderTest extends FunctionalTestCase
{
    public function test_inventory_transaction_back_order()
    {
        $transaction = $this->newTransaction();

        $transaction->backOrder(500);

        $this->assertEquals(500, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_BACK_ORDERED, $transaction->state);
    }

    public function test_inventory_transaction_back_order_filled()
    {
        $transaction = $this->newTransaction();

        $transaction->backOrder(25);

        $stock = $transaction->getStockRecord();

        $stock->put(5);

        $transaction->fillBackOrder();

        $this->assertEquals(25, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_BACK_ORDER_FILLED, $transaction->state);
    }

    public function test_inventory_transaction_back_order_invalid_quantity_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->backOrder('40s');
    }

    public function test_inventory_transaction_back_order_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->checkout(5)->backOrder(3);
    }

    public function test_inventory_transaction_back_order_filled_default_reason()
    {
        $transaction = $this->newTransaction();

        $transaction->backOrder(5);

        $stock = $transaction->getStockRecord();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->fillBackOrder();

        $this->assertEquals('test', $stock->reason);
    }
}
