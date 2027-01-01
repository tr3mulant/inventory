## Updates

### Updating from 4.x to 5.0

5.0 renames the package to `tr3mulant/inventory` and supports Laravel 13 only. The `Stevebauman\Inventory` namespace
and the database schema are unchanged, so no migration is needed.

- Change the require line in your `composer.json` to `"tr3mulant/inventory": "^5.0"`. The VCS repository URL
  (`https://github.com/tr3mulant/inventory`) stays the same.
- `Category` and `Location` no longer extend `Baum\Node`. The baum nested set API (`getDescendantsAndSelf()`,
  `makeChildOf()` and the rest) is gone. The `parent_id`, `lft`, `rgt` and `depth` columns stay in the schema, unused.
- The `renderNode()` helper has been deleted.
- Replace `Baum\Extensions\Eloquent\Collection` with `Illuminate\Database\Eloquent\Collection`.
- Laravel 9–12 and PHP 8.0–8.2 are no longer supported. 5.0 requires Laravel 13 and PHP 8.3–8.5.
- A location id that matches no `Location` row now throws `InvalidLocationException`. `getStockFromLocation()` and
  `moveTo()` used to raise a PHP `Error`/`TypeError` instead, and `getLocation()` returned `null`. The exception
  message for a missing id now includes the id (`Location 42 is invalid`, not `Location  is invalid`).
- `Inventory::findBySku($sku)` works. It returns the item whose `sku` column matches, or `false` when none does. It used
  to throw `BadMethodCallException` because it called a `sku()` relation that no longer exists.
- `getCustomAttribute($attr)` only returns attributes attached to the item. Given the id of an attribute attached to a
  different item, it returns `false`, and `hasCustomAttribute()` returns `false`. It used to return the other item's
  attribute, so `setCustomAttributeDefault()` and `removeCustomAttributeDefault()` could change a default the item
  didn't own.
- `setCustomAttributeDefault()` and `removeCustomAttributeDefault()` throw `InvalidCustomAttributeException` for an
  attribute the item doesn't have. They used to raise a PHP `Error`.
- `getSupplierSKU($supplier)` throws `InvalidSupplierException` when given a `Supplier` model the item doesn't have,
  as it already did for an id or a code. It used to raise an `ErrorException`.
- `InventoryStockMovement::rollback()` throws `StockNotFoundException` for a movement that has no stock. It used to
  raise a PHP `Error`.
- A recursive rollback (`rollback($movement, true)`, `rollbackMovement($movement, true)` and
  `InventoryStockMovement::rollback(true)`) returns an array with one entry per movement rolled back, newest first.
  Each entry is the stock. It used to return only the last movement's result.
- A recursive rollback runs in one database transaction and applies fully or not at all. If one movement's rollback
  fails, nothing is written, no `inventory.stock.rollback` event fires, the stock model is put back as it was and the
  call returns `false`. On success the events fire, once per movement, after the whole rollback has committed, so the
  stock they carry is in its final state each time. It used to carry on past a failed movement and leave the stock
  partly rolled back.
- Every `inventory.*` event fires only after the database has kept the write it reports. With no transaction open, it
  fires before the method returns, as before. Inside your own `DB::transaction()` or `DB::beginTransaction()`, it now
  fires when your outermost transaction commits, and never fires if that transaction rolls back. It used to fire at
  once, so listeners ran for writes that were later rolled back. A method that makes several writes, such as
  `$transaction->returned()`, fires all of its events when its last write commits, and none if any write fails. An
  event that waits for a commit passes the model as it is at that commit, not as it was when the write was made: after
  `$stock->put()` then `$stock->take()` on one stock inside your transaction, both listeners see the stock after the
  take. A transaction open on another connection holds the events back too, and drops them if it rolls back.
- A listener of an `inventory.*` event that throws an `\Exception` no longer rolls anything back, because the write has
  committed by the time it runs. With no transaction open, the write was kept and what the caller sees is as before:
  the stock, transaction and supplier methods return `false`, and the bundle, assembly and recursive `rollback()`
  methods let the exception through. Inside your own transaction, the method returns its normal result and the
  exception is thrown from your commit, after the data has been committed. In both cases the events queued after the
  failing one do not fire. Do not read a `false` return as "nothing was written" when a listener can throw.
