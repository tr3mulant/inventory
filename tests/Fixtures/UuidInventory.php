<?php

namespace Stevebauman\Inventory\Tests\Fixtures;

use Stevebauman\Inventory\Models\Inventory;

/**
 * An item with a string key, as a host application with UUID keys defines it.
 * FunctionalTestCase::createUuidInventoryTables() creates its tables.
 */
class UuidInventory extends Inventory
{
    protected $table = 'uuid_inventories';

    protected $keyType = 'string';

    public $incrementing = false;

    public function assemblies()
    {
        return $this->belongsToMany(static::class, 'uuid_inventory_assemblies', 'inventory_id', 'part_id')
            ->withPivot(['quantity'])
            ->withTimestamps();
    }

    public function bundles()
    {
        return $this->belongsToMany(static::class, 'uuid_inventory_bundles', 'inventory_id', 'component_id')
            ->withPivot(['quantity'])
            ->withTimestamps();
    }
}
