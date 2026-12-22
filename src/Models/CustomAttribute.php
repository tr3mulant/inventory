<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Class CustomAttribute.
 *
 * @property string|int|float|\DateTimeInterface|null $default_value Stored as a string; a date is formatted when the model is saved.
 * @property-read Pivot $values Set when the attribute is loaded through Inventory::customAttributes().
 */
class CustomAttribute extends BaseModel
{
    protected $table = 'custom_attributes';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'display_name',
        'value_type',
        'reserved',
        'required',
        'rule',
        'rule_desc',
        'display_type',
        'has_default',
        'default_value',
    ];

    /**
     * The belongsToMany inventories relationship.
     *
     * @return BelongsToMany<Inventory, $this, Pivot, 'values'>
     */
    public function inventories()
    {
        return $this->belongsToMany(Inventory::class, 'custom_attribute_values', 'custom_attribute_id', 'inventory_id')
            ->withPivot('string_val', 'num_val', 'date_val')
            ->as('values')
            // ->using(CustomAttributeValue::class)
            ->withTimestamps();
    }

    /**
     * The hasMany customAttributeValues relationship.
     *
     * @return HasMany<CustomAttributeValue, $this>
     */
    public function customAttributeValues()
    {
        return $this->hasMany(CustomAttributeValue::class, 'custom_attribute_id');
    }
}
