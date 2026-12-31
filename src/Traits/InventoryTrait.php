<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;
use Stevebauman\Inventory\Exceptions\InvalidLocationException;
use Stevebauman\Inventory\Exceptions\InvalidSupplierException;
use Stevebauman\Inventory\Exceptions\IsParentException;
use Stevebauman\Inventory\Exceptions\NoUserLoggedInException;
use Stevebauman\Inventory\Exceptions\StockAlreadyExistsException;
use Stevebauman\Inventory\Exceptions\StockNotFoundException;
use Stevebauman\Inventory\InventoryServiceProvider;
use Stevebauman\Inventory\Models\InventoryStock;
use Stevebauman\Inventory\Models\Supplier;

/**
 * Trait InventoryTrait.
 */
trait InventoryTrait
{
    /*
     * Helpers for starting database transactions
     */
    use DatabaseTransactionTrait;

    /*
     * Location helper functions
     */
    use LocationTrait;

    /*
     * Sets the model's constructor method to automatically assign the
     * created_by attribute to the current logged in user
     */
    use UserIdentificationTrait;

    /*
     * Verification helper functions
     */
    use VerifyTrait;

    /**
     * The hasOne category relationship.
     *
     * @return HasOne
     */
    abstract public function category();

    /**
     * The hasOne metric relationship.
     *
     * @return HasOne
     */
    abstract public function metric();

    /**
     * The hasMany stocks relationship.
     *
     * @return HasMany
     */
    abstract public function stocks();

    /**
     * The belongsToMany suppliers relationship.
     *
     * @return BelongsToMany
     */
    abstract public function suppliers();

    /**
     * The hasMany supplier SKUs relationship.
     *
     * @return HasMany
     */
    abstract public function supplierSKUs();

    /**
     * The belongsToMany custom attributes relationship.
     *
     * @return BelongsToMany
     */
    abstract public function customAttributes();

    /**
     * Overrides the models boot function to set the user
     * ID automatically to every new record.
     *
     * @return void
     */
    public static function bootInventoryTrait()
    {
        /*
         * Assign the current users ID while the item
         * is being created
         */
        static::creating(function (self $record) {
            $record->created_by = static::getCurrentUserId();
        });
    }

    /**
     * Returns an item record by the specified SKU code.
     *
     * @param  string  $sku
     * @return static|false
     */
    public static function findBySku($sku)
    {
        return static::query()->where('sku', $sku)->first() ?? false;
    }

    /**
     * Returns the total sum of the current item stock.
     *
     * @return int|float
     */
    public function getTotalStock()
    {
        return $this->stocks->reduce(function (int|float $total, Model $stock) {
            $quantity = $stock->getAttribute('quantity');

            return $total + (is_numeric($quantity) ? $quantity : 0);
        }, 0);
    }

    /**
     * Returns true/false if the inventory has a metric present.
     *
     * @return bool
     */
    public function hasMetric()
    {
        if ($this->metric) {
            return true;
        }

        return false;
    }

    /**
     * Returns true/false if the current item has an SKU.
     *
     * @return bool
     */
    public function hasSku()
    {
        if ($this->sku) {
            return true;
        }

        return false;
    }

    /**
     * Returns true/false if the current item has a category.
     *
     * @return bool
     */
    public function hasCategory()
    {
        if ($this->category) {
            return true;
        }

        return false;
    }

    /**
     * Returns the inventory's metric symbol.
     *
     * @return string|null
     */
    public function getMetricSymbol()
    {
        return $this->metric?->symbol;
    }

    /**
     * Returns true/false if the inventory has stock.
     *
     * @return bool
     */
    public function isInStock()
    {
        return $this->getTotalStock() > 0 ? true : false;
    }

    /**
     * Creates a stock record to the current inventory item.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  Model|int|string  $location
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @param  null  $aisle
     * @param  null  $row
     * @param  null  $bin
     * @return Model|false
     *
     * @throws StockAlreadyExistsException
     * @throws StockNotFoundException
     * @throws InvalidLocationException
     * @throws NoUserLoggedInException
     * @throws IsParentException
     */
    public function createStockOnLocation($quantity, $location, $reason = '', $cost = 0, $aisle = null, $row = null, $bin = null)
    {
        if (! $this->is_parent) {

            $location = $this->getLocation($location);

            try {
                /*
                 * We want to make sure stock doesn't exist on the specified location already
                 */
                $this->getStockFromLocation($location);
            } catch (StockNotFoundException $e) {
                /*
                 * A stock record wasn't found on this location, we'll create one
                 */
                $insert = [
                    'inventory_id' => $this->getKey(),
                    'location_id' => $location->getKey(),
                    'quantity' => 0,
                    'aisle' => $aisle,
                    'row' => $row,
                    'bin' => $bin,
                ];

                /*
                 * We'll perform a create so a 'first' movement is generated
                 */
                $stock = $this->stocks()->create($insert);

                /*
                 * Now we'll 'put' the inserted quantity onto the generated stock
                 * and return the results
                 */
                return $stock->put($quantity, $reason, $cost);
            }

            $message = Lang::get('inventory::exceptions.StockAlreadyExistsException', [
                'location' => $location->getAttribute('name'),
            ]);

            throw new StockAlreadyExistsException($message);
        } else {
            $message = Lang::get('inventory::exceptions.IsParentException', [
                'parentName' => $this->name,
            ]);

            throw new IsParentException($message);
        }
    }

