<?php

namespace Stevebauman\Inventory\Tests\Transactions;

use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Tests\FunctionalTestCase;

/**
 * Inventory Transaction Checkout Test
 */
#[CoversClass(InventoryTransaction::class)]
class InventoryTransactionCheckoutTest extends FunctionalTestCase
{
    public function test_inventory_transaction_checkout()
    {
        $transaction = $this->newTransaction();

        // DB::shouldReceive('startTransaction')->once();

        // DB::shouldReceive('commit')->once();

        $transaction->checkout(5, 'Checking out', 25);

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_CHECKOUT, $transaction->state);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('Checking out', $stock->reason);
        $this->assertEquals(25, $stock->cost);
    }

    public function test_checkout_uses_the_default_reason_when_the_translation_is_not_a_string()
    {
        Lang::addLines(['reasons.transactions.checkout' => ['not', 'a string']], 'en', 'inventory');

        $transaction = $this->newTransaction();

        $transaction->checkout(5);

        $movement = $transaction->getStockRecord()->getLastMovement();

        $this->assertEquals(Lang::get('inventory::reasons.change'), $movement->reason);
    }

    public function test_inventory_transaction_is_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5);

        $this->assertTrue($transaction->isCheckout());
    }

    public function test_inventory_transaction_is_not_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->reserved(5);

        $this->assertFalse($transaction->isCheckout());
    }

    public function test_inventory_transaction_checkout_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\NotEnoughStockException');

        $transaction->checkout(5000);
    }

    public function test_inventory_transaction_checkout_quantity_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $transaction->checkout('30as');
    }

    public function test_inventory_transaction_reservation_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->reserved();

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RESERVED, $transaction->state);
    }

    /**
     * The transaction quantity stays at 5 because a partial reserve cannot be made on a checkout.
     */
    public function test_inventory_transaction_reservation_after_checkout_quantity()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->reserved(500);

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RESERVED, $transaction->state);
    }

    /**
     * This fails because the transaction is already set to checkout, a quantity update could simply be made
     * instead of calling checkout again.
     */
    public function test_inventory_transaction_checkout_after_checkout_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->checkout(5)->checkout(500);
    }

    /*
     * This works because you can always update the quantity on any transaction
     * if needed
     */
    public function test_inventory_transaction_quantity_update_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5);

        $transaction->quantity = 10;
        $transaction->save();

        $this->assertEquals(10, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_CHECKOUT, $transaction->state);
    }

    public function test_inventory_transaction_returned_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->returned();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_returned_partial_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->returned(2);

        $this->assertEquals(3, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_CHECKOUT, $transaction->state);
    }

    public function test_inventory_transaction_sold_after_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->sold();

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    public function test_inventory_transaction_sold_amount_after_checkout_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->checkout(5)->sold(500);
    }

    public function test_inventory_transaction_sold_after_reservation_and_checkout()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->reserved()->sold();

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    public function test_inventory_transaction_checkout_sold_and_returned()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->reserved()->sold()->returned();

        $this->assertEquals(0, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->state);
    }

    public function test_inventory_transaction_checkout_sold_and_returned_partial()
    {
        $transaction = $this->newTransaction();

        $transaction->checkout(5)->reserved()->sold()->returned(3);

        $this->assertEquals(2, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_SOLD, $transaction->state);
    }

    /**
     * This fails because when a stock is returned a new transaction must be created
     * for any functions. It's an 'end of the line' state.
     */
    public function test_inventory_transaction_checkout_sold_returned_and_reserved_failure()
    {
        $transaction = $this->newTransaction();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidTransactionStateException');

        $transaction->checkout(5)->reserved()->sold()->returned()->reserved(5);

        $transaction->checkout(5)->reserved()->sold()->returned()->reserved();
    }

    public function test_inventory_transaction_checkout_reserved()
    {
        $transaction = $this->newTransaction();

        $transaction->reserved(5)->checkout();

        $this->assertEquals(5, $transaction->quantity);
        $this->assertEquals(InventoryTransaction::STATE_COMMERCE_CHECKOUT, $transaction->state);
    }

    public function test_inventory_transaction_checkout_default_reason()
    {
        $transaction = $this->newTransaction();

        Lang::shouldReceive('get')->once()->andReturn('test');

        $transaction->checkout(5);

        $stock = $transaction->getStockRecord();

        $this->assertEquals('test', $stock->reason);
    }
}
