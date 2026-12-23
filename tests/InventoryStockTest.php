<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Database\Query\Grammars\MySqlGrammar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Stevebauman\Inventory\Exceptions\InvalidLocationException;
use Stevebauman\Inventory\Exceptions\InvalidMovementException;
use Stevebauman\Inventory\Exceptions\NotEnoughStockException;
use Stevebauman\Inventory\Exceptions\StockNotFoundException;
use Stevebauman\Inventory\Models\Inventory;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Models\InventoryStockMovement;
use Stevebauman\Inventory\Models\Location;
use Stevebauman\Inventory\Traits\InventoryStockTrait;

/**
 * Inventory Stock Test
 */
#[CoversTrait(InventoryStockTrait::class)]
class InventoryStockTest extends FunctionalTestCase
{
    /**
     * Mocks the DB facade for one write that commits and fires its event.
     */
    private function expectOneCommittedTransaction(): void
    {
        DB::shouldReceive('beginTransaction')->once()->shouldReceive('commit')->once();
        DB::shouldReceive('transactionLevel')->andReturn(1);
        DB::shouldReceive('afterCommit')->once()->andReturnUsing(fn (callable $fire) => $fire());
    }

    public function test_inventory_stock_creation()
    {
        $stock = $this->newInventoryStock();

        $this->assertEquals(20, $stock->quantity);
    }

    public function test_stock_put()
    {
        $stock = $this->newInventoryStock();

        $this->expectOneCommittedTransaction();
        Event::shouldReceive('dispatch')->once();

        $stock->put(10, 'Added some', 15);

        $this->assertEquals(30, $stock->quantity);
    }

    public function test_stock_take()
    {
        $stock = $this->newInventoryStock();

        $this->expectOneCommittedTransaction();
        Event::shouldReceive('dispatch')->once();

        $stock->take(10, 'Removed some', 15);

        $this->assertEquals(10, $stock->quantity);
        $this->assertEquals('Removed some', $stock->reason);
        $this->assertEquals(15, $stock->cost);
    }

    public function test_stock_move()
    {
        $stock = $this->newInventoryStock();

        $newLocation = $this->newLocation();

        $this->expectOneCommittedTransaction();
        Event::shouldReceive('dispatch')->once();

        $stock->moveTo($newLocation);

        $this->assertEquals($newLocation->id, $stock->location_id);
    }

    public function test_stock_is_valid_quantity_success()
    {
        $stock = $this->newInventoryStock();

        $this->assertTrue($stock->isValidQuantity(500));
        $this->assertTrue($stock->isValidQuantity(5, 000));
        $this->assertTrue($stock->isValidQuantity('500'));
        $this->assertTrue($stock->isValidQuantity('500.00'));
        $this->assertTrue($stock->isValidQuantity('500.0'));
        $this->assertTrue($stock->isValidQuantity('1.500'));
        $this->assertTrue($stock->isValidQuantity('15000000'));
    }

    public function test_stock_is_valid_quantity_failure()
    {
        $stock = $this->newInventoryStock();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $stock->isValidQuantity('40a');
        $stock->isValidQuantity('5,000');
        $stock->isValidQuantity('5.000.00');
    }

    public function test_invalid_movement_exception()
    {
        $stock = $this->newInventoryStock();

        Lang::shouldReceive('get')
            ->once()
            ->with('inventory::exceptions.InvalidMovementException', [
                'movement' => 'testing',
            ])
            ->andReturn('Movement testing is invalid');

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidMovementException');

        $stock->getMovement('testing');
    }

    public function test_update_stock_quantity()
    {
        $stock = $this->newInventoryStock();

        $stock->updateQuantity(10);

        $this->assertEquals(10, $stock->quantity);
    }

    public function test_update_stock_quantity_failure()
    {
        $stock = $this->newInventoryStock();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidQuantityException');

        $stock->updateQuantity(-100);
    }

