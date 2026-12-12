<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Stevebauman\Inventory\Traits\AssemblyTrait;
use Stevebauman\Inventory\Traits\BundleTrait;
use Stevebauman\Inventory\Traits\CustomAttributeTrait;
use Stevebauman\Inventory\Traits\InventoryTrait;
use Stevebauman\Inventory\Traits\InventoryVariantTrait;

/**
 * Class Inventory.
 *
 * @property int|string|null $created_by Set from the auth identifier, which can be a string.
 * @property int|string|null $category_id
 * @property int|string $metric_id
 * @property-read object{quantity: int|null}&Pivot $pivot Set when the item is loaded through assemblies() or bundles().
 */
class Inventory extends BaseModel
{
    use AssemblyTrait;
    use BundleTrait;
    use CustomAttributeTrait;
    use InventoryTrait;
    use InventoryVariantTrait;

    protected $table = 'inventories';

    protected $fillable = [
        'created_by',
        'category_id',
        'metric_id',
        'name',
        'sku',
        'description',
        'is_parent',
        'is_bundle',
    ];

    /**
     * The hasOne category relationship.
     *
     * @return HasOne<Category, $this>
     */
    public function category()
    {
        return $this->hasOne(Category::class, 'id', 'category_id');
    }

    /**
     * The hasOne metric relationship.
     *
     * @return HasOne<Metric, $this>
     */
    public function metric()
    {
        return $this->hasOne(Metric::class, 'id', 'metric_id');
    }

    /**
     * The hasMany stocks relationship.
     *
     * @return HasMany<InventoryStock, $this>
     */
    public function stocks()
    {
        return $this->hasMany(InventoryStock::class, 'inventory_id', 'id');
    }

    /**
     * The belongsToMany suppliers relationship.
     *
     * @return BelongsToMany<Supplier, $this>
     */
    public function suppliers()
    {
        return $this->belongsToMany(Supplier::class, 'inventory_suppliers', 'inventory_id')
            ->withTimestamps();
    }

    /**
     * The hasMany supplier SKUs relationship.
     *
     * @return HasMany<SupplierSKU, $this>
     */
    public function supplierSKUs()
    {
        return $this->hasMany(SupplierSKU::class, 'inventory_id', 'id');
    }

    /**
     * The belongsToMany assemblies relationship.
     *
     * @return BelongsToMany<static, $this>
     */
    public function assemblies()
    {
        return $this->belongsToMany(static::class, 'inventory_assemblies', 'inventory_id', 'part_id')
            ->withPivot(['quantity'])
            ->withTimestamps();
    }

    /**
     * The belongsToMany bundles relationship.
     *
     * @return BelongsToMany<static, $this>
     */
    public function bundles()
    {
        return $this->belongsToMany(static::class, 'inventory_bundles', 'inventory_id', 'component_id')
            ->withPivot(['quantity'])
            ->withTimestamps();
    }

    /**
     * The BelongsToMany customAttributes relationship.
     *
     * @return BelongsToMany<CustomAttribute, $this, Pivot, 'values'>
     */
    public function customAttributes()
    {
        return $this->belongsToMany(CustomAttribute::class, 'custom_attribute_values', 'inventory_id', 'custom_attribute_id')
            ->withPivot('string_val', 'num_val', 'date_val')
            ->as('values')
            // ->using(CustomAttributeValues::class)
            ->withTimestamps();
    }

    /**
     * The hasMany customAttributeValues relationship.
     *
     * @return HasMany<CustomAttributeValue, $this>
     */
    public function customAttributeValues()
    {
        return $this->hasMany(CustomAttributeValue::class, 'inventory_id');
    }
}
