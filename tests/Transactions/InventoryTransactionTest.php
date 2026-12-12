<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionTest extends FunctionalTestCase
{
    public function test_inventory_transaction_stock_not_found_exception()
    {
        $transaction = $this->newTransaction();

        $transaction->stock_id = 15;

        $this->expectException('Stevebauman\Inventory\Exceptions\StockNotFoundException');

        $transaction->getStockRecord();
    }

    public function test_inventory_transaction_set_state_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->state = 'test';
    }

    public function test_inventory_transaction_set_state_success()
    {
        $transaction = $this->newTransaction();

        $transaction->state = InventoryTransaction::STATE_COMMERCE_RESERVED;

        $this->assertEquals($transaction->state, InventoryTransaction::STATE_COMMERCE_RESERVED);
    }

    public function test_inventory_transaction_get_by_state()
    {
        $transaction = $this->newTransaction();

        $transaction->reserved(2);

        $results = InventoryTransaction::getByState(InventoryTransaction::STATE_COMMERCE_RESERVED);

        $this->assertEquals(1, $results->count());
    }
}
