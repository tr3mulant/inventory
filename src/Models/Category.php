<?php

namespace Stevebauman\Inventory\Models;

use Stevebauman\Inventory\Traits\CategoryTrait;

/**
 * Class Category.
 */
class Category extends BaseModel
{
    use CategoryTrait;

    protected $table = 'categories';

    protected $fillable = [
        'name',
        'belongs_to',
    ];

    /**
     * The hasMany inventories relationship.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function inventories()
    {
        return $this->hasMany(Inventory::class, 'category_id', 'id');
    }
}
