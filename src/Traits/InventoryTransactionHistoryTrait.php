<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait InventoryTransactionHistoryTrait.
 *
 * @phpstan-require-extends Model
 */
trait InventoryTransactionHistoryTrait
{
    /*
     * Provides user identification to the model
     */
    use UserIdentificationTrait;

    /**
     * Make sure we try and assign the current user if enabled.
     *
     * @return void
     */
    public static function bootInventoryTransactionHistoryTrait()
    {
        static::creating(function (self $model) {
            $model->created_by = static::getCurrentUserId();
        });
    }

    /**
     * The belongsTo stock relationship.
     *
     * @return BelongsTo
     */
    abstract public function transaction();
}