    public function test_not_enough_stock_exception()
    {
        $stock = $this->newInventoryStock();

        Lang::shouldReceive('get')
            ->once()
            ->with('inventory::exceptions.NotEnoughStockException', [
                'quantity' => 1000,
                'available' => $stock->quantity,
            ])
            ->andReturn('Movement testing is invalid');

        $this->expectException('Stevebauman\Inventory\Exceptions\NotEnoughStockException');

        $stock->take(1000);
    }

    public function test_take_from_a_stale_copy_takes_from_the_stored_quantity()
    {
        $a = $this->newInventoryStock();
        $b = InventoryStock::find($a->id);

        $a->take(1);
        $b->take(1);

        $this->assertEquals(18, $a->fresh()->quantity);
        $this->assertEquals(19, $b->getLastMovement()->before);
        $this->assertEquals(18, $b->getLastMovement()->after);
    }

    public function test_update_quantity_from_a_stale_copy_compares_with_the_stored_quantity()
    {
        $a = $this->newInventoryStock();
        $b = InventoryStock::find($a->id);

        $a->take(5);
        $b->updateQuantity(20);

        $this->assertEquals(20, $a->fresh()->quantity);
        $this->assertEquals(15, $b->getLastMovement()->before);
        $this->assertEquals(20, $b->getLastMovement()->after);
    }

    public function test_take_more_than_stored_from_a_stale_copy_throws_and_writes_nothing()
    {
        $a = $this->newInventoryStock();
        $b = InventoryStock::find($a->id);

        $a->take(15);
        $movements = $a->movements()->count();
        $level = DB::transactionLevel();

        try {
            $b->take(10);
            $this->fail('NotEnoughStockException was not thrown.');
        } catch (NotEnoughStockException $e) {
            $this->assertEquals(5, $a->fresh()->quantity);
            $this->assertSame($movements, $a->movements()->count());
            $this->assertSame($level, DB::transactionLevel());
        }
    }

    public function test_take_keeps_other_unsaved_attributes()
    {
        $stock = $this->newInventoryStock();

        $stock->aisle = 'B4';
        $stock->take(1);

        $this->assertSame('B4', $stock->aisle);
        $this->assertSame('B4', $stock->fresh()->aisle);
    }

