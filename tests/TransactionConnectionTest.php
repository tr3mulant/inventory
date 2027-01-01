<?php

namespace Stevebauman\Inventory\Tests;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversTrait;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Traits\DatabaseTransactionTrait;

/**
 * A write runs in a transaction on the connection of the model that makes it.
 */
#[CoversTrait(DatabaseTransactionTrait::class)]
class TransactionConnectionTest extends FunctionalTestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database.connections.second', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations()
    {
        parent::defineDatabaseMigrations();

        $this->artisan('migrate', ['--database' => 'second'])->run();
    }

    public function test_a_quantity_write_runs_in_a_transaction_on_the_stock_connection()
    {
        $stock = new SecondConnectionStock;
        $stock->inventory_id = 1;
        $stock->location_id = 1;
        $stock->quantity = 20;
        $stock->save();

        $defaultLevel = DB::transactionLevel();
        $levels = null;

        SecondConnectionStock::updating(function () use (&$levels) {
            $levels = [DB::connection('second')->transactionLevel(), DB::transactionLevel()];
        });

        $stock->put(10);

        $this->assertNotNull($levels);
        $this->assertGreaterThanOrEqual(1, $levels[0], 'The write ran outside a transaction on its own connection.');
        $this->assertSame($defaultLevel, $levels[1], 'The write opened a transaction on the default connection.');
        $this->assertEquals(30, $stock->fresh()->quantity);
    }
}

class SecondConnectionStock extends InventoryStock
{
    protected $connection = 'second';
}
