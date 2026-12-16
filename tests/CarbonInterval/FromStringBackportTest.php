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

namespace Tests\CarbonInterval;

use Carbon\CarbonInterval;
use Carbon\Exceptions\InvalidIntervalException;
use Tests\AbstractTestCase;

class FromStringBackportTest extends AbstractTestCase
{
    public function testFromStringAccumulatesRepeatedParts()
    {
        $interval = CarbonInterval::fromString(str_repeat('1s ', 256));

        $this->assertSame(256, $interval->totalSeconds);
    }

    public function testParseFromLocaleAccumulatesRepeatedParts()
    {
        $interval = CarbonInterval::parseFromLocale(str_repeat('1 seconde ', 256), 'fr');

        $this->assertSame(256, $interval->totalSeconds);
    }

    public function testFromStringStillExpandsFractionsAppendedWhileLooping()
    {
        // Fractions are pushed back on the list of parts while it is being consumed,
        // the rewritten loop must still visit them.
        $interval = CarbonInterval::fromString('1.5d 2.5h 0.5w');

        $this->assertSame(1 + 3, $interval->d);
        $this->assertSame(12 + 2 + 12, $interval->h);
        $this->assertSame(30, $interval->i);
    }

    public function testFromStringStillRejectsAnInvalidUnitAfterManyValidParts()
    {
        $definition = str_repeat('1s ', 10).'1x';

        $this->expectException(InvalidIntervalException::class);
        $this->expectExceptionMessage('Invalid part 1x in definition '.$definition);

        CarbonInterval::fromString($definition);
    }
}
