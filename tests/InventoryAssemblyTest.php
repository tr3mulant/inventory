<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Exceptions\InvalidQuantityException;
use Stevebauman\Inventory\Traits\AssemblyTrait;

/**
 * Inventory Assembly Test
 */
#[CoversTrait(AssemblyTrait::class)]
class InventoryAssemblyTest extends FunctionalTestCase
{
    public function test_make_assembly()
    {
        $item = $this->newInventory();

        // DB::shouldReceive('beginTransaction')->once()->andReturn(true);
        // DB::shouldReceive('commit')->once()->andReturn(true);

        // Event::shouldReceive('dispatch')->once()->andReturn(true);

        $item->makeAssembly();

        $this->assertTrue($item->is_assembly);
    }

    public function test_add_assembly_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        // Cache::shouldReceive('forget')->once()->andReturn(true);

        // Event::shouldReceive('dispatch')->once()->andReturn(true);

        $item->addAssemblyItem($childItem, 10);

        $items = $item->assemblies;

        $this->assertEquals('Child Item', $items->first()->name);
        $this->assertEquals(10, $items->first()->pivot->quantity);
    }

    public function test_add_assembly_items()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $childItem2 = $this->newInventory([
            'name' => 'Child Item 2',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        // Cache::shouldReceive('forget')->twice()->andReturn(true);

        $item->addAssemblyItems([$childItem, $childItem2], 10);

        $items = $item->assemblies;

        $this->assertEquals('Child Item', $items->get(0)->name);
        $this->assertEquals(10, $items->get(0)->pivot->quantity);

        $this->assertEquals('Child Item 2', $items->get(1)->name);
        $this->assertEquals(10, $items->get(1)->pivot->quantity);
    }

    public function test_add_same_assembly_items()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        // Cache::shouldReceive('forget')->twice()->andReturn(true);

        $item->addAssemblyItems([$childItem, $childItem]);

        // Cache::shouldReceive('has')->once()->andReturn(false);
        // Cache::shouldReceive('forever')->once()->andReturn(true);

        $this->assertEquals(2, $item->getAssemblyItems()->count());
    }

    // public function testAddAssemblyItemExtraAttributes()
    // {
    //     $item = $this->newInventory();

    //     $childItem = $this->newInventory([
    //         'name' => 'Child Item',
    //         'metric_id' => $item->metric_id,
    //         'category_id' => $item->category_id,
    //     ]);

    //     Cache::shouldReceive('forget')->once()->andReturn(true);

    //     Event::shouldReceive('dispatch')->once()->andReturn(true);

    //     $item->addAssemblyItem($childItem, 10, ['extra' => 'testing']);

    //     /*
    //      * Tests that the extra array is merged
    //      * and updated successfully with the quantity
    //      */
    //     $this->assertEquals(10, $item->assemblies()->first()->pivot->quantity);
    // }

    public function test_add_invalid_quantity_with_assembly_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        Lang::shouldReceive('get')->once()->andReturn('Invalid Quantity');

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $item->addAssemblyItem($childItem, 'invalid quantity');
    }

    public function test_update_assembly_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        // Cache::shouldReceive('forget')->times(3)->andReturn(true);

        $item->addAssemblyItem($childItem);

        $item->updateAssemblyItem($childItem, 5);

        $this->assertEquals(5, $item->assemblies()->first()->pivot->quantity);

        $item->updateAssemblyItem($childItem->id, 10);

        $this->assertEquals(10, $item->assemblies()->first()->pivot->quantity);
    }

    public function test_update_assembly_items()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $childItem2 = $this->newInventory([
            'name' => 'Child Item 2',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        // Cache::shouldReceive('forget')->times(4)->andReturn(true);

        $item->addAssemblyItem($childItem);
        $item->addAssemblyItem($childItem2);

        $item->updateAssemblyItems([$childItem, $childItem2], 10);

        $items = $item->assemblies()->get();

        $this->assertEquals(10, $items->get(0)->pivot->quantity);
        $this->assertEquals(10, $items->get(1)->pivot->quantity);
    }

    public function test_update_assembly_item_to_the_values_it_already_holds()
    {
        // MySQL reports changed rows, not matched rows: within one second, an update that
        // changes nothing (not even updated_at) affects 0 rows.
        $this->freezeSecond();

        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addAssemblyItem($childItem, 5);
        $item->getAssemblyItems();

        Event::fake(['inventory.assembly.part-updated']);

        $this->assertSame($item, $item->updateAssemblyItem($childItem, 5));
        $this->assertFalse($item->hasCachedAssemblyItems());
        $this->assertEquals(1, $item->updateAssemblyItems([$childItem], 5));
        Event::assertDispatched('inventory.assembly.part-updated', 2);
    }

    public function test_update_assembly_item_that_is_not_in_the_assembly()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        Event::fake(['inventory.assembly.part-updated']);

        $this->assertFalse($item->updateAssemblyItem($childItem, 5));
        Event::assertNotDispatched('inventory.assembly.part-updated');
    }

    public function test_update_invalid_quantity_with_assembly_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        // Lang::shouldReceive('get')->once();

        $item->addAssemblyItem($childItem, 'invalid quantity');
    }

    public function test_update_assembly_item_when_item_is_not_an_assembly()
    {
        $item = $this->newInventory();

        $this->assertFalse($item->updateAssemblyItem(1, 5));
    }

    public function test_update_assembly_items_when_item_is_not_an_assembly()
    {
        $item = $this->newInventory();

        $this->assertEquals(0, $item->updateAssemblyItems([1, 2], 5));
    }

    public function test_get_assemblies()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $tableTop = $this->newInventory([
            'name' => 'Table Top',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $tableLegs = $this->newInventory([
            'name' => 'Table Legs',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        // Cache::shouldReceive('forget')->twice()->andReturn(true);

        $table->addAssemblyItem($tableTop, 1);
        $table->addAssemblyItem($tableLegs, 4);

        $items = $table->assemblies;

        $this->assertEquals(2, $items->count());

        $this->assertEquals('Table Top', $items->get(0)->name);
        $this->assertEquals(1, $items->get(0)->pivot->quantity);

        $this->assertEquals('Table Legs', $items->get(1)->name);
        $this->assertEquals(4, $items->get(1)->pivot->quantity);

        $this->assertNull($items->get(2));
    }

    public function test_get_assemblies_recursive()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $tableTop = $this->newInventory([
            'name' => 'Table Top',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $tableLegs = $this->newInventory([
            'name' => 'Table Legs',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $screws = $this->newInventory([
            'name' => 'Screws',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        // Cache::shouldReceive('forget')->times(4)->andReturn(true);

        $table->addAssemblyItem($tableTop, 1);
        $table->addAssemblyItem($tableLegs, 4);

        $tableTop->addAssemblyItem($screws, 1);
        $tableLegs->addAssemblyItem($screws, 2);

        // Cache::shouldReceive('has')->once()->andReturn(false);
        // Cache::shouldReceive('forever')->once()->andReturn(true);

        $items = $table->getAssemblyItems();

        $this->assertEquals(2, $items->count());

        $this->assertEquals('Table Top', $items->get(0)->name);
        $this->assertEquals(1, $items->get(0)->pivot->quantity);

        $this->assertEquals('Table Legs', $items->get(1)->name);
        $this->assertEquals(4, $items->get(1)->pivot->quantity);

        // One screw item exists on each model
        $this->assertEquals(1, $items->get(0)->assemblies->count());
        $this->assertEquals(1, $items->get(1)->assemblies->count());

        // One screw for table top
        $this->assertEquals('Screws', $items->get(0)->assemblies->get(0)->name);
        $this->assertEquals(1, $items->get(0)->assemblies->get(0)->pivot->quantity);

        // Two screws for table legs
        $this->assertEquals('Screws', $items->get(1)->assemblies->get(0)->name);
        $this->assertEquals(2, $items->get(1)->assemblies->get(0)->pivot->quantity);
    }

    // public function testGetAssemblyItemsCached()
    // {
    //     $item = $this->newInventory();

    //     $subItem = $this->newInventory();

    //     $item->addAssemblyItem($subItem);

    //     // Cache::shouldReceive('has')->once()->andReturn(true);
    //     // Cache::shouldReceive('get')->once()->andReturn('cached items');

    //     $cachedItems = $item->getAssemblyItems();

    //     $this->assertEquals('cached items', $item->getAssemblyItems());
    // }

    public function test_remove_assembly_item()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $tableTop = $this->newInventory([
            'name' => 'Table Top',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        // Cache::shouldReceive('forget')->twice()->andReturn(true);

        $table->addAssemblyItem($tableTop, 1);

        $this->assertTrue($table->removeAssemblyItem($tableTop));

        $this->assertNull($table->assemblies->first());
    }

    public function test_remove_assembly_item_when_item_is_not_an_assembly()
    {
        $item = $this->newInventory();

        $this->assertFalse($item->removeAssemblyItem(1));
    }

    public function test_remove_assembly_items_when_item_is_not_an_assembly()
    {
        $item = $this->newInventory();

        $this->assertEquals(0, $item->removeAssemblyItems([1, 2]));
    }

    public function test_get_assembly_items_list()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $tableTop = $this->newInventory([
            'name' => 'Table Top',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $tableLegs = $this->newInventory([
            'name' => 'Table Legs',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $screws = $this->newInventory([
            'name' => 'Screws',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $metal = $this->newInventory([
            'name' => 'Metal',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $ore = $this->newInventory([
            'name' => 'Ore',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $flux = $this->newInventory([
            'name' => 'Flux',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        // Cache::shouldReceive('forget')->times(7)->andReturn(true);
        // Event::shouldReceive('dispatch')->times(7)->andReturn(true);

        $table->addAssemblyItem($tableTop, 1);
        $table->addAssemblyItem($tableLegs, 4);

        $tableTop->addAssemblyItem($screws, 1);
        $tableLegs->addAssemblyItem($screws, 2);

        $screws->addAssemblyItem($metal, 5);

        $metal->addAssemblyItem($ore, 10);
        $metal->addAssemblyItem($flux, 5);

        // Cache::shouldReceive('has')->once()->andReturn(false);
        // Cache::shouldReceive('forever')->once()->andReturn(true);

        $list = $table->getAssemblyItemsList();

        $this->assertEquals('Table Top', $list[0]['name']);
        $this->assertEquals('Table Legs', $list[1]['name']);

        // Validate Table Top / Table Leg Depth
        $this->assertEquals(1, $list[0]['depth']);
        $this->assertEquals(1, $list[1]['depth']);

        $this->assertEquals('Screws', $list[0]['parts'][0]['name']);
        $this->assertEquals('Screws', $list[1]['parts'][0]['name']);

        // Validate Screw Depth
        $this->assertEquals(2, $list[0]['parts'][0]['depth']);
        $this->assertEquals(2, $list[1]['parts'][0]['depth']);

        $this->assertEquals('Metal', $list[0]['parts'][0]['parts'][0]['name']);
        $this->assertEquals('Metal', $list[1]['parts'][0]['parts'][0]['name']);

        // Validate Metal Depth
        $this->assertEquals(3, $list[0]['parts'][0]['parts'][0]['depth']);
        $this->assertEquals(3, $list[1]['parts'][0]['parts'][0]['depth']);

        $this->assertEquals('Ore', $list[0]['parts'][0]['parts'][0]['parts'][0]['name']);
        $this->assertEquals('Ore', $list[1]['parts'][0]['parts'][0]['parts'][0]['name']);

        // Validate Ore Depth
        $this->assertEquals(4, $list[0]['parts'][0]['parts'][0]['parts'][0]['depth']);
        $this->assertEquals(4, $list[1]['parts'][0]['parts'][0]['parts'][0]['depth']);
    }

    public function test_invalid_part_exception()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidPartException');

        $table->addAssemblyItem($table);
    }

    public function test_nested_invalid_part_exception()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $tableTop = $this->newInventory([
            'name' => 'Table Top',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $tableLegs = $this->newInventory([
            'name' => 'Table Legs',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $screws = $this->newInventory([
            'name' => 'Screws',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        $metal = $this->newInventory([
            'name' => 'Metal',
            'sku' => $this->generateSku(),
            'metric_id' => $table->metric_id,
            'category_id' => $table->category_id,
        ]);

        // Cache::shouldReceive('forget')->times(5)->andReturn(true);

        // Event::shouldReceive('dispatch')->times(5)->andReturn(true);

        $table->addAssemblyItem($tableTop, 1);
        $table->addAssemblyItem($tableLegs, 4);

        $tableTop->addAssemblyItem($screws, 1);
        $tableLegs->addAssemblyItem($screws, 2);

        $screws->addAssemblyItem($metal, 5);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidPartException');

        /*
         * Since metal is already apart of screws,
         * adding table as an assembly item of metal
         * would cause an infinite recursive query
         */
        $metal->addAssemblyItem($table);
    }

    public function test_has_cached_assembly_items()
    {
        $item = $this->newInventory();

        // Cache::shouldReceive('has')->once()->andReturn(false);

        $this->assertFalse($item->hasCachedAssemblyItems());
    }

    public function test_get_cached_assembly_items()
    {
        $item = $this->newInventory();

        // Cache::shouldReceive('has')->once()->andReturn(true);
        // Cache::shouldReceive('get')->once()->andReturn('cached items');

        $this->assertEquals(false, $item->getCachedAssemblyItems());
    }

    public function test_forget_cached_assembly_items()
    {
        $item = $this->newInventory();

        $subItem = $this->newInventory();

        $item->addAssemblyItem($subItem);

        $item->getAssemblyItems();

        // Cache::shouldReceive('forget')->once()->andReturn(true);

        $this->assertTrue($item->forgetCachedAssemblyItems());
    }

    public function test_cached_assembly_items_ignores_a_cache_entry_that_is_not_a_collection()
    {
        $item = $this->newInventory();

        Cache::forever('inventory::assembly.'.$item->id, 'not a collection');

        $this->assertFalse($item->getCachedAssemblyItems());
    }

    public function test_add_assembly_item_accepts_a_part_with_a_different_non_numeric_key()
    {
        $this->createUuidInventoryTables();

        $item = $this->newUuidInventory('item-uuid', ['is_assembly' => true]);
        $part = $this->newUuidInventory('part-uuid', ['is_assembly' => true]);

        $this->assertSame($item, $item->addAssemblyItem($part));
        $this->assertSame('part-uuid', $item->getAssemblyItems()->sole()->getKey());
    }

    public function test_add_assembly_item_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        Event::fake(['inventory.assembly.part-added']);

        foreach ([null, 5, 2] as $value) {
            $this->assertQuantityInExtraThrows(fn () => $item->addAssemblyItem($child, 2, ['quantity' => $value]));
        }

        $this->assertSame(0, $item->assemblies()->newPivotStatement()->count());
        $this->assertFalse((bool) $item->fresh()->is_assembly);
        Event::assertNotDispatched('inventory.assembly.part-added');
    }

    public function test_add_assembly_item_already_in_assembly_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addAssemblyItem($child, 3);

        $this->assertQuantityInExtraThrows(fn () => $item->addAssemblyItem($child, 2, ['quantity' => null]));

        $this->assertEquals([3], $item->assemblies()->newPivotStatement()->pluck('quantity')->all());
    }

    public function test_add_assembly_items_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $this->assertQuantityInExtraThrows(fn () => $item->addAssemblyItems([$child], 2, ['quantity' => 5]));

        $this->assertSame(0, $item->assemblies()->newPivotStatement()->count());
    }

    public function test_update_assembly_item_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addAssemblyItem($child, 3);

        Event::fake(['inventory.assembly.part-updated']);

        foreach ([null, -7, 'abc', 4] as $value) {
            $this->assertQuantityInExtraThrows(fn () => $item->updateAssemblyItem($child, 4, ['quantity' => $value]));
        }

        $this->assertEquals([3], $item->assemblies()->newPivotStatement()->pluck('quantity')->all());
        Event::assertNotDispatched('inventory.assembly.part-updated');
    }

    public function test_update_assembly_items_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addAssemblyItem($child, 3);

        $this->assertQuantityInExtraThrows(fn () => $item->updateAssemblyItems([$child], 4, ['quantity' => 5]));

        $this->assertEquals([3], $item->assemblies()->newPivotStatement()->pluck('quantity')->all());
    }

    public function test_assembly_item_extra_still_fills_other_pivot_columns()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addAssemblyItem($child, 3, ['created_at' => '2001-01-01 00:00:00']);
        $this->assertSame(['2001-01-01 00:00:00'], $item->assemblies()->newPivotStatement()->pluck('created_at')->all());

        $item->updateAssemblyItem($child, 4, ['created_at' => '2002-02-02 00:00:00']);
        $this->assertSame(['2002-02-02 00:00:00'], $item->assemblies()->newPivotStatement()->pluck('created_at')->all());
        $this->assertEquals([4], $item->assemblies()->newPivotStatement()->pluck('quantity')->all());
    }

    private function newChildOf($item)
    {
        return $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);
    }

    private function assertQuantityInExtraThrows(callable $call): void
    {
        try {
            $call();
        } catch (InvalidQuantityException $e) {
            $this->assertStringContainsString('$extra', $e->getMessage());

            return;
        }

        $this->fail('Expected InvalidQuantityException for a quantity key in $extra.');
    }
}
