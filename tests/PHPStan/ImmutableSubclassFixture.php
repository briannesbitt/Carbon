<?php

declare(strict_types=1);

/**
 * This file is part of the Carbon package.
 *
 * (c) Brian Nesbitt <brian@nesbot.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Tests\PHPStan;

use Carbon\CarbonImmutable;

class ImmutableSubclassFixture extends CarbonImmutable
{
    public function testAddUnitKeepsSubclass(): self
    {
        return $this->addYears(1);
    }

    public function testSubUnitKeepsSubclass(): self
    {
        return $this->subMonths(1);
    }

    public function testSetUnitKeepsSubclass(): self
    {
        return $this->year(2027);
    }

    public function testRoundUnitKeepsSubclass(): self
    {
        return $this->roundMinute();
    }
}
