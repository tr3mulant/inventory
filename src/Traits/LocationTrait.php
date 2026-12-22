<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Stevebauman\Inventory\Exceptions\InvalidLocationException;
use Stevebauman\Inventory\Models\Location;

/**
 * Trait LocationTrait.
 */
trait LocationTrait
{
    /**
     * Returns a location depending on the specified argument. If an object is supplied, it is checked if it
     * is an instance of the model Location, if a numeric value is entered, it is retrieved by it's ID.
     *
     * @param  Model|int|string  $location
     * @return Model
     *
     * @throws InvalidLocationException
     */
    public function getLocation($location)
    {
        if ($this->isLocation($location)) {
            return $location;
        }

        if (is_numeric($location) && $result = Location::find($location)) {
            return $result;
        }

        $message = Lang::get('inventory::exceptions.InvalidLocationException', [
            'location' => $location,
        ]);

        throw new InvalidLocationException($message);
    }

    /**
     * Returns true or false if the specified location is an instance of a model.
     *
     * @param  mixed  $object
     * @return bool
     *
     * @phpstan-assert-if-true Model $object
     */
    private function isLocation($object)
    {
        return $object instanceof Model;
    }
}
