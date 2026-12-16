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

namespace Tests\Carbon;

use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AbstractTestCase;

/**
 * A numeric string in scientific notation is one number for PHP (is_numeric()
 * is true and (float) gives its value). The timestamp parser must read it as
 * that value instead of adding its mantissa and exponent together.
 */
class CreateFromTimestampNumericStringTest extends AbstractTestCase
{
    public static function dataForScientificNotation(): array
    {
        return [
            ['1e5', 100000],
            ['1E5', 100000],
            ['1.5e3', 1500],
            ['-1e5', -100000],
            ['2e9', 2000000000],
        ];
    }

    #[DataProvider('dataForScientificNotation')]
    public function testCreateFromTimestampReadsScientificNotationAsOneNumber(string $input, int $expected): void
    {
        $this->assertSame($expected, Carbon::createFromTimestamp($input)->getTimestamp());
        $this->assertSame($expected, Carbon::createFromTimestampUTC($input)->getTimestamp());
    }

    #[DataProvider('dataForScientificNotation')]
    public function testParseReadsScientificNotationAsOneNumber(string $input, int $expected): void
    {
        $this->assertSame($expected, Carbon::parse($input)->getTimestamp());
        $this->assertSame($expected, Carbon::parse('@'.$input)->getTimestamp());
    }

    public function testCreateFromTimestampMsReadsScientificNotationAsOneNumber(): void
    {
        $date = Carbon::createFromTimestampMsUTC('1.5e3');

        $this->assertSame(1, $date->getTimestamp());
        $this->assertSame(500000, $date->micro);
    }

    public function testCreateFromTimestampStillSumsSeparateNumbers(): void
    {
        // Documented: "a string containing one or more numbers" are added together.
        $this->assertSame(6912, Carbon::createFromTimestamp('1234 5678')->getTimestamp());
        $this->assertSame(1234, Carbon::createFromTimestamp('1234')->getTimestamp());
        $this->assertSame(500000, Carbon::createFromTimestamp('1234.5')->micro);
    }
}
