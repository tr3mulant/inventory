<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Location.
 */
class Location extends BaseModel
{
    protected $table = 'locations';

    protected $fillable = [
        'name',
        'code',
        'address_1',
        'address_2',
        'city',
        'state_province',
        'postal_code',
        'county',
        'district',
        'country',
        'belongs_to',
    ];

    /**
     * The hasMany stocks relationship.
     *
     * @return HasMany<InventoryStock, $this>
     */
    public function stocks()
    {
        return $this->hasMany(InventoryStock::class, 'location_id', 'id');
    }

    /**
     * The hasMany locationContacts relationship.
     *
     * @return HasMany<LocationContact, $this>
     */
    public function contacts()
    {
        return $this->hasMany(LocationContact::class, 'location_id', 'id');
    }
}
