<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Foundation\Testing\DatabaseTransactionsManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Stevebauman\Inventory\Models\Inventory;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Models\InventoryTransaction;
use Stevebauman\Inventory\Models\Supplier;
use Stevebauman\Inventory\Traits\DatabaseTransactionTrait;

/**
 * A model event listener that returns false makes save() return false
 * without throwing. The write helpers must still close their transaction.
 */
#[CoversTrait(DatabaseTransactionTrait::class)]
class VetoedWriteTransactionTest extends FunctionalTestCase
{
    /**
     * @return array<string, array{callable(InventoryStock, self): mixed}>
     */
    public static function stockWrites(): array
    {
        return [
            'put' => [fn (InventoryStock $stock) => $stock->put(10)],
            'take' => [fn (InventoryStock $stock) => $stock->take(10)],
            'move' => [fn (InventoryStock $stock, self $test) => $stock->moveTo($test->newLocation())],
            'rollback' => [fn (InventoryStock $stock) => $stock->rollback()],
        ];
    }

    #[DataProvider('stockWrites')]
    public function test_vetoed_stock_write_closes_its_transaction(callable $write)
    {
        $stock = $this->newInventoryStock();
        $level = DB::transactionLevel();

        InventoryStock::updating(fn () => false);

        $this->assertFalse($write($stock, $this));
        $this->assertSame($level, DB::transactionLevel());
    }

    public function test_write_after_vetoed_write_persists()
    {
        $stock = $this->newInventoryStock();

        InventoryStock::updating(fn () => false);
        $stock->put(10);
        InventoryStock::flushEventListeners();

        $stock->refresh()->put(5);

        // What a closing connection does to a transaction nobody committed.
        DB::rollBack(0);

        $this->assertEquals(25, $stock->fresh()->quantity);
    }

    /**
     * @return array<string, array{class-string, callable(InventoryTransaction): mixed}>
     */
    public static function transactionWrites(): array
    {
        return [
            'save vetoed' => [InventoryTransaction::class, fn (InventoryTransaction $t) => $t->ordered(5)],
            'take and save, save vetoed' => [InventoryTransaction::class, fn (InventoryTransaction $t) => $t->sold(5)],
            'take and save, take vetoed' => [InventoryStock::class, fn (InventoryTransaction $t) => $t->sold(5)],
            'put and save, save vetoed' => [InventoryTransaction::class, fn (InventoryTransaction $t) => $t->returned(5)],
            'put and save, put vetoed' => [InventoryStock::class, fn (InventoryTransaction $t) => $t->returned(5)],
        ];
    }

    #[DataProvider('transactionWrites')]
    public function test_vetoed_transaction_write_closes_its_transaction(string $vetoed, callable $write)
    {
        $transaction = $this->newTransaction();

        if (str_contains($this->dataName(), 'put and save')) {
            $transaction->sold(5);
        }

        $level = DB::transactionLevel();

        $vetoed::saving(fn () => false);

        $this->assertFalse($write($transaction));
        $this->assertSame($level, DB::transactionLevel());
    }

    public function test_take_vetoed_after_stock_change_does_not_save_the_transaction()
    {
        $transaction = $this->newTransaction();

        InventoryTransaction::saving(fn () => false);

        $this->assertFalse($transaction->sold(5));
        $this->assertEquals(20, $transaction->getStockRecord()->fresh()->quantity);
    }

    public function test_make_variant_closes_its_transaction_when_either_save_is_vetoed()
    {
        $parent = $this->newInventory();
        $variant = $this->newInventory();
        $level = DB::transactionLevel();

        Inventory::updating(fn (Inventory $item) => ! $item->is($parent));

        $this->assertFalse($variant->makeVariantOf($parent));
        $this->assertSame($level, DB::transactionLevel());
        $this->assertNull($variant->fresh()->parent_id);

        Inventory::flushEventListeners();
        Inventory::updating(fn () => false);

        $this->assertFalse($this->newInventory()->makeVariantOf($parent));
        $this->assertSame($level, DB::transactionLevel());
    }

    public function test_create_variant_leaves_the_callers_transaction_open()
    {
        $item = $this->newInventory();

        DB::beginTransaction();
        $level = DB::transactionLevel();

        $this->assertInstanceOf(Inventory::class, $item->createVariant($this->generateSku(), 'Cherry Coke'));
        $this->assertSame($level, DB::transactionLevel());

        Inventory::creating(fn () => false);

        $this->assertFalse($item->createVariant($this->generateSku(), 'Cherry Coke'));
        $this->assertSame($level, DB::transactionLevel());

        DB::rollBack();
    }

    public function test_throwing_event_listener_surfaces_at_the_callers_commit()
    {
        $stock = $this->newInventoryStock();

        Event::listen('inventory.stock.added', fn () => throw new \RuntimeException);

        DB::beginTransaction();
        $level = DB::transactionLevel();

        $this->assertSame($stock, $stock->put(10));
        $this->assertSame($level, DB::transactionLevel());

        try {
            DB::commit();
            $this->fail('The exception was swallowed.');
        } catch (\RuntimeException $e) {
            $this->assertSame(0, DB::transactionLevel());
            $this->assertEquals(30, $stock->fresh()->quantity);
        }
    }