- `inventory.stock.rollback` passes the movement that was rolled back as a second argument, after the stock.
- `addBundleItem()` returns the item when the component is already in the bundle and its quantity is increased. It
  used to return `false`, though the quantity was updated. The events it fires are unchanged:
  `inventory.bundle.component-updated`, not `inventory.bundle.component-added`. If you define your own `bundles()`
  relation, it must select the pivot quantity with `->withPivot(['quantity'])`, as the package's `Inventory` model
  does. Without it, adding a component that is already in the bundle replaces its quantity instead of increasing it.
  That call used to throw `UniqueConstraintViolationException`.
- `addBundleItems()` counts every component it adds or increases. It used to leave out components that were already in
  the bundle, so adding the same component four times returned 1, not 4.
- On MySQL, `updateBundleItem()` and `updateAssemblyItem()` return the item and fire
  `inventory.bundle.component-updated` or `inventory.assembly.part-updated` when the component or part already holds
  the quantity and extra attributes they are given. They used to return `false` and fire nothing when the update
  changed no column, which needs the call to land in the same second as the row's `updated_at`. `addBundleItem()` with
  a quantity of 0 for a component already in the bundle, `addBundleItems()`, `updateBundleItems()` and
  `updateAssemblyItems()` follow: they return the item or count it. Other databases already behaved this way. A
  component or part that is not in the bundle or assembly still returns `false` and fires nothing.
- `SupplierSKU::supplier()` works: `$sku->supplier` is the SKU's supplier. It used to return `null`.
- `SupplierSKU::items()` has been removed. It never returned the SKU's item. Use the new `SupplierSKU::item()`:
  `$sku->item` is the SKU's inventory item.
- A `reasons.transactions.*` translation that is overridden with an array is ignored, and the stock movement gets the
  default `reasons.change` reason. The transaction used to fail to save and record no movement.
- `putToLocation()` and `addToLocation()` record the reason and cost when given an array of locations. They used to
  drop both, so each movement got the default reason and a cost of 0. Each location's movement gets the full cost as
  passed, not a share of it: pass a whole-shipment cost with an array and every location's movement records that cost.
- `addSupplier($id)` and `addSuppliers([$id])` attach the supplier with that id. They used to throw
  `InvalidSupplierException` for any supplier not already attached to the item.
- `addSuppliers()` attaches nothing when one of the suppliers it is given is invalid. It used to attach the suppliers
  listed before the invalid one, then throw.
- `getSupplier()` and `removeSupplier()` throw `InvalidSupplierException` for a numeric id that matches none of the
  item's suppliers, and `addSupplier()` for one that matches no supplier. `getMovement()`, `rollbackMovement()` and
  `rollback($movement)` throw `InvalidMovementException` for a numeric id that matches no movement on the stock. Both
  used to fail with a `TypeError`.
- A model class name is no longer accepted where a model is expected. `getLocation('App\Models\Location')` throws
  `InvalidLocationException`, and the same string throws `InvalidSupplierException`, `InvalidItemException` or
  `InvalidMovementException` from `getSupplier()`, `getItem()` or `getMovement()`. Each used to return the string, and
  the caller then failed with an `Error`.
- A custom attribute value or default that is not a string or a number, such as an array, throws
  `InvalidCustomAttributeException` when the attribute is a number or a date. It used to fail with a `TypeError` or an
  "Array to string conversion" warning.
- `getCachedAssemblyItems()` and `getCachedBundleItems()` return `false` when the cache entry is not a collection.
  They used to return whatever the entry held.
- An item is compared with its parts and components by key with `==`, not after a cast to `int`. Items with
  non-numeric keys, such as UUIDs, used to be rejected as "an assembly of itself" whenever they were added to another
  item.
- `getCurrentUserId()` throws `NoUserLoggedInException` when the auth identifier is not an int, a string or null. It
  used to return the identifier.
- The built-in `createStockOnLocation()` throws `StockAlreadyExistsException` whenever `getStockFromLocation()` returns
  without throwing. If you override `getStockFromLocation()` to return `false` or `null` for a missing stock,
  `createStockOnLocation()` used to return `false`; throw `StockNotFoundException` from the override.
- Stock movements and transaction histories record a placeholder when the value before an update has the wrong type,
  such as `null` or the result of a custom cast. A stock quantity that is not numeric is recorded as `0`, a
  transaction quantity that is not numeric as `null`, and a transaction state that is not a string as `''`. Each used
  to record the value as it was.
