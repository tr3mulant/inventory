<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class CustomAttributeValue.
 */
class CustomAttributeValue extends BaseModel
{
    protected $table = 'custom_attribute_values';

    public $timestamps = false;

    protected $fillable = [
        'inventory_id',
        'custom_attribute_id',
        'string_val',
        'num_val',
        'date_val',
    ];

    /**
     * The belongsTo inventory relationship.
     *
     * @return BelongsTo<Inventory, $this>
     */
    public function inventories()
    {
        return $this->belongsTo(Inventory::class, 'inventory_id');
    }

    /**
     * The belongsTo custom attribute relationship.
     *
     * @return BelongsTo<CustomAttribute, $this>
     */
    public function customAttribute()
    {
        return $this->belongsTo(CustomAttribute::class);
    }
}