    public function test_throwing_event_listener_returns_false_for_a_kept_write_without_an_outer_transaction()
    {
        $stock = $this->newInventoryStock();
        $transaction = $this->newTransaction();
        $transaction->sold(5);

        Event::listen('inventory.stock.added', fn () => throw new \RuntimeException);

        $this->assertFalse($stock->put(10));
        $this->assertEquals(30, $stock->fresh()->quantity);

        $this->assertFalse($transaction->returned(5));
        $this->assertEquals(20, $transaction->getStockRecord()->fresh()->quantity);
        $this->assertSame(InventoryTransaction::STATE_COMMERCE_RETURNED, $transaction->fresh()->state);

        $this->assertSame(0, DB::transactionLevel());
    }

    public function test_throwing_event_listener_leaves_a_test_wrapper_transaction_open()
    {
        $transaction = $this->newTransaction();
        $transaction->sold(5);

        Event::listen('inventory.stock.added', fn () => throw new \RuntimeException);

        // What RefreshDatabase does: its manager runs the after-commit
        // callbacks when the level drops back to the wrapping transaction.
        $connection = DB::connection();
        $connection->setTransactionManager(new DatabaseTransactionsManager([$connection->getName()]));
        $connection->beginTransaction();

        try {
            $this->assertFalse($transaction->returned(5));
            $this->assertSame(1, DB::transactionLevel());
            $this->assertEquals(20, $transaction->getStockRecord()->fresh()->quantity);
        } finally {
            DB::rollBack(0);
        }
    }

    public function test_listener_that_throws_an_error_closes_the_transaction()
    {
        $stock = $this->newInventoryStock();
        $level = DB::transactionLevel();

        InventoryStock::updating(fn () => throw new \TypeError('listener bug'));

        try {
            $stock->put(10);
            $this->fail('The error was swallowed.');
        } catch (\TypeError $e) {
            $this->assertSame($level, DB::transactionLevel());
        }
    }

    /**
     * @return array<string, array{bool, callable(Inventory, Supplier): mixed, string}>
     */
    public static function supplierWrites(): array
    {
        return [
            'addSupplier' => [false, fn (Inventory $item, Supplier $supplier) => $item->addSupplier($supplier), 'inventory.supplier.attached'],
            'removeSupplier' => [true, fn (Inventory $item, Supplier $supplier) => $item->removeSupplier($supplier), 'inventory.supplier.detached'],
            'addItem' => [false, fn (Inventory $item, Supplier $supplier) => $supplier->addItem($item), 'inventory.supplier.attached'],
            'removeItem' => [true, fn (Inventory $item, Supplier $supplier) => $supplier->removeItem($item), 'inventory.supplier.detached'],
        ];
    }

    #[DataProvider('supplierWrites')]
    public function test_throwing_supplier_listener_leaves_a_test_wrapper_transaction_open(bool $attached, callable $write, string $event)
    {
        [$item, $supplier] = $this->itemAndSupplier($attached);

        Event::listen($event, fn () => throw new \RuntimeException);

        $connection = DB::connection();
        $connection->setTransactionManager(new DatabaseTransactionsManager([$connection->getName()]));
        $connection->beginTransaction();

        try {
            $this->assertFalse($write($item, $supplier));
            $this->assertSame(1, DB::transactionLevel());
            $this->assertSame(! $attached, $item->suppliers()->whereKey($supplier->getKey())->exists());
        } finally {
            DB::rollBack(0);
        }
    }

    #[DataProvider('supplierWrites')]
    public function test_throwing_supplier_listener_returns_false_for_a_kept_write_without_an_outer_transaction(bool $attached, callable $write, string $event)
    {
        [$item, $supplier] = $this->itemAndSupplier($attached);

        Event::listen($event, fn () => throw new \RuntimeException);

        $this->assertFalse($write($item, $supplier));
        $this->assertSame(! $attached, $item->suppliers()->whereKey($supplier->getKey())->exists());
        $this->assertSame(0, DB::transactionLevel());
    }

    #[DataProvider('supplierWrites')]
    public function test_throwing_supplier_listener_waits_for_the_callers_commit(bool $attached, callable $write, string $event)
    {
        [$item, $supplier] = $this->itemAndSupplier($attached);

        Event::listen($event, fn () => throw new \RuntimeException);

        DB::beginTransaction();

        try {
            $this->assertTrue($write($item, $supplier));
            $this->assertSame(1, DB::transactionLevel());
        } finally {
            DB::rollBack(0);
        }
    }

    /**
     * @return array{Inventory, Supplier}
     */
    private function itemAndSupplier(bool $attached): array
    {
        $item = $this->newInventory();
        $supplier = $this->newSupplier();

        if ($attached) {
            $item->suppliers()->attach($supplier);
        }

        return [$item, $supplier];
    }
}
