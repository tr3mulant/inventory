<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Exceptions\InvalidQuantityException;
use Stevebauman\Inventory\Traits\BundleTrait;

/**
 * Inventory Bundle Test
 */
#[CoversTrait(BundleTrait::class)]
class InventoryBundleTest extends FunctionalTestCase
{
    public function test_make_bundle()
    {
        $item = $this->newInventory();

        $item->makeBundle();

        $this->assertTrue($item->is_bundle);
    }

    public function test_add_bundle_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem, 10);

        $items = $item->bundles;

        $this->assertEquals('Child Item', $items->first()->name);
        $this->assertEquals(10, $items->first()->pivot->quantity);
    }

    public function test_add_bundle_items()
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

        $item->addBundleItems([$childItem, $childItem2], 10);

        $items = $item->bundles;

        $this->assertEquals('Child Item', $items->get(0)->name);
        $this->assertEquals(10, $items->get(0)->pivot->quantity);

        $this->assertEquals('Child Item 2', $items->get(1)->name);
        $this->assertEquals(10, $items->get(1)->pivot->quantity);
    }

    public function test_add_same_bundle_items_simultaneously()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $count = $item->addBundleItems([$childItem, $childItem, $childItem, $childItem]);

        $this->assertSame(4, $count);
        $this->assertEquals(1, $item->getBundleItems()->count());
        $this->assertEquals(4, $item->getBundleItems()->first()->pivot->quantity);
    }

    public function test_add_same_bundle_items_incrementally()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $this->assertSame($item, $item->addBundleItem($childItem));
        $this->assertSame($item, $item->addBundleItem($childItem));
        $item->addBundleItem($childItem);
        $item->addBundleItem($childItem);

        $this->assertEquals(1, $item->getBundleItems()->count());
        $this->assertEquals(4, $item->getBundleItems()->first()->pivot->quantity);
    }

    public function test_adding_an_existing_bundle_item_fires_updated_not_added()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem);

        Event::fake(['inventory.bundle.component-added', 'inventory.bundle.component-updated']);

        $item->addBundleItem($childItem);

        Event::assertDispatched('inventory.bundle.component-updated', 1);
        Event::assertNotDispatched('inventory.bundle.component-added');
    }

    public function test_add_bundle_item_already_in_bundle_at_zero_quantity()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem, 0);

        $this->assertSame($item, $item->addBundleItem($childItem, 2));
        $this->assertEquals(1, $item->getBundleItems()->count());
        $this->assertEquals(2, $item->getBundleItems()->first()->pivot->quantity);
    }

    public function test_add_bundle_item_after_updating_it_to_zero_quantity()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem);
        $item->updateBundleItem($childItem, 0);

        $this->assertSame($item, $item->addBundleItem($childItem, 2));
        $this->assertEquals(1, $item->getBundleItems()->count());
        $this->assertEquals(2, $item->getBundleItems()->first()->pivot->quantity);
    }

    public function test_add_bundle_item_already_in_bundle_at_null_quantity()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem, 1);
        $item->bundles()->newPivotStatement()->update(['quantity' => null]);

        $this->assertSame($item, $item->addBundleItem($childItem, 2));
        $this->assertEquals(1, $item->getBundleItems()->count());
        $this->assertEquals(2, $item->getBundleItems()->first()->pivot->quantity);
    }

    public function test_add_same_bundle_items_with_mixed_methods()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem, 4);
        $item->addBundleItems([$childItem, $childItem], 2);
        $item->addBundleItem($childItem);

        $this->assertEquals(1, $item->getBundleItems()->count());
        $this->assertEquals(9, $item->getBundleItems()->first()->pivot->quantity);
    }

    // public function testAddBundleItemExtraAttributes()
    // {
    //     $item = $this->newInventory();

    //     $childItem = $this->newInventory([
    //         'name' => 'Child Item',
    //         'metric_id' => $item->metric_id,
    //         'category_id' => $item->category_id,
    //     ]);

    //     Cache::shouldReceive('forget')->once()->andReturn(true);

    //     $item->addBundleItem($childItem, 10, ['extra' => 'testing']);

    //     /*
    //      * Tests that the extra array is merged
    //      * and updated successfully with the quantity
    //      */
    //     $this->assertEquals(10, $item->bundles()->first()->pivot->quantity);
    // }

    public function test_add_invalid_quantity_with_bundle_item()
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

        $item->addBundleItem($childItem, 'invalid quantity');
    }

    public function test_update_bundle_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem);

        $item->updateBundleItem($childItem, 5);

        $this->assertEquals(5, $item->bundles()->first()->pivot->quantity);

        $item->updateBundleItem($childItem->id, 10);

        $this->assertEquals(10, $item->bundles()->first()->pivot->quantity);
    }

    public function test_update_bundle_items()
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

        $item->addBundleItem($childItem);
        $item->addBundleItem($childItem2);

        $item->updateBundleItems([$childItem, $childItem2], 10);

        $items = $item->bundles()->get();

        $this->assertEquals(10, $items->get(0)->pivot->quantity);
        $this->assertEquals(10, $items->get(1)->pivot->quantity);
    }

    public function test_add_bundle_item_already_in_bundle_at_zero_quantity_with_zero_quantity()
    {
        $this->freezeSecond();

        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $item->addBundleItem($childItem, 0);
        $item->getBundleItems();

        Event::fake(['inventory.bundle.component-updated']);

        $this->assertSame($item, $item->addBundleItem($childItem, 0));
        $this->assertFalse($item->hasCachedBundleItems());
        $this->assertEquals(1, $item->addBundleItems([$childItem], 0));
        Event::assertDispatched('inventory.bundle.component-updated', 2);
    }

    public function test_update_bundle_item_to_the_values_it_already_holds()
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

        $item->addBundleItem($childItem, 5);
        $item->getBundleItems();

        Event::fake(['inventory.bundle.component-updated']);

        $this->assertSame($item, $item->updateBundleItem($childItem, 5));
        $this->assertFalse($item->hasCachedBundleItems());
        $this->assertEquals(1, $item->updateBundleItems([$childItem], 5));
        Event::assertDispatched('inventory.bundle.component-updated', 2);
    }

    public function test_update_bundle_item_that_is_not_in_the_bundle()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        Event::fake(['inventory.bundle.component-updated']);

        $this->assertFalse($item->updateBundleItem($childItem, 5));
        Event::assertNotDispatched('inventory.bundle.component-updated');
    }

    public function test_update_invalid_quantity_with_bundle_item()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory([
            'name' => 'Child Item',
            'sku' => $this->generateSku(),
            'metric_id' => $item->metric_id,
            'category_id' => $item->category_id,
        ]);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $item->addBundleItem($childItem, 'invalid quantity');
    }

    public function test_update_bundle_item_when_item_is_not_an_bundle()
    {
        $item = $this->newInventory();

        $this->assertFalse($item->updateBundleItem(1, 5));
    }

    public function test_update_bundle_items_when_item_is_not_an_bundle()
    {
        $item = $this->newInventory();

        $this->assertEquals(0, $item->updateBundleItems([1, 2], 5));
    }

    public function test_get_bundles()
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

        $table->addBundleItem($tableTop, 1);
        $table->addBundleItem($tableLegs, 4);

        $items = $table->bundles;

        $this->assertEquals(2, $items->count());

        $this->assertEquals('Table Top', $items->get(0)->name);
        $this->assertEquals(1, $items->get(0)->pivot->quantity);

        $this->assertEquals('Table Legs', $items->get(1)->name);
        $this->assertEquals(4, $items->get(1)->pivot->quantity);

        $this->assertNull($items->get(2));
    }

    public function test_get_bundles_recursive()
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

        $table->addBundleItem($tableTop, 1);
        $table->addBundleItem($tableLegs, 4);

        $tableTop->addBundleItem($screws, 1);
        $tableLegs->addBundleItem($screws, 2);

        $items = $table->getBundleItems();

        $this->assertEquals(2, $items->count());

        $this->assertEquals('Table Top', $items->get(0)->name);
        $this->assertEquals(1, $items->get(0)->pivot->quantity);

        $this->assertEquals('Table Legs', $items->get(1)->name);
        $this->assertEquals(4, $items->get(1)->pivot->quantity);

        // One screw item exists on each model
        $this->assertEquals(1, $items->get(0)->bundles->count());
        $this->assertEquals(1, $items->get(1)->bundles->count());

        // One screw for table top
        $this->assertEquals('Screws', $items->get(0)->bundles->get(0)->name);
        $this->assertEquals(1, $items->get(0)->bundles->get(0)->pivot->quantity);

        // Two screws for table legs
        $this->assertEquals('Screws', $items->get(1)->bundles->get(0)->name);
        $this->assertEquals(2, $items->get(1)->bundles->get(0)->pivot->quantity);
    }

    public function test_get_bundle_items_cached()
    {
        $item = $this->newInventory();

        $this->assertEmpty($item->getBundleItems());
    }

    public function test_remove_bundle_item()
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

        $table->addBundleItem($tableTop, 1);

        $this->assertTrue($table->removeBundleItem($tableTop));

        $this->assertNull($table->bundles->first());
    }

    public function test_remove_bundle_item_when_item_is_not_an_bundle()
    {
        $item = $this->newInventory();

        $this->assertFalse($item->removeBundleItem(1));
    }

    public function test_remove_bundle_items_when_item_is_not_an_bundle()
    {
        $item = $this->newInventory();

        $this->assertEquals(0, $item->removeBundleItems([1, 2]));

        $bundleItems = $item->getBundleItems();

        $this->assertEquals(0, count($bundleItems));
    }

    public function test_get_bundle_items_list()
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

        $table->addBundleItem($tableTop, 1);
        $table->addBundleItem($tableLegs, 4);

        $tableTop->addBundleItem($screws, 1);
        $tableLegs->addBundleItem($screws, 2);

        $screws->addBundleItem($metal, 5);

        $metal->addBundleItem($ore, 10);
        $metal->addBundleItem($flux, 5);

        $list = $table->getBundleItemsList();

        $this->assertEquals('Table Top', $list[0]['name']);
        $this->assertEquals('Table Legs', $list[1]['name']);

        // Validate Table Top / Table Leg Depth
        $this->assertEquals(1, $list[0]['depth']);
        $this->assertEquals(1, $list[1]['depth']);

        $this->assertEquals('Screws', $list[0]['components'][0]['name']);
        $this->assertEquals('Screws', $list[1]['components'][0]['name']);

        // Validate Screw Depth
        $this->assertEquals(2, $list[0]['components'][0]['depth']);
        $this->assertEquals(2, $list[1]['components'][0]['depth']);

        $this->assertEquals('Metal', $list[0]['components'][0]['components'][0]['name']);
        $this->assertEquals('Metal', $list[1]['components'][0]['components'][0]['name']);

        // Validate Metal Depth
        $this->assertEquals(3, $list[0]['components'][0]['components'][0]['depth']);
        $this->assertEquals(3, $list[1]['components'][0]['components'][0]['depth']);

        $this->assertEquals('Ore', $list[0]['components'][0]['components'][0]['components'][0]['name']);
        $this->assertEquals('Ore', $list[1]['components'][0]['components'][0]['components'][0]['name']);

        // Validate Ore Depth
        $this->assertEquals(4, $list[0]['components'][0]['components'][0]['components'][0]['depth']);
        $this->assertEquals(4, $list[1]['components'][0]['components'][0]['components'][0]['depth']);
    }

    public function test_invalid_component_exception()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $table = $this->newInventory([
            'name' => 'Table',
            'sku' => $this->generateSku(),
            'metric_id' => $metric->id,
            'category_id' => $category->id,
        ]);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidComponentException');

        $table->addBundleItem($table);
    }

    public function test_nested_invalid_component_exception()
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

        $table->addBundleItem($tableTop, 1);
        $table->addBundleItem($tableLegs, 4);

        $tableTop->addBundleItem($screws, 1);
        $tableLegs->addBundleItem($screws, 2);

        $screws->addBundleItem($metal, 5);

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidComponentException');

        /*
         * Since metal is already apart of screws,
         * adding table as an bundle item of metal
         * would cause an infinite recursive query
         */
        $metal->addBundleItem($table);
    }

    public function test_has_cached_bundle_items()
    {
        $item = $this->newInventory();
        $item2 = $this->newInventory();

        $item->addBundleItem($item2, 5);

        $this->assertFalse($item->hasCachedBundleItems());

        $item->getBundleItems();

        $this->assertTrue($item->hasCachedBundleItems());
    }

    public function test_get_cached_bundle_items()
    {
        $item = $this->newInventory();
        $item2 = $this->newInventory();

        $item->addBundleItem($item2, 6);

        $item->getBundleItems();

        $this->assertEquals($item2->id, $item->getCachedBundleItems()->first()->id);
    }

    public function test_forget_cached_bundle_items()
    {
        $item = $this->newInventory();
        $item2 = $this->newInventory();

        $item->addBundleItem($item2, 30);

        $item->getBundleItems();

        $this->assertTrue($item->forgetCachedBundleItems());
    }

    public function test_should_not_unmake_bundle_with_existing_bundle_items()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory();

        $item->addBundleItem($childItem);

        $this->expectException('Stevebauman\Inventory\Exceptions\NonEmptyBundleException');

        $item->unmakeBundle();
    }

    public function test_should_unmake_bundle_if_no_bundle_items_left()
    {
        $item = $this->newInventory();

        $childItem = $this->newInventory();

        $item->addBundleItem($childItem);

        $item->removeBundleItem($childItem);

        $item->unmakeBundle();

        $this->assertFalse($item->is_bundle);
    }

    public function test_cached_bundle_items_ignores_a_cache_entry_that_is_not_a_collection()
    {
        $item = $this->newInventory();

        Cache::forever('inventory::bundle.'.$item->id, 'not a collection');

        $this->assertFalse($item->getCachedBundleItems());
    }

    public function test_add_bundle_item_accepts_a_component_with_a_different_non_numeric_key()
    {
        $this->createUuidInventoryTables();

        $item = $this->newUuidInventory('item-uuid', ['is_bundle' => true]);
        $component = $this->newUuidInventory('component-uuid', ['is_bundle' => true]);

        $this->assertSame($item, $item->addBundleItem($component));
        $this->assertSame('component-uuid', $item->getBundleItems()->sole()->getKey());
    }

    public function test_add_bundle_item_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        Event::fake(['inventory.bundle.component-added']);

        foreach ([null, 5, 2] as $value) {
            $this->assertQuantityInExtraThrows(fn () => $item->addBundleItem($child, 2, ['quantity' => $value]));
        }

        $this->assertSame(0, $item->bundles()->newPivotStatement()->count());
        $this->assertFalse((bool) $item->fresh()->is_bundle);
        Event::assertNotDispatched('inventory.bundle.component-added');
    }

    public function test_add_bundle_item_already_in_bundle_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addBundleItem($child, 3);

        $this->assertQuantityInExtraThrows(fn () => $item->addBundleItem($child, 2, ['quantity' => null]));

        $this->assertEquals([3], $item->bundles()->newPivotStatement()->pluck('quantity')->all());
    }

    public function test_add_bundle_items_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $this->assertQuantityInExtraThrows(fn () => $item->addBundleItems([$child], 2, ['quantity' => 5]));

        $this->assertSame(0, $item->bundles()->newPivotStatement()->count());
    }

    public function test_update_bundle_item_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addBundleItem($child, 3);

        Event::fake(['inventory.bundle.component-updated']);

        foreach ([null, -7, 'abc', 4] as $value) {
            $this->assertQuantityInExtraThrows(fn () => $item->updateBundleItem($child, 4, ['quantity' => $value]));
        }

        $this->assertEquals([3], $item->bundles()->newPivotStatement()->pluck('quantity')->all());
        Event::assertNotDispatched('inventory.bundle.component-updated');
    }

    public function test_update_bundle_items_rejects_a_quantity_in_extra()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addBundleItem($child, 3);

        $this->assertQuantityInExtraThrows(fn () => $item->updateBundleItems([$child], 4, ['quantity' => 5]));

        $this->assertEquals([3], $item->bundles()->newPivotStatement()->pluck('quantity')->all());
    }

    public function test_bundle_item_extra_still_fills_other_pivot_columns()
    {
        $item = $this->newInventory();
        $child = $this->newChildOf($item);

        $item->addBundleItem($child, 3, ['created_at' => '2001-01-01 00:00:00']);
        $this->assertSame(['2001-01-01 00:00:00'], $item->bundles()->newPivotStatement()->pluck('created_at')->all());

        $item->updateBundleItem($child, 4, ['created_at' => '2002-02-02 00:00:00']);
        $this->assertSame(['2002-02-02 00:00:00'], $item->bundles()->newPivotStatement()->pluck('created_at')->all());
        $this->assertEquals([4], $item->bundles()->newPivotStatement()->pluck('quantity')->all());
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
