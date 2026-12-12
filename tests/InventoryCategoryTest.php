<?php

namespace Stevebauman\Inventory\Tests;

use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Models\Category;
use Stevebauman\Inventory\Models\Inventory;
use Stevebauman\Inventory\Models\Metric;
use Stevebauman\Inventory\Traits\CategoryTrait;

/**
 * Inventory Category Test
 */
#[CoversTrait(CategoryTrait::class)]
class InventoryCategoryTest extends FunctionalTestCase
{
    public function test_scoped_inventories()
    {
        $metric = new Metric;
        $metric->name = 'Test Metric';
        $metric->symbol = 'Test Symbol';
        $metric->save();

        $productsCategory = Category::create([
            'name' => 'Products',
            'belongs_to' => 'Products',
        ]);

        $miscCategory = Category::create([
            'name' => 'Misc',
            'belongs_to' => 'Misc',
        ]);

        $noItemCategory = Category::create([
            'name' => 'No Items',
        ]);

        $productItem = Inventory::create([
            'name' => 'Item 1',
            'sku' => $this->generateSku(),
            'category_id' => $productsCategory->id,
            'metric_id' => $metric->id,
        ]);

        $miscItem = Inventory::create([
            'name' => 'Item 2',
            'sku' => $this->generateSku(),
            'category_id' => $miscCategory->id,
            'metric_id' => $metric->id,
        ]);

        $miscItem2 = Inventory::create([
            'name' => 'Item 3',
            'sku' => $this->generateSku(),
            'category_id' => $miscCategory->id,
            'metric_id' => $metric->id,
        ]);

        $this->assertEquals('Products', $productsCategory->fresh()->belongs_to);
        $this->assertEquals('Misc', $miscCategory->fresh()->belongs_to);

        $this->assertEquals(0, $noItemCategory->inventories()->count());
        $this->assertEquals(1, $productsCategory->inventories()->count());
        $this->assertEquals(2, $miscCategory->inventories()->count());
    }
}
