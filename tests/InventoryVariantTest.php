<?php

namespace Stevebauman\Inventory\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Exceptions\InvalidVariantException;
use Stevebauman\Inventory\Models\Inventory;
use Stevebauman\Inventory\Traits\InventoryTrait;
use Stevebauman\Inventory\Traits\InventoryVariantTrait;

/**
 * Inventory Variant Test
 */
#[CoversTrait(InventoryVariantTrait::class)]
#[CoversMethod(InventoryVariantTrait::class, 'newVariant')]
#[CoversMethod(InventoryVariantTrait::class, 'createVariant')]
#[CoversMethod(InventoryVariantTrait::class, 'isVariant')]
#[CoversMethod(InventoryVariantTrait::class, 'makeVariantOf')]
#[CoversMethod(InventoryVariantTrait::class, 'getVariants')]
#[CoversMethod(InventoryVariantTrait::class, 'getParent')]
#[CoversMethod(InventoryVariantTrait::class, 'getTotalVariantStock')]
#[CoversTrait(InventoryTrait::class)]
#[CoversClass(InvalidVariantException::class)]
class InventoryVariantTest extends FunctionalTestCase
{
    /**
     * Test new variant
     *
     * @return void
     */
    public function test_new_variant()
    {
        $item = $this->newInventory();

        $milk = Inventory::find($item->id);

        $sku = $this->generateSku().'CHOCOLATE-MILK';

        $chocolateMilk = $milk->newVariant($sku);

        $name = 'Chocolate Milk';

        $chocolateMilk->name = $name;

        $chocolateMilk->save();

        $this->assertEquals($chocolateMilk->sku, $sku);
        $this->assertEquals($chocolateMilk->name, $name);
        $this->assertEquals($chocolateMilk->parent_id, $milk->id);
        $this->assertEquals($chocolateMilk->category_id, $milk->category_id);
        $this->assertEquals($chocolateMilk->metric_id, $milk->metric_id);
    }

    /**
     * Test create variant
     *
     * @return void
     */
    public function test_create_variant()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';
        $name = 'Cherry Coke';
        $description = 'Delicious Cherry Coke';

        $cherryCoke = $coke->createVariant($sku, $name, $description);

        $this->assertTrue($cherryCoke->isVariant());
        $this->assertEquals($coke->id, $cherryCoke->parent_id);
        $this->assertEquals($cherryCoke->sku, $sku);
        $this->assertEquals($name, $cherryCoke->name);
        $this->assertEquals($description, $cherryCoke->description);
        $this->assertEquals($category->id, $cherryCoke->category_id);
        $this->assertEquals($metric->id, $cherryCoke->metric_id);
    }

    /**
     * Test make variant
     *
     * @return void
     */
    public function test_make_variant()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $cherryCoke = Inventory::create([
            'name' => 'Cherry Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Cherry Coke',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $cherryCoke->makeVariantOf($coke);

        $this->assertEquals($cherryCoke->parent_id, $coke->id);
    }

    /**
     * Test is variant
     *
     * @return void
     */
    public function test_is_variant()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $isCokeVariant = $coke->isVariant();
        $isCherryVariant = $cherryCoke->isVariant();

        $this->assertFalse($isCokeVariant);
        $this->assertTrue($isCherryVariant);
    }

    /**
     * Test get variants
     *
     * @return void
     */
    public function test_get_variants()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $variants = $coke->getVariants();

        $this->assertInstanceOf('Illuminate\Support\Collection', $variants);
        $this->assertEquals(1, $variants->count());
    }

    /**
     * Test get parent
     *
     * @return void
     */
    public function test_get_parent()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $cherryCoke = Inventory::create([
            'name' => 'Cherry Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Cherry Coke',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $cherryCoke->makeVariantOf($coke);

        $parent = $cherryCoke->getParent();

        $this->assertEquals('Coke', $parent->name);
        $this->assertEquals(null, $parent->parent_id);
    }

    /**
     * Test get total variant stock
     *
     * @return void
     */
    public function test_get_total_variant_stock()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku1 = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku1, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $sku2 = $this->generateSku().'VANILLA-CHERRY-COKE';

        $vanillaCherryCoke = $coke->createVariant($sku2, 'Vanilla Cherry Coke');

        $vanillaCherryCoke->makeVariantOf($coke);

        $location = $this->newLocation();

        $vanillaCherryCoke->createStockOnLocation(40, $location);

        $this->assertEquals(40, $coke->getTotalVariantStock());
        $this->assertEquals(0, $coke->getTotalStock());
    }

    /**
     * Test parents cannot be variants
     *
     * @return void
     */
    public function test_parents_cannot_be_variants()
    {
        $category = $this->newCategory();
        $metric = $this->newMetric();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku1 = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku1, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidVariantException');

        $sku2 = $this->generateSku().'VANILLA-CHERRY-COKE';

        $vanillaCherryCoke = $cherryCoke->createVariant($sku2, 'Vanilla Cherry Coke');

        $vanillaCherryCoke->makeVariantOf($cherryCoke);
    }

    /**
     * Test parents cannot have location
     *
     * @return void
     */
    public function test_parents_cannot_have_location()
    {
        $location = $this->newLocation();

        $metric = $this->newMetric();

        $category = $this->newCategory();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Delicious Pop',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $this->expectException('Stevebauman\Inventory\Exceptions\IsParentException');

        $coke->createStockOnLocation(10, $location);
    }

    /**
     * Test cannot add supplier to parent
     *
     * @return void
     */
    public function test_cannot_add_supplier_to_parent()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $supplier = $this->newSupplier();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Actually coke is kinda gross',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $this->expectException('Stevebauman\Inventory\Exceptions\IsParentException');

        $coke->addSupplier($supplier);
    }

    /**
     * Test cannot add suppliers to parent
     *
     * @return void
     */
    public function test_cannot_add_suppliers_to_parent()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $supplier1 = $this->newSupplier();

        $supplier2 = $this->newSupplier();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Actually coke is kinda gross',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $this->expectException('Stevebauman\Inventory\Exceptions\IsParentException');

        $coke->addSuppliers([$supplier1, $supplier2]);
    }

    /**
     * Test parents cannot create stock on location
     *
     * @return void
     */
    public function test_parents_cannot_create_stock_on_location()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'No really, I\'m getting sick of it',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $location = $this->newLocation();

        $this->expectException('Stevebauman\Inventory\Exceptions\IsParentException');

        $coke->createStockOnLocation(10, $location);
    }

    /**
     * Test parents cannot have new stock on location
     *
     * @return void
     */
    public function test_parents_cannot_have_new_stock_on_location()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'No really, I\'m getting sick of it',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $location = $this->newLocation();

        $this->expectException('Stevebauman\Inventory\Exceptions\IsParentException');

        $coke->newStockOnLocation($location);
    }

    /**
     * Test inventory becomes parent when variant added
     *
     * @return void
     */
    public function test_inventory_becomes_parent_when_variant_added()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $coke = Inventory::create([
            'name' => 'Coke',
            'sku' => $this->generateSku(),
            'description' => 'Honestly why drink brown fizzy garbage water',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $sku = $this->generateSku().'CHERRY-COKE';

        $cherryCoke = $coke->createVariant($sku, 'Cherry Coke');

        $cherryCoke->makeVariantOf($coke);

        $this->assertTrue($coke->is_parent);
    }
}