    /**
     * Instantiates a new stock on the specified
     * location on the current item.
     *
     * @param  Model|int|string  $location
     * @return Model
     *
     * @throws StockAlreadyExistsException
     * @throws InvalidLocationException
     */
    public function newStockOnLocation($location)
    {
        if (! $this->is_parent) {
            $location = $this->getLocation($location);

            if (! $this->stocks()->where('location_id', $location->getKey())->exists()) {
                /*
                 * Create a new stock model instance
                 */
                $stock = $this->stocks()->getRelated();

                /*
                 * Assign the known attributes
                 * so devs don't have to
                 */
                $stock->setAttribute('inventory_id', $this->getKey());
                $stock->setAttribute('location_id', $location->getKey());

                return $stock;
            }

            $message = Lang::get('inventory::exceptions.StockAlreadyExistsException', [
                'location' => $location->getAttribute('name'),
            ]);

            throw new StockAlreadyExistsException($message);
        } else {
            $message = Lang::get('inventory::exceptions.IsParentException', [
                'parentName' => $this->name,
            ]);

            throw new IsParentException($message);
        }
    }

    /**
     * Takes the specified amount ($quantity) of stock from specified stock location.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  Model|int|string|array<int|string, Model|int|string>  $location
     * @param  string  $reason
     * @return $this|array<int, Model|false>|false
     *
     * @throws StockNotFoundException
     */
    public function takeFromLocation($quantity, $location, $reason = '')
    {
        /*
         * If the specified location is an array, we must be taking from
         * multiple locations
         */
        if (is_array($location)) {
            return $this->takeFromManyLocations($quantity, $location, $reason);
        } else {
            $stock = $this->getStockFromLocation($location);

            if ($stock->take($quantity, $reason)) {
                return $this;
            }
        }

        return false;
    }

    /**
     * Takes the specified amount ($quantity) of stock from the specified stock locations.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  array<int|string, Model|int|string>  $locations
     * @param  string  $reason
     * @return array<int, Model|false>
     *
     * @throws StockNotFoundException
     */
    public function takeFromManyLocations($quantity, $locations = [], $reason = '')
    {
        $stocks = [];

        foreach ($locations as $location) {
            $stock = $this->getStockFromLocation($location);

            $stocks[] = $stock->take($quantity, $reason);
        }

        return $stocks;
    }

    /**
     * Alias for the `take` function.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  Model|int|string|array<int|string, Model|int|string>  $location
     * @param  string  $reason
     * @return $this|array<int, Model|false>|false
     */
    public function removeFromLocation($quantity, $location, $reason = '')
    {
        return $this->takeFromLocation($quantity, $location, $reason);
    }

    /**
     * Alias for the `takeFromMany` function.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  array<int|string, Model|int|string>  $locations
     * @param  string  $reason
     * @return array<int, Model|false>
     */
    public function removeFromManyLocations($quantity, $locations = [], $reason = '')
    {
        return $this->takeFromManyLocations($quantity, $locations, $reason);
    }

    /**
     * Puts the specified amount ($quantity) of stock into the specified stock location(s).
     *
     * @param  int|float|numeric-string  $quantity
     * @param  Model|int|string|array<int|string, Model|int|string>  $location
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|array<int, Model|false>|false
     *
     * @throws StockNotFoundException
     */
    public function putToLocation($quantity, $location, $reason = '', $cost = 0)
    {
        if (is_array($location)) {
            return $this->putToManyLocations($quantity, $location, $reason, $cost);
        } else {
            $stock = $this->getStockFromLocation($location);

            if ($stock->put($quantity, $reason, $cost)) {
                return $this;
            }
        }

        return false;
    }

    /**
     * Puts the specified amount ($quantity) of stock into the specified stock locations.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  array<int|string, Model|int|string>  $locations
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return array<int, Model|false>
     *
     * @throws StockNotFoundException
     */
    public function putToManyLocations($quantity, $locations = [], $reason = '', $cost = 0)
    {
        $stocks = [];

        foreach ($locations as $location) {
            $stock = $this->getStockFromLocation($location);

            $stocks[] = $stock->put($quantity, $reason, $cost);
        }

        return $stocks;
    }

