<?php

namespace Stevebauman\Inventory\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class CiGateTest extends TestCase
{
    public function test_fails_on_purpose(): void
    {
        $this->fail('Deliberate failure to verify ci-passed blocks merging (#18). Do not merge.');
    }
}
