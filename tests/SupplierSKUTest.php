<?php

namespace Stevebauman\Inventory\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use Stevebauman\Inventory\Models\SupplierSKU;

#[CoversClass(SupplierSKU::class)]
class SupplierSKUTest extends FunctionalTestCase
{
    public function test_sku_belongs_to_its_supplier_and_item()
    {
        // Extra rows keep the SKU, item and supplier ids different, so a key mix-up can't pass by coincidence.
        $this->newInventory();
        $item = $this->newInventory();

        $this->newSupplier();
        $this->newSupplier();
        $supplier = $this->newSupplier();

        $item->addSupplier($supplier);
        $item->addSupplierSKU($supplier, 'test123');

        $sku = SupplierSKU::query()->sole();

        $this->assertCount(3, array_unique([$sku->id, $item->id, $supplier->id]));
        $this->assertTrue($supplier->is($sku->supplier));
        $this->assertTrue($item->is($sku->item));
    }
}
