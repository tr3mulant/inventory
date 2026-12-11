<?php

namespace Stevebauman\Inventory\Traits;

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
     *
     *
     * @return mixed
     *
     * @throws InvalidLocationException
     */
    public function getLocation($location)
    {
        if ($this->isLocation($location)) {
            return $location;
        } elseif (is_numeric($location)) {
            try {
                $result = Location::where('id', '=', $location)->first();

                return $result;
            } catch (\Exception $e) {
                $message = Lang::get('inventory::exceptions.InvalidLocationException', [
                    'location' => $location,
                ]);

                throw new InvalidLocationException($message);
            }
        } else {
            $message = Lang::get('inventory::exceptions.InvalidLocationException', [
                'location' => $location,
            ]);

            throw new InvalidLocationException($message);
        }
    }

    /**
     * Returns true or false if the specified location is an instance of a model.
     *
     * @param  mixed  $object
     * @return bool
     */
    private function isLocation($object)
    {
        return is_subclass_of($object, 'Illuminate\Database\Eloquent\Model');
    }
}
