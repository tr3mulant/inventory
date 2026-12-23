<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Exceptions\NotEnoughStockException;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Sold Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionSoldTest extends FunctionalTestCase
{
    public function test_inventory_transaction_sold()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5, 'Sold some', 25);

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals(15, $stock->quantity);
        $this->assertEquals('Sold some', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_inventory_transaction_sold_not_enough_stock_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\NotEnoughStockException');

        $transaction->sold(5000);
    }

    public function test_inventory_transaction_sold_from_a_stale_stock_throws_and_writes_nothing()
    {
        $transaction = $this->newTransaction();
        $stock = $transaction->getStockRecord();

        InventoryStock::find($stock->id)->take(18);
        $level = DB::transactionLevel();

        try {
            $transaction->sold(5);
            $this->fail('NotEnoughStockException was not thrown.');
        } catch (NotEnoughStockException $e) {
            $this->assertEquals(2, $stock->fresh()->quantity);
            $this->assertFalse($transaction->exists);
            $this->assertSame($level, DB::transactionLevel());
        }
    }

    public function test_inventory_transaction_sold_invalid_quantity_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->sold('50a');
    }

    public function test_inventory_transaction_sold_and_then_returned()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returned();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_sold_and_then_returned_all()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returnedAll();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_sold_and_then_returned_partial()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returned(2);

        $this->assertEquals(3, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    public function test_inventory_transaction_sold_and_then_returned_partial_all()
    {
        $transaction = $this->newTransaction();

        $transaction->sold(5)->returned(5);

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_sold_amount()
    {
        $transaction = $this->newTransaction();

        $transaction->soldAmount(5);

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    public function test_inventory_transaction_sold_amount_invalid_quantity_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->soldAmount('40a');
    }

    public function test_inventory_transaction_sold_amount_not_enough_stock_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\NotEnoughStockException');

        $transaction->soldAmount(5000);
    }

    public function test_inventory_transaction_sold_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->sold(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
