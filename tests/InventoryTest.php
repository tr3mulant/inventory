<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Exceptions\InvalidLocationException;
use Stevebauman\Inventory\Exceptions\NoUserLoggedInException;
use Stevebauman\Inventory\Exceptions\StockAlreadyExistsException;
use Stevebauman\Inventory\InventoryServiceProvider;
use Stevebauman\Inventory\Models\Inventory;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Models\Metric;
use Stevebauman\Inventory\Traits\InventoryTrait;

/**
 * Inventory Test
 */
#[CoversTrait(InventoryTrait::class)]
class InventoryTest extends FunctionalTestCase
{
    public function test_inventory_has_metric()
    {
        $item = $this->newInventory();

        $this->assertTrue($item->hasMetric());
    }

    public function test_inventory_does_not_have_metric()
    {
        $item = $this->newInventory();

        $metric = Metric::find($item->metric_id);
        $metric->delete();

        $this->assertFalse($item->hasMetric());
    }

    public function test_can_get_metric_symbol()
    {
        $item = $this->newInventory();

        $metricSymbol = $item->getMetricSymbol();

        $this->assertEquals('L', $metricSymbol);
    }

    public function test_can_get_null_when_no_metric_symbol()
    {
        $item = $this->newInventory();

        $metric = Metric::find($item->metric_id);
        $metric->delete();

        $this->assertNull($item->getMetricSymbol());
    }

    public function test_can_find_item_by_sku()
    {
        $item = $this->newInventory();

        $found = Inventory::findBySku($item->sku);

        $this->assertInstanceOf(Inventory::class, $found);
        $this->assertEquals($item->getKey(), $found->getKey());
    }

    public function test_find_by_sku_returns_false_when_no_item_matches()
    {
        $this->newInventory();

        $this->assertFalse(Inventory::findBySku('NO-SUCH-SKU'));
    }

    public function test_inventory_create_stock_on_location()
    {
        $item = $this->newInventory();

        $location = $this->newLocation();

        $newStock = $item->createStockOnLocation(10, $location);

        $stock = InventoryStock::find($newStock->id);

        $this->assertEquals(10, $stock->quantity);
    }

    public function test_inventory_new_stock_on_location()
    {
        $item = $this->newInventory();

        $location = $this->newLocation();

        $stock = $item->newStockOnLocation($location);

        $this->assertEquals($item->id, $stock->inventory_id);
        $this->assertEquals($location->id, $stock->location_id);
    }

    public function test_inventory_new_stock_on_location_failure()
    {
        $item = $this->newInventory();

        $location = $this->newLocation();

        $stock = $item->newStockOnLocation($location);
        $stock->save();

        $this->expectException('Stevebauman\Inventory\Exceptions\StockAlreadyExistsException');

        $item->newStockOnLocation($location);
    }

    public function test_get_location_with_missing_id_throws()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidLocationException::class);
        $this->expectExceptionMessage('Location 999999 is invalid');

        $item->getLocation(999999);
    }

    public function test_new_stock_on_missing_location_id_throws()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidLocationException::class);

        $item->newStockOnLocation(999999);
    }

    public function test_get_stock_from_missing_location_id_throws()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidLocationException::class);

        $item->getStockFromLocation(999999);
    }

    public function test_create_stock_on_missing_location_id_throws()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidLocationException::class);
        $this->expectExceptionMessage('Location 999999 is invalid');

        $item->createStockOnLocation(10, 999999);
    }

    public function test_inventory_take_stock_from_location()
    {
        $item = $this->newInventory();

        $location = $this->newLocation();

        $stock = $item->createStockOnLocation(20, $location);

        $updatedItem = $item->takeFromLocation(10, $location);

        $this->assertEquals(10, $updatedItem->stocks()->first()->quantity);
    }

    public function test_inventory_take_stock_from_multiple_locations()
    {
        $item = $this->newInventory();

        $location1 = $this->newLocation();
        $location2 = $this->newLocation();

        $item->createStockOnLocation(20, $location1);
        $item->createStockOnLocation(15, $location2);

        $updatedStocks = $item->takeFromLocation(10, [$location1, $location2]);

        $this->assertEquals(10, $updatedStocks[0]->quantity);
        $this->assertEquals(5, $updatedStocks[1]->quantity);
    }

    public function test_inventory_invalid_quantity_exception()
    {
        $item = $this->newInventory();

        $location = $this->newLocation();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $item->createStockOnLocation('invalid quantity', $location);
    }

    public function test_inventory_has_category()
    {
        $item = $this->newInventory();

        $this->assertTrue($item->hasCategory());
    }

    public function test_inventory_does_not_have_category()
    {
        $newItem = $this->newInventory();

        $item = Inventory::find($newItem->id);
        $item->category_id = null;
        $item->save();

        $this->assertFalse($item->hasCategory());
    }

    public function test_can_create_inventory_as_parent()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $newItem = Inventory::create([
            'name' => 'Widget',
            'sku' => $this->generateSku().'-PARENT',
            'description' => 'It\'s a thing that does stuff',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
            'is_parent' => true,
        ]);

        $newItem->save();

        $item = Inventory::find($newItem->id);

        $this->assertTrue((bool) $item->is_parent);
    }

    public function test_cannot_put_stock_and_location_on_parent()
    {
        $metric = $this->newMetric();

        $category = $this->newCategory();

        $newItem = Inventory::create([
            'name' => 'Widget',
            'sku' => $this->generateSku().'-PARENT',
            'description' => 'It\'s a thing that does other things',
            'metric_id' => $metric->id,
            'category_id' => $category->id,
            'is_parent' => true,
        ]);

        $newItem->save();

        $item = Inventory::find($newItem->id);

        $location = $this->newLocation();

        $this->expectException('Stevebauman\Inventory\Exceptions\IsParentException');

        $item->newStockOnLocation(10, $location);
    }

    public function test_total_stock_sums_stock_models_that_do_not_extend_the_package_model()
    {
        $item = $this->newInventory();

        $item->setRelation('stocks', new Collection([
            (new class extends Model {})->forceFill(['quantity' => 20]),
            (new class extends Model {})->forceFill(['quantity' => '2.5']),
        ]));

        $this->assertEquals(22.5, $item->getTotalStock());
    }

    public function test_creating_an_item_throws_when_the_auth_identifier_is_not_an_int_a_string_or_null()
    {
        Config::set('inventory'.InventoryServiceProvider::$packageConfigSeparator.'allow_no_user', false);

        $this->actingAs(new GenericUser(['id' => ['not', 'an', 'id']]));

        $this->expectException(NoUserLoggedInException::class);

        $this->newInventory();
    }

    public function test_create_stock_on_location_throws_when_an_overridden_lookup_returns_false()
    {
        $item = (new class extends Inventory
        {
            public function getStockFromLocation($location)
            {
                return false;
            }
        })->newFromBuilder($this->newInventory()->getAttributes());

        $this->expectException(StockAlreadyExistsException::class);

        $item->createStockOnLocation(10, $this->newLocation());
    }
}