- `take()`, `put()` and `updateQuantity()` on a saved stock lock its row and work from the stored quantity, not the
  one loaded on the model. A model loaded before another write no longer overwrites that write, `take()` throws
  `NotEnoughStockException` when the stored quantity is too low, and `updateQuantity()` compares its target with the
  stored quantity. The model's `quantity` is replaced by the stored one, so an unsaved `quantity` set by hand is
  discarded. Other unsaved attributes are kept. A call that changes nothing now runs one transaction for the read.
  `updateQuantity()` writes the quantity itself and no longer calls `take()` or `put()`, so a model that overrides
  those two must override `updateQuantity()` as well. A transaction method that takes stock, such as `sold()` or
  `reserved()`, throws `NotEnoughStockException` when the stored quantity is too low, even if the stock it loaded
  had enough.
- `reserved($quantity, true)` creates the back order when the stock is too low. It used to throw
  `InvalidTransactionStateException`.
- A write opens its transaction on the connection of the model that makes it. It used to open it on the default
  connection, so a model on another connection wrote outside any transaction, and two writes at once could lose one.
  One transaction covers one connection: when the models of one write sit on different connections, such as a stock on
  one and its movements on another, the write is not atomic across them. One such layout loses a rollback it had: with
  the stock on the default connection and the inventory transaction on another, a stock change used to roll back when
  the inventory transaction failed to save, and now stays.
- `addBundleItem()`, `updateBundleItem()`, `addAssemblyItem()` and `updateAssemblyItem()` throw
  `InvalidQuantityException` when `$extra` has a `quantity` key, whatever its value, and so do the plural methods that
  call them. The key used to replace the `$quantity` argument without being validated. Pass the quantity as
  `$quantity`; `$extra` still fills every other pivot column.
- Docblock types are narrower, which your static analysis may report: `getStockFromLocation()` and `getStockRecord()`
  return `InventoryStock`, `getLocation()` and `getSupplier()` return `Model`, `getMovement()` returns
  `InventoryStockMovement`, `getLastMovement()` returns `InventoryStockMovement|false`, `getCustomAttributeValueObj()`
  returns `CustomAttributeValue|null`, and the supplier SKU methods take `Supplier|int|string`.
- Static analysis (PHPStan) now reports an error when a class that does not extend `Illuminate\Database\Eloquent\Model`
  uses one of these traits: `AssemblyTrait`, `BundleTrait`, `CustomAttributeTrait`, `DatabaseTransactionTrait`,
  `InventoryStockMovementTrait`, `InventoryStockTrait`, `InventoryTrait`, `InventoryTransactionHistoryTrait`,
  `InventoryTransactionTrait`, `InventoryVariantTrait` and `SupplierTrait`. Runtime behavior is unchanged.

### Updating from 1.0.* to 1.1.*

1.1.* brings automatic SKU generation for better item management. This adds some new functions, traits, and a new database table.
<b>Nothing</b> has been removed.

You will need to republish the configuration files for any upgrade path to enable SKU generation.

Once you have run the migrations with one of the paths shown below, you will have to create the 
new `InventorySku` model shown in the <a href="INSTALLATION.md#i-want-to-customize-my-models">I need to customize my models</a>
installation if you have created your own models.

Once you have done that, you will need to add the `sku()` relationship method on your `Inventory` model:

    public function sku()
    {
        return $this->hasOne('InventorySku', 'inventory_id', 'id');
    }
    
Now you're all set for the migrations.

#### I did not customize my migrations
If you have <b>not</b> modified the migrations and installed inventory from the supplied command, all you need to run is:

    php artisan inventory:run-migrations
    
This will run the new migration.

#### I customized my migrations
If you <b>have</b> modified the migrations and ran them yourself, you will have to republish the migrations using:

##### Laravel 4:

    php artisan migrate:publish --package="stevebauman/inventory"

##### Laravel 5:

    php artisan vendor:publish

Don't worry, laravel won't overwrite migrations that already exist, and then run:

    php artisan migrate
    
This will run the new available migration.

### Updating from 1.1.* to 1.2.*

1.2.* combines the the `prefix` and `code` column on the `inventory_skus` table. This allows for easier searching and
maintainability. <b>Nothing</b> has been removed besides the `prefix` column on the included migration.

A new configuration option named `sku_separator` is now included. This means you can now choose what separates the prefix
from the code. For example, a `sku_separator` with a hyphen (-) inserted, the SKU generated might look like this:

    DRI-00001

Due to the removal of the database column, all you should need to do is remove the `prefix` column from the `inventory_skus`
database table. However this means you'll need to regenerate all of your SKU's unfortunately. You can perform this by looping
through your inventory items and using the method `regenerateSku()`:

    $items = Inventory::all();
    
    foreach($items as $item)
    {
        $item->regenerateSku();
    }

### Updating from 1.2.* to 1.3.*

