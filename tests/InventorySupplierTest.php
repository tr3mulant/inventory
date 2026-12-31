<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Exceptions\InvalidSupplierException;
use Stevebauman\Inventory\Models\Inventory;
use Stevebauman\Inventory\Models\Supplier;
use Stevebauman\Inventory\Traits\InventoryTrait;

/**
 * Inventory Supplier Test
 */
#[CoversTrait(InventoryTrait::class)]
class InventorySupplierTest extends FunctionalTestCase
{
    /**
     * Test inventory supplier attach
     *
     * @return void
     */
    public function test_inventory_supplier_attach()
    {
        $item = $this->newInventory();

        $newSupplier = $this->newSupplier();

        // Sometimes we get "facade root not set" errors, so we have to do
        // this on the first test.  Why?  ...  Laravel I guess is why.
        DB::shouldReceive('beginTransaction')->once()->andReturn(true);
        DB::shouldReceive('commit')->once()->andReturn(true);
        DB::shouldReceive('afterCommit')->once()->andReturnUsing(fn (callable $fire) => $fire());

        $item->addSupplier($newSupplier);

        $supplier = $item->suppliers()->first();

        $this->assertEquals('Supplier', $supplier->name);
    }

    /**
     * Test inventory supplier detach
     *
     * @return void
     */
    public function test_inventory_supplier_detach()
    {
        $item1 = $this->newInventory();

        $newSupplier = $this->newSupplier();

        $item1->addSupplier($newSupplier);

        $item = Inventory::find($item1->id);

        $this->assertTrue($item->removeSupplier($newSupplier->id));
    }

    /**
     * Test inventory supplier detach all
     *
     * @return void
     */
    public function test_inventory_supplier_detach_all()
    {
        $item1 = $this->newInventory();

        $newSupplier = $this->newSupplier();

        $item1->addSupplier($newSupplier);

        $item2 = $this->newInventory();

        $newSupplier = $this->newSupplier();

        $item2->addSupplier($newSupplier);

        $item = Inventory::find($item1->id);

        $item->removeAllSuppliers();

        $this->assertEquals(0, $item->suppliers()->count());
    }

    public function test_inventory_supplier_add_many()
    {
        $item = $this->newInventory();

        $supp1 = $this->newSupplier();

        $supp2 = $this->newSupplier();

        $supp3 = $this->newSupplier();

        $item->addSuppliers([$supp1, $supp2, $supp3]);

        $this->assertEquals(3, $item->suppliers()->count());
    }

    public function test_inventory_supplier_remove_many()
    {
        $item = $this->newInventory();

        $supp1 = $this->newSupplier();

        $supp2 = $this->newSupplier();

        $supp3 = $this->newSupplier();

        $item->addSuppliers([$supp1, $supp2, $supp3]);

        $item->removeSuppliers([$supp1, $supp2, $supp3]);

        $this->assertEquals(0, $item->suppliers()->count());
    }

    public function test_inventory_supplier_remove_subset()
    {
        $item = $this->newInventory();

        $newSupplier1 = $this->newSupplier();

        $newSupplier2 = $this->newSupplier();

        $item->addSupplier($newSupplier1);

        $item->addSupplier($newSupplier2);

        $item->removeSuppliers([$newSupplier1, $newSupplier2]);

        $this->assertEquals(0, $item->suppliers()->count());
    }

    /**
     * Test supplier attach item
     *
     * @return void
     */
    public function test_supplier_attach_item()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $item->addSupplier($supplier);

        $this->assertEquals($supplier->name, $item->suppliers()->first()->name);
    }

    /**
     * Test supplier detach item
     *
     * @return void
     */
    public function test_supplier_detach_item()
    {
        $item1 = $this->newInventory();

        $newSupplier = $this->newSupplier();

        $item1->addSupplier($newSupplier);

        $item = Inventory::find($item1->id);

        $item->removeSupplier($newSupplier->id);

        $this->assertEquals(0, $item->suppliers()->count());
    }

    /**
     * Test supplier invalid supplier exception
     *
     * @return void
     */
    public function test_supplier_invalid_supplier_exception()
    {
        $item1 = $this->newInventory();

        $newSupplier = $this->newSupplier();

        $item1->addSupplier($newSupplier);

        $item = Inventory::find($item1->id);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidSupplierException');

        $item->addSupplier('testing');
        $item->removeSupplier('testing');
    }

    public function test_inventory_add_supplier_sku()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $item->addSupplier($supplier);

        $item->addSupplierSKU($supplier, 'test123');

        $this->assertEquals('test123', $item->getSupplierSKU($supplier->id));
    }

    public function test_inventory_get_supplier_sku_without_a_sku()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $item->addSupplier($supplier);

        $this->assertNull($item->getSupplierSKU($supplier));
    }

    public function test_inventory_get_supplier_sku_for_a_supplier_the_item_does_not_have()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $this->expectException(InvalidSupplierException::class);

        $item->getSupplierSKU($supplier);
    }

    public function test_inventory_update_supplier_sku()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $item->addSupplier($supplier);

        $item->addSupplierSKU($supplier, 'test234');

        $item->updateSupplierSKU($supplier->code, 'test345');

        $this->assertEquals('test345', $item->getSupplierSKU($supplier->code));
    }

    public function test_supplier_should_be_attached_to_sk_us()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $item->addSupplier($supplier);

        $item->addSupplierSku($supplier, 'test123');

        $sku = $supplier->skus()->first();

        $this->assertEquals('test123', $sku->supplier_sku);
    }

    public function test_add_supplier_with_missing_id_throws()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidSupplierException::class);

        $item->addSupplier(999999);
    }

    public function test_add_supplier_by_id_attaches_the_supplier()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        $this->assertTrue($item->addSupplier($supplier->id));

        $this->assertEquals([$supplier->id], $item->suppliers()->pluck('suppliers.id')->all());
    }

    public function test_add_suppliers_by_id_attaches_them()
    {
        $item = $this->newInventory();

        $a = $this->newSupplier();

        $b = $this->newSupplier();

        $item->addSuppliers([$a->id, $b->id]);

        $this->assertEqualsCanonicalizing([$a->id, $b->id], $item->suppliers()->pluck('suppliers.id')->all());
    }

    public function test_add_suppliers_with_a_missing_id_attaches_none()
    {
        $item = $this->newInventory();

        $supplier = $this->newSupplier();

        try {
            $item->addSuppliers([$supplier->id, 999999]);

            $this->fail('addSuppliers() did not throw for a missing supplier id.');
        } catch (InvalidSupplierException) {
            $this->assertSame(0, $item->suppliers()->count());
        }
    }
}
