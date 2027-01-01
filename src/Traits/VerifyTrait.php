<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Stevebauman\Inventory\Exceptions\InvalidQuantityException;

/**
 * Trait VerifyTrait.
 */
trait VerifyTrait
{
    /**
     * Returns true if the specified quantity is valid, throws
     * InvalidQuantityException otherwise.
     *
     * @param  int|float|string  $quantity
     * @return bool
     *
     * @throws InvalidQuantityException
     */
    public function isValidQuantity($quantity)
    {
        if ($this->isPositive($quantity)) {
            return true;
        }

        $message = Lang::get('inventory::exceptions.InvalidQuantityException', [
            'quantity' => $quantity,
        ]);

        throw new InvalidQuantityException($message);
    }

    /**
     * Throws InvalidQuantityException when the extra pivot attributes hold a
     * quantity, which would replace the validated quantity argument.
     *
     * @param  array<string, mixed>  $extra
     *
     * @throws InvalidQuantityException
     */
    private function rejectQuantityInExtra(array $extra): void
    {
        if (array_key_exists('quantity', $extra)) {
            throw new InvalidQuantityException(Lang::get('inventory::exceptions.QuantityInExtra'));
        }
    }

    /**
     * Returns true/false if the number specified is numeric.
     *
     * @param  mixed  $number
     * @return bool
     *
     * @phpstan-assert-if-true int|float|numeric-string $number
     */
    private function isNumeric($number)
    {
        return is_numeric($number) ? true : false;
    }

    /**
     * Returns true or false if the number inserted is positive.
     *
     * @param  int|float|string  $number
     * @return bool
     */
    private function isPositive($number)
    {
        if ($this->isNumeric($number)) {
            return $number >= 0 ? true : false;
        }

        return false;
    }

    /**
     * Returns true/false if the specified model is a subclass
     * of the Eloquent Model.
     *
     * @param  mixed  $model
     * @return bool
     *
     * @phpstan-assert-if-true Model $model
     */
    private function isModel($model)
    {
        return $model instanceof Model;
    }
}
