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
use Carbon\Exceptions\ParseErrorException;
use Tests\AbstractTestCase;

class CreateFromFormatBackportTest extends AbstractTestCase
{
    public function testCreateFromFormatAccumulatesRepeatedUnits()
    {
        $interval = CarbonInterval::createFromFormat(str_repeat('H-', 256), str_repeat('1-', 256));

        $this->assertSame(256, $interval->h);
    }

    public function testCreateFromFormatHandlesLongMatchingLiterals()
    {
        $interval = CarbonInterval::createFromFormat(str_repeat('-', 4096).'i', str_repeat('-', 4096).'5');

        $this->assertSame(5, $interval->i);
    }

    public function testCreateFromFormatReadsSignedAndMultibyteInputs()
    {
        $interval = CarbonInterval::createFromFormat('éd—H', 'é-5—12');

        $this->assertSame(-5, $interval->d);
        $this->assertSame(12, $interval->h);
    }

    public function testCreateFromFormatWithEmptyFormat()
    {
        $this->assertSame(0, CarbonInterval::createFromFormat('', '')->totalSeconds);

        $this->expectException(ParseErrorException::class);
        $this->expectExceptionMessage("Format expected end of string but get 'a'");

        CarbonInterval::createFromFormat('', 'a');
    }

    public function testCreateFromFormatDoesNotAcceptNonAsciiDigits()
    {
        $this->expectException(ParseErrorException::class);
        $this->expectExceptionMessage("Format expected number but get '３'");

        CarbonInterval::createFromFormat('H', '３');
    }

    public function testCreateFromFormatReportsTheRemainingString()
    {
        $this->expectException(ParseErrorException::class);
        $this->expectExceptionMessage("Format expected end of string but get 'é and more'");

        CarbonInterval::createFromFormat('H:i', '1:30é and more');
    }
}