    /**
     * Alias for the `put` function.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  Model|int|string|array<int|string, Model|int|string>  $location
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|array<int, Model|false>|false
     */
    public function addToLocation($quantity, $location, $reason = '', $cost = 0)
    {
        return $this->putToLocation($quantity, $location, $reason, $cost);
    }

    /**
     * Alias for the `putToMany` function.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  array<int|string, Model|int|string>  $locations
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return array<int, Model|false>
     */
    public function addToManyLocations($quantity, $locations = [], $reason = '', $cost = 0)
    {
        return $this->putToManyLocations($quantity, $locations, $reason, $cost);
    }

    /**
     * Moves a stock from one location to another.
     *
     * @param  Model|int|string  $fromLocation
     * @param  Model|int|string  $toLocation
     * @return mixed
     *
     * @throws StockNotFoundException
     */
    public function moveStock($fromLocation, $toLocation)
    {
        $stock = $this->getStockFromLocation($fromLocation);

        $toLocation = $this->getLocation($toLocation);

        return $stock->moveTo($toLocation);
    }

    /**
     * Retrieves an inventory stock from a given location.
     *
     * @param  Model|int|string  $location
     * @return InventoryStock
     *
     * @throws InvalidLocationException
     * @throws StockNotFoundException
     */
    public function getStockFromLocation($location)
    {
        $location = $this->getLocation($location);

        $stock = $this->stocks()
            ->where('inventory_id', $this->getKey())
            ->where('location_id', $location->getKey())
            ->first();

        if ($stock) {
            return $stock;
        } else {
            $message = Lang::get('inventory::exceptions.StockNotFoundException', [
                'location' => $location->getAttribute('name'),
            ]);

            throw new StockNotFoundException($message);
        }
    }

    /**
     * Returns the item's SKU.
     *
     * @return null|string
     */
    public function getSku()
    {
        if ($this->hasSku()) {
            return $this->sku;
        }

        return null;
    }

    /**
     * Adds all of the specified suppliers inside
     * the array to the current inventory item.
     *
     * @param  array<int|string, Model|int|string>  $suppliers
     * @return bool
     */
    public function addSuppliers($suppliers = [])
    {
        if (! $this->is_parent) {
            $models = array_map(fn ($supplier) => $this->getSupplierToAttach($supplier), $suppliers);

            foreach ($models as $model) {
                $this->addSupplier($model);
            }

            return true;
        } else {
            $message = Lang::get('inventory::exceptions.IsParentException', [
                'parentName' => $this->name,
            ]);

            throw new IsParentException($message);
        }
    }

    /**
     * Removes all suppliers from the current item.
     *
     * @return bool
     */
    public function removeAllSuppliers()
    {
        $suppliers = $this->suppliers()->get();

        foreach ($suppliers as $supplier) {
            $this->removeSupplier($supplier);
        }

        return true;
    }

    /**
     * Removes all of the specified suppliers inside
     * the array from the current inventory item.
     *
     * @param  array<int|string, Model|int|string>  $suppliers
     * @return bool
     */
    public function removeSuppliers($suppliers = [])
    {
        foreach ($suppliers as $supplier) {
            $this->removeSupplier($supplier);
        }

        return true;
    }

    /**
     * Adds the specified supplier to the current inventory item.
     *
     * @param  Model|int|string  $supplier
     * @return bool
     *
     * @throws InvalidSupplierException
     */
    public function addSupplier($supplier)
    {
        if (! $this->is_parent) {
            return $this->processSupplierAttach($this->getSupplierToAttach($supplier));
        } else {
            $message = Lang::get('inventory::exceptions.IsParentException', [
                'parentName' => $this->name,
            ]);

            throw new IsParentException($message);
        }
    }

    /**
     * Retrieves a supplier to attach, which the item may not have yet.
     *
     * @param  Model|int|string  $supplier
     * @return Model
     *
     * @throws InvalidSupplierException
     */
    private function getSupplierToAttach($supplier)
    {
        $model = $this->isNumeric($supplier)
            ? $this->suppliers()->getRelated()->newQuery()->find($supplier)
            : $supplier;

        if ($this->isModel($model)) {
            return $model;
        }

        $message = Lang::get('inventory::exceptions.InvalidSupplierException', [
            'supplier' => $supplier,
        ]);

        throw new InvalidSupplierException($message);
    }

    /**
     * Removes the specified supplier from the current inventory item.
     *
     * @param  Model|int|string  $supplier
     * @return bool
     *
     * @throws InvalidSupplierException
     */
    public function removeSupplier($supplier)
    {
        $supplier = $this->getSupplier($supplier);

        return $this->processSupplierDetach($supplier);
    }

