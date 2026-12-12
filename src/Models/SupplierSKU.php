<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SupplierSKU extends BaseModel
{
    protected $table = 'inventory_suppliers';

    protected $fillable = [
        'supplier_sku',
    ];

    /**
     * The belongsToMany items relationship.
     *
     * @return BelongsToMany
     */
    public function items()
    {
        return $this->belongsToMany(Inventory::class, 'inventory_suppliers', 'supplier_id')->withTimestamps();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'inventory_suppliers', 'supplier_id');
    }
}
