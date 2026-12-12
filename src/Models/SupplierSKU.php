<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
     * @return BelongsToMany<Inventory, $this>
     */
    public function items()
    {
        return $this->belongsToMany(Inventory::class, 'inventory_suppliers', 'supplier_id')->withTimestamps();
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'inventory_suppliers', 'supplier_id');
    }
}