    public function test_put_on_an_unsaved_stock()
    {
        $stock = new InventoryStock;
        $stock->inventory_id = $this->newInventory()->id;
        $stock->location_id = $this->newLocation()->id;
        $stock->quantity = 20;

        $this->assertSame($stock, $stock->put(10));
        $this->assertEquals(30, $stock->fresh()->quantity);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function quantityWrites(): array
    {
        return ['take' => ['take'], 'put' => ['put'], 'updateQuantity' => ['updateQuantity']];
    }

    #[DataProvider('quantityWrites')]
    public function test_a_quantity_write_locks_the_stock_row(string $method)
    {
        $stock = $this->newInventoryStock();
        $connection = DB::connection();
        $grammar = $connection->getQueryGrammar();
        $connection->setQueryGrammar(new MySqlGrammar($connection));

        try {
            $queries = $connection->pretend(fn () => $stock->$method(1));
        } finally {
            $connection->setQueryGrammar($grammar);
        }

        $this->assertNotEmpty(array_filter($queries, fn ($q) => str_ends_with($q['query'], 'for update')));
    }

    public function test_stock_already_exists_exception()
    {
        $stock = $this->newInventoryStock();

        $location = Location::find($stock->location_id);

        $item = Inventory::find($stock->inventory_id);

        Lang::shouldReceive('get')
            ->once()
            ->with('inventory::exceptions.StockAlreadyExistsException', [
                'location' => $location->name,
            ])
            ->andReturn("Stock already exists on location $location->name");

        $this->expectException('Stevebauman\Inventory\Exceptions\StockAlreadyExistsException');

        $item->createStockOnLocation($stock->inventory_id, $location);
    }

    public function test_stock_not_found_exception()
    {
        $item = $this->newInventory();

        $location = $this->newLocation();

        Lang::shouldReceive('get')
            ->once()
            ->with('inventory::exceptions.StockNotFoundException', [
                'location' => $location->name,
            ])
            ->andReturn("No stock was found from location $location->name");

        $this->expectException('Stevebauman\Inventory\Exceptions\StockNotFoundException');

        $item->getStockFromLocation($location);
    }

    public function test_inventory_take_from_many_locations()
    {
        $newStock = $this->newInventoryStock();

        $item = Inventory::find($newStock->inventory_id);

        $location = Location::find($newStock->location_id);

        $item->takeFromManyLocations(10, [$location]);

        $stock = InventoryStock::where('inventory_id', $item->id)->first();

        $this->assertEquals(10, $stock->quantity);
    }

    public function test_inventory_add_to_many_locations()
    {
        $newStock = $this->newInventoryStock();

        $item = Inventory::find($newStock->inventory_id);

        $location = Location::find($newStock->location_id);

        $item->addToManyLocations(10, [$location]);

        $stock = InventoryStock::where('inventory_id', $item->id)->first();

        $this->assertEquals(30, $stock->quantity);
    }

    public function test_put_to_location_records_reason_and_cost_for_an_array_of_locations()
    {
        [$item, $stocks] = $this->newItemStockedAtTwoLocations();

        $item->putToLocation(10, $stocks->pluck('location_id')->all(), 'Restocked', 15);

        foreach ($stocks as $stock) {
            $movement = $stock->getLastMovement();

            $this->assertEquals('Restocked', $movement->reason);
            $this->assertEquals(15, $movement->cost);
        }
    }

    public function test_add_to_location_records_reason_and_cost_for_an_array_of_locations()
    {
        [$item, $stocks] = $this->newItemStockedAtTwoLocations();

        $item->addToLocation(10, $stocks->pluck('location_id')->all(), 'Restocked', 15);

        foreach ($stocks as $stock) {
            $movement = $stock->getLastMovement();

            $this->assertEquals('Restocked', $movement->reason);
            $this->assertEquals(15, $movement->cost);
        }
    }

    /**
     * @return array{Inventory, Collection<int, InventoryStock>}
     */
    private function newItemStockedAtTwoLocations()
    {
        $first = $this->newInventoryStock();

        $second = new InventoryStock;
        $second->inventory_id = $first->inventory_id;
        $second->location_id = $this->newLocation()->id;
        $second->quantity = 20;
        $second->save();

        return [Inventory::find($first->inventory_id), collect([$first, $second])];
    }

    public function test_inventory_move_item_stock()
    {
        $newStock = $this->newInventoryStock();

        $locationFrom = Location::find($newStock->location_id);

        $locationTo = $this->newLocation();

        $item = Inventory::find($newStock->inventory_id);

        $item->moveStock($locationFrom, $locationTo);

        $stock = InventoryStock::where('inventory_id', $item->id)->first();

        $this->assertEquals($locationTo->id, $stock->location_id);
    }

    public function test_move_stock_to_missing_location_id_throws()
    {
        $stock = $this->newInventoryStock();

        $item = Inventory::find($stock->inventory_id);

        $this->expectException(InvalidLocationException::class);
        $this->expectExceptionMessage('Location 999999 is invalid');

        $item->moveStock($stock->location_id, 999999);
    }

    public function test_stock_move_to_missing_location_id_throws()
    {
        $stock = $this->newInventoryStock();

        $this->expectException(InvalidLocationException::class);

        $stock->moveTo(999999);
    }

    public function test_inventory_get_total_stock()
    {
        $stock = $this->newInventoryStock();

        $item = Inventory::find($stock->inventory_id);

        $this->assertEquals(20, $item->getTotalStock());
    }

    public function test_inventory_invalid_location_exception()
    {
        $stock = $this->newInventoryStock();

        $item = Inventory::find($stock->inventory_id);

        Lang::shouldReceive('get')->once()
            ->with('inventory::exceptions.InvalidLocationException', [
                'location' => 'testing',
            ])
            ->andReturn('Location testing is invalid');

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidLocationException');

        $item->getStockFromLocation('testing');
    }

    public function test_inventory_stock_new_transaction()
    {
        $stock = $this->newInventoryStock();

        $transaction = $stock->newTransaction();

        $this->assertInstanceOf('Stevebauman\Inventory\Interfaces\StateableInterface', $transaction);
    }

    public function test_rollback_on_a_movement_without_a_stock()
    {
        $this->expectException(StockNotFoundException::class);

        (new InventoryStockMovement)->rollback();
    }

    public function test_rollback_stock_movement()
    {
        $stock = $this->newInventoryStock();
        $initialQuantity = $stock->quantity;

        $txn = $stock->newTransaction();

        $stock->add(20, 'fresh inventory', 50);

        $this->assertEquals($initialQuantity + 20, $stock->quantity);

        $stock->rollback();

        $this->assertEquals($initialQuantity, $stock->quantity);

        $stock->remove(10, 'removing inventory cheaper', 40);

        $this->assertEquals($initialQuantity - 10, $stock->quantity);

        $stock->rollback($stock->getLastMovement());

        $this->assertEquals($initialQuantity, $stock->quantity);

        $stock->add(10, 'adding inventory cheaper', 40);

        $this->assertEquals($initialQuantity + 10, $stock->quantity);

        $stock->rollbackMovement($stock->getLastMovement());

        $this->assertEquals($initialQuantity, $stock->quantity);

        $stock->add(10, 'adding inventory even cheaper', 30);

        $this->assertEquals($initialQuantity + 10, $stock->quantity);

        $lastMovement = $stock->getLastMovement();

        $stock->rollbackMovement($lastMovement->id);

        $this->assertEquals($initialQuantity, $stock->quantity);

        $stock->add(10, 'adding inventory even cheaperer', 25);

        $this->assertEquals($initialQuantity + 10, $stock->quantity);

        $lastMovement = $stock->getLastMovement();
        $stock->add(10, 'adding inventory even cheaper again', 20);
        $stock->add(10, 'adding inventory even cheaper for a third time', 15);

        $rollbacks = $stock->rollback($lastMovement->id, true);

        $this->assertEquals($initialQuantity, $stock->quantity);
    }

    public function test_recursive_rollback_returns_a_result_per_movement()
    {
        $stock = $this->newInventoryStock();
        $initialQuantity = $stock->quantity;

        $stock->add(10);
        $firstMovement = $stock->getLastMovement();
        $stock->add(10);
        $stock->add(10);

        $rollbacks = $stock->rollback($firstMovement->id, true);

        $this->assertSame([$stock, $stock, $stock], $rollbacks);
        $this->assertEquals($initialQuantity, $stock->quantity);
    }

    public function test_recursive_rollback_from_a_movement_returns_a_result_per_movement()
    {
        $stock = $this->newInventoryStock();

        $stock->add(10);
        $firstMovement = $stock->getLastMovement();
        $stock->add(10);

        $this->assertCount(2, $firstMovement->rollback(true));
    }

    public function test_rollback_event_carries_the_movement_rolled_back()
    {
        $stock = $this->newInventoryStock();

        $stock->add(10);
        $firstMovement = $stock->getLastMovement();
        $stock->add(10);
        $stock->add(10);
        $lastMovement = $stock->getLastMovement();

        $rolledBack = [];
        Event::listen('inventory.stock.rollback', function ($eventStock, $movement = null) use (&$rolledBack, $stock) {
            $this->assertSame($stock, $eventStock);

            $rolledBack[] = $movement?->getKey();
        });

        $stock->rollback();

        $this->assertSame([$lastMovement->id], $rolledBack);

        $rolledBack = [];
        $expected = $stock->movements()->where('id', '>=', $firstMovement->id)->orderBy('id', 'desc')->pluck('id')->all();

        $stock->rollback($firstMovement, true);

        $this->assertCount(4, $expected);
        $this->assertSame($expected, $rolledBack);
    }

    /**
     * @return array<string, array{callable(): mixed}>
     */
    public static function failingRollbackSteps(): array
    {
        return [
            'exception' => [fn () => throw new \RuntimeException('listener failed')],
            'veto' => [fn () => false],
        ];
    }

    #[DataProvider('failingRollbackSteps')]
    public function test_recursive_rollback_with_a_failing_step_writes_nothing(callable $fail)
    {
        $stock = $this->newInventoryStock();

        $stock->add(10);
        $firstMovement = $stock->getLastMovement();
        $stock->add(10);
        $stock->add(10, 'Restock', 5);

        $reason = $stock->reason;
        $cost = $stock->cost;
        $changes = $stock->getChanges();
        $previous = $stock->getPrevious();
        $movements = $stock->movements()->count();

        $events = 0;
        Event::listen('inventory.stock.rollback', function () use (&$events) {
            $events++;
        });

        $step = 0;
        InventoryStock::updating(function () use (&$step, $fail) {
            return ++$step === 2 ? $fail() : null;
        });

        $this->assertFalse($stock->rollback($firstMovement->id, true));
        $this->assertEquals(50, $stock->fresh()->quantity);
        $this->assertEquals(50, $stock->quantity);
        $this->assertSame($reason, $stock->reason);
        $this->assertSame($cost, $stock->cost);
        $this->assertSame($changes, $stock->getChanges());
        $this->assertSame($previous, $stock->getPrevious());
        $this->assertSame($movements, $stock->movements()->count());
        $this->assertSame(0, $events);

        // The listener only fails once, so a retry on the same object goes through.
        $this->assertSame([$stock, $stock, $stock], $stock->rollback($firstMovement->id, true));
        $this->assertEquals(20, $stock->fresh()->quantity);
        $this->assertSame(3, $events);

        $after = 0;

        foreach ($stock->movements()->orderBy('id')->get() as $movement) {
            $this->assertEquals($after, $movement->before);

            $after = $movement->after;
        }
    }

    public function test_recursive_rollback_rethrows_an_error_and_writes_nothing()
    {
        $stock = $this->newInventoryStock();

        $stock->add(10);
        $firstMovement = $stock->getLastMovement();
        $stock->add(10, 'Restock', 5);

        $reason = $stock->reason;
        $cost = $stock->cost;
        $changes = $stock->getChanges();
        $previous = $stock->getPrevious();
        $movements = $stock->movements()->count();
        $level = DB::transactionLevel();

        $events = 0;
        Event::listen('inventory.stock.rollback', function () use (&$events) {
            $events++;
        });

        $step = 0;
        InventoryStock::updating(function () use (&$step) {
            return ++$step === 2 ? throw new \TypeError('listener bug') : null;
        });

        try {
            $stock->rollback($firstMovement->id, true);
            $this->fail('The error was swallowed.');
        } catch (\TypeError $e) {
            $this->assertSame($level, DB::transactionLevel());
            $this->assertEquals(40, $stock->fresh()->quantity);
            $this->assertEquals(40, $stock->quantity);
            $this->assertSame($reason, $stock->reason);
            $this->assertSame($cost, $stock->cost);
            $this->assertSame($changes, $stock->getChanges());
            $this->assertSame($previous, $stock->getPrevious());
            $this->assertSame($movements, $stock->movements()->count());
            $this->assertSame(0, $events);
        }

        // The listener only fails once, so a retry on the same object goes through.
        $this->assertSame([$stock, $stock], $stock->rollback($firstMovement->id, true));
        $this->assertEquals(20, $stock->fresh()->quantity);
    }

    public function test_numeric_location()
    {
        $location = $this->newLocation();

        $item = $this->newInventory();

        $item->createStockOnLocation(42, $location->id, 'New stuff');

        $newQuantity = $item->getTotalStock();

        $this->assertEquals(42, $newQuantity);
    }

    public function test_rollback_movement_with_missing_id_throws()
    {
        $stock = $this->newInventoryStock();

        $this->expectException(InvalidMovementException::class);

        $stock->rollbackMovement(999999);
    }

    public function test_move_to_a_model_class_name_throws()
    {
        $stock = $this->newInventoryStock();

        $this->expectException(InvalidLocationException::class);

        $stock->moveTo(Location::class);
    }
}
