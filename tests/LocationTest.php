<?php

namespace Stevebauman\Inventory\Tests;

use Stevebauman\Inventory\Models\Location;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Location Test
 */
#[CoversClass(Location::class)]
class LocationTest extends FunctionalTestCase
{
    public function testBelongsToIsSaved()
    {
        $location = Location::create([
            'name' => 'Warehouse',
            'code' => 'WH',
            'address_1' => '111 Fake St.',
            'city' => 'Bellingham',
            'state_province' => 'WA',
            'postal_code' => '98226',
            'country' => 'USA',
            'belongs_to' => 'Main',
        ]);

        $this->assertEquals('Main', $location->fresh()->belongs_to);
    }
}