1.3.* brings inventory suppliers. This is a basic informational upgrade, meaning all this update brings is <em>more</em>
information to your inventory.

If you're using the prebuilt models, you won't have to do anything besides run the new migration using the command:

    php artisan inventory:run-migrations
    
However if you're using custom models, you will have to create a new model named `Supplier` with the information supplied
in the install process, as well as add the new relationship method to your Inventory model below:

    public function suppliers()
    {
        return $this->belongsToMany('Supplier', 'inventory_suppliers', 'inventory_id')->withTimestamps();
    }

If you're using custom migrations you will need to re-publish the inventory migrations using:

##### Laravel 4:

    php artisan migrate:publish --package="stevebauman/inventory"

##### Laravel 5:

    php artisan vendor:publish
   
Then run the migration using:

    php artisan migrate

### Updating from 1.3.* to 1.4.*

1.4.* beings inventory transactions. This offers a large amount of useful functionality for managing your inventory
effectively.

If you're using the prebuilt models, you won't have to do anything besides run the new migration using the command:

    php artisan inventory:run-migrations
   
However if you've created/customized your own models, you'll have to follow the installation process and create the new `InventoryTransaction`
and `InventoryTransactionHistory` models shown <a href="INSTALLATION.md#i-want-to-customize-my-models">here</a>.

Then, if you haven't customized the database tables you'll have to run the migrations using:

    php artisan inventory:run-migrations
    
If you have customized the included migrations, you'll have to publish the new ones using:

##### Laravel 4:

    php artisan migrate:publish --package="stevebauman/inventory"

##### Laravel 5:

    php artisan vendor:publish
    
Then run the migration using:

    php artisan migrate
    
On your `InventoryStock` model, you'll have to add another `hasMany` relationship named `transactions()` shown here:

    public function transactions()
    {
        return $this->hasMany('InventoryTransaction', 'stock_id', 'id');
    }

Now you're good to go to use the new update!

### Updating from 1.4.* to 1.5.*

No migrations were added to this release, you can jump to `1.5.*` with no issues.

However, the exception `Stevebauman\Inventory\Exceptions\StockIsSufficientException` has been removed.

It is no longer thrown when there is enough stock for a back-order. Simply remove it from your
try/catch statement.

### Updating from 1.5.* to 1.6.*

A new migration and trait was added to this release. This migration adds the column `parent_id` to your `inventories` database
table. When rolled back, it will remove the `parent_id` column. The column `parent_id` is defaulted to null, so this migration
is completely non-destructive.

Follow standard update migration procedure:

##### Laravel 4:

    php artisan migrate:publish --package="stevebauman/inventory"

##### Laravel 5:

    php artisan vendor:publish
    
Then run the migration using:

    php artisan migrate

If you're using your own models, be sure to insert the new trait on your `Inventory` model:
    
    use Stevebauman\Inventory\Traits\InventoryVariantTrait;
    
    class Inventory extends Eloquent {
        use InventoryVariantTrait;
    }

If you're using the built in models, it's already included.

### Updating from 1.6.* to 1.7.*

In update `1.7`, assembly functionality has been added. This update comes with 2 new migrations, and a new trait.

The new trait added is named `Stevebauman\Inventory\Traits\AssemblyTrait`. This trait will need to be inserted into
your `Inventory` model if you wish to use the assembly functionality.

The first migration adds the column `is_assembly (bool)` to your `inventories` table. It is defaulted to `false`.

The second migration, adds the database pivot table `inventory_assemblies`. Be sure to modify this schema if you require
extra pivot table attributes, or would prefer not to have timestamps included on the pivot table.

These migrations are non-destructive, so follow the standard update procedure:

##### Laravel 4:

    php artisan migrate:publish --package="stevebauman/inventory"

##### Laravel 5:

    php artisan vendor:publish
    
Then run the migration using:

    php artisan migrate
    
Once you've ran the migrations, insert the new Assembly trait into your inventory model:

    use Stevebauman\Inventory\Traits\AssemblyTrait;
    use Stevebauman\Inventory\Traits\InventoryVariantTrait;
    use Stevebauman\Inventory\Traits\InventoryTrait;
    
    class Inventory extends Eloquent
    {
        use InventoryTrait;
        use InventoryVariantTrait;
        use AssemblyTrait;

And add the new `assemblies()` belongsToMany relationship:

    public function assemblies()
    {
        return $this->belongsToMany($this, 'inventory_assemblies', 'inventory_id', 'part_id')->withPivot(['quantity'])->withTimestamps();
    }

You're all set!
