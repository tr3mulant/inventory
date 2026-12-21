<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierSKU extends BaseModel
{
    protected $table = 'inventory_suppliers';

    protected $fillable = [
        'supplier_sku',
    ];

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function item()
    {
        return $this->belongsTo(Inventory::class, 'inventory_id');
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
}
