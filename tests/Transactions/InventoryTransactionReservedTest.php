<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Exceptions\NotEnoughStockException;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Reserved Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionReservedTest extends FunctionalTestCase
{
    public function test_inventory_transaction_reserved()
    {
        $transaction = $this->newTransaction();

        $transaction->reserved(10, $backOrder = false, 'Reservation', 25);

        $this->assertEquals(10, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RESERVED, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals(10, $stock->quantity);
        $this->assertEquals('Reservation', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_reserved_not_enough_stock_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\NotEnoughStockException');

        $transaction->reserved(100);
    }

    public function test_inventory_transaction_reserved_from_a_stale_stock_throws()
    {
        $transaction = $this->newTransaction();
        $stock = $transaction->getStockRecord();

        InventoryStock::find($stock->id)->take(18);

        try {
            $transaction->reserved(5);
            $this->fail('NotEnoughStockException was not thrown.');
        } catch (NotEnoughStockException $e) {
            $this->assertEquals(2, $stock->fresh()->quantity);
        }
    }

    public function test_inventory_transaction_reserved_back_orders_when_stock_is_too_low()
    {
        $transaction = $this->newTransaction();

        $this->assertSame($transaction, $transaction->reserved(500, true));

        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_BACK_ORDERED, $transaction->fresh()->state);
        $this->assertEquals(500, $transaction->fresh()->quantity);
        $this->assertEquals(20, $transaction->getStockRecord()->fresh()->quantity);
    }

    public function test_inventory_transaction_reserved_from_a_stale_stock_back_orders()
    {
        $transaction = $this->newTransaction();
        $stock = $transaction->getStockRecord();

        InventoryStock::find($stock->id)->take(18);

        $transaction->reserved(5, true);

        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_BACK_ORDERED, $transaction->fresh()->state);
        $this->assertEquals(2, $stock->fresh()->quantity);
    }

    public function test_inventory_transaction_reserved_invalid_quantity_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->reserved('40a');
    }

    public function test_inventory_transaction_reserved_invalid_transaction_state_exception()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->hold(5)->reserved(20);
    }

    public function test_inventory_transaction_reserved_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->reserved();

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RESERVED, $transaction->state);
    }

    public function test_inventory_transaction_reserved_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->reserved(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
