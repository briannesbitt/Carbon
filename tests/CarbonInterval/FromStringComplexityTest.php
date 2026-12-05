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
use PHPUnit\Framework\Attributes\Group;
use Tests\AbstractTestCase;

/**
 * CarbonInterval::fromString() must stay linear in the number of parts of the
 * input string, so that a long user-supplied duration cannot pin a worker.
 */
class FromStringComplexityTest extends AbstractTestCase
{
    #[Group('performance')]
    public function testFromStringIsLinearInTheNumberOfParts(): void
    {
        // 80 000 parts, about 240 KiB. Takes ~4 s on 3.15.1 (quadratic),
        // a few tens of milliseconds once the loop no longer re-indexes the parts.
        $parts = 80_000;
        $definition = str_repeat('1s ', $parts);

        $start = microtime(true);
        $interval = CarbonInterval::fromString($definition);
        $elapsed = microtime(true) - $start;

        $this->assertSame((float) $parts, $interval->totalSeconds);
        $this->assertLessThan(
            1.0,
            $elapsed,
            \sprintf('fromString() took %.2f s for %d parts, the loop is super-linear.', $elapsed, $parts),
        );
    }

    #[Group('performance')]
    public function testParseFromLocaleIsLinearInTheNumberOfParts(): void
    {
        $parts = 80_000;
        $definition = str_repeat('1s ', $parts);

        $start = microtime(true);
        $interval = CarbonInterval::parseFromLocale($definition, 'en');
        $elapsed = microtime(true) - $start;

        $this->assertSame((float) $parts, $interval->totalSeconds);
        $this->assertLessThan(
            1.0,
            $elapsed,
            \sprintf('parseFromLocale() took %.2f s for %d parts, the loop is super-linear.', $elapsed, $parts),
        );
    }

    public function testFromStringStillExpandsFractionsAppendedWhileLooping(): void
    {
        // Fractions are pushed back on the list of parts while it is being consumed,
        // the rewritten loop must still visit them.
        $interval = CarbonInterval::fromString('1.5d 2.5h 0.5w');

        $this->assertSame(1 + 3, $interval->d);
        $this->assertSame(12 + 2 + 12, $interval->h);
        $this->assertSame(30, $interval->i);
    }

    public function testFromStringStillRejectsAnInvalidUnitAfterManyValidParts(): void
    {
        $this->expectExceptionObject(new InvalidIntervalException(
            'Invalid part 1x in definition '.str_repeat('1s ', 10).'1x',
        ));

        CarbonInterval::fromString(str_repeat('1s ', 10).'1x');
    }
}