    /**
     * Retrieves a supplier from the specified variable.
     *
     * @param  Model|int|string  $supplier
     * @return Model
     *
     * @throws InvalidSupplierException
     */
    public function getSupplier($supplier)
    {
        $model = $this->isNumeric($supplier) ? $this->getSupplierById($supplier) : $supplier;

        if ($this->isModel($model)) {
            return $model;
        }

        $message = Lang::get('inventory::exceptions.InvalidSupplierException', [
            'supplier' => $supplier,
        ]);

        throw new InvalidSupplierException($message);
    }

    /**
     * Sets the item's SKU code for the given supplier.
     *
     * @param  Supplier|int|string  $supplier  a model, an id, or a supplier code
     * @param  string  $sku
     * @return void
     *
     * @throws InvalidSupplierException
     */
    public function addSupplierSKU($supplier, $sku)
    {
        $supplierModel = $this->resolveSupplier($supplier);

        $this->supplierSKUs()->updateOrCreate(['supplier_id' => $supplierModel->id], ['supplier_id' => $supplierModel->id, 'supplier_sku' => $sku]);
    }

    /**
     * Retrieves the sku code corresponding to this inventory item
     * for the given supplier, or null when the supplier has no sku code
     *
     * @param  Supplier|int|string  $supplier  a model, an id, or a supplier code
     * @return string|null
     *
     * @throws InvalidSupplierException
     */
    public function getSupplierSKU($supplier)
    {
        $supplierModel = $this->resolveSupplier($supplier);
        $sku = $this->supplierSKUs->where('supplier_id', $supplierModel->id)->first();

        if (is_null($sku)) {
            throw new InvalidSupplierException('Item does not have supplier '.$supplierModel->id);
        }

        return $sku->supplier_sku;
    }

    /**
     * Sets the item's SKU code for the given supplier
     * and returns the SKU record.
     *
     * @param  Supplier|int|string  $supplier  a model, an id, or a supplier code
     * @param  string  $sku
     * @return Model
     *
     * @throws InvalidSupplierException
     */
    public function updateSupplierSKU($supplier, $sku)
    {
        $supplierModel = $this->resolveSupplier($supplier);

        $skuModel = $this->supplierSKUs()->updateOrCreate(
            ['supplier_id' => $supplierModel->id],
            [
                'supplier_id' => $supplierModel->id,
                'supplier_sku' => $sku,
            ]
        );

        return $skuModel;
    }

    /**
     * Resolves the supplier model based on a supplier id
     * or just returns the model
     *
     * @param  Supplier|int|string  $supplier
     * @return Supplier
     *
     * @throws InvalidSupplierException
     */
    private function resolveSupplier($supplier)
    {
        $s = null;
        if ($this->isNumeric($supplier)) {
            $s = $this->getSupplierById($supplier);
        } elseif ($this->isModel($supplier)) {
            $s = $supplier;
        } elseif (is_string($supplier)) {
            $s = $this->suppliers->where('code', $supplier)->first();
        }

        if (is_null($s)) {
            $message = 'Supplier not found when attempting to resolve '.$supplier;

            throw new InvalidSupplierException($message);
        }

        return $s;
    }

    /**
     * Processes updating the specified SKU
     * record with the specified code.
     *
     * @param  string  $code
     * @return mixed|bool
     */
    private function processSkuUpdate(Model $sku, $code)
    {
        return $this->dbTransaction(fn () => $sku->update(compact('code'))) ? $sku : false;
    }

    /**
     * Processes attaching a supplier to an inventory item.
     *
     *
     * @return bool
     */
    private function processSupplierAttach(Model $supplier)
    {
        $this->dbStartTransaction();

        try {
            $this->suppliers()->attach($supplier);

            $this->dbCommitTransaction();

            $this->fireEvent('inventory.supplier.attached', [
                'item' => $this,
                'supplier' => $supplier,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->dbRollbackTransaction();
        }

        return false;
    }

    /**
     * Processes detaching a supplier.
     *
     *
     * @return bool
     */
    private function processSupplierDetach(Model $supplier)
    {
        $this->dbStartTransaction();

        try {
            $this->suppliers()->detach($supplier);

            $this->dbCommitTransaction();

            $this->fireEvent('inventory.supplier.detached', [
                'item' => $this,
                'supplier' => $supplier,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->dbRollbackTransaction();
        }

        return false;
    }

    /**
     * Returns a supplier by the specified ID.
     *
     * @param  int|float|string  $id  anything is_numeric() accepts
     * @return Supplier|null
     */
    private function getSupplierById($id)
    {
        return $this->suppliers()->find($id);
    }

    /**
     * Returns the configuration option for the
     * enablement of automatic SKU generation.
     *
     * @return mixed
     */
    private function skusEnabled()
    {
        return Config::get('inventory'.InventoryServiceProvider::$packageConfigSeparator.'skus_enabled', false);
    }
}
