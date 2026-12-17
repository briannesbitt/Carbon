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
use Carbon\CarbonPeriod;
use Carbon\CarbonTimeZone;
use Carbon\Exceptions\InvalidFormatException;
use Carbon\Exceptions\InvalidPeriodParameterException;
use Carbon\Exceptions\InvalidTimeZoneException;
use ErrorException;
use Tests\AbstractTestCase;

/**
 * Hostile or oversized input must be reported through the library's own
 * exception types, not through TypeError, ValueError or PHP warnings that
 * bypass the caller's error handling.
 */
class HostileInputErrorHandlingTest extends AbstractTestCase
{
    public function testCreateFromFormatReportsAnInvalidFormatOnOversizedInputWithMeridiem(): void
    {
        // Over one million characters before the meridiem: the ungreedy "^(.*)(am|pm)(.*)$"
        // reordering exhausts pcre.backtrack_limit and preg_replace() returns null.
        $time = str_repeat('a', 1_100_000).' 2020-01-01 10:00 am';

        $this->expectException(InvalidFormatException::class);

        Carbon::createFromFormat('a Y-m-d H:i', $time);
    }

    public function testCreateFromFormatStillMovesTheMeridiemAfterTheHour(): void
    {
        $date = Carbon::createFromFormat('a g:i Y-m-d', 'pm 10:30 2020-01-01');

        $this->assertSame('2020-01-01 22:30:00', $date->format('Y-m-d H:i:s'));

        $date = Carbon::createFromFormat('\a a g:i Y-m-d', 'a am 10:30 2020-01-01');

        $this->assertSame('2020-01-01 10:30:00', $date->format('Y-m-d H:i:s'));
    }

    public function testTimezoneWithNulByteIsReportedAsAnInvalidTimezone(): void
    {
        $this->expectException(InvalidTimeZoneException::class);

        CarbonTimeZone::create("UTC\0../../etc");
    }

    public function testCarbonConstructorRejectsTimezoneWithNulByteAsAnInvalidTimezone(): void
    {
        $this->expectException(InvalidTimeZoneException::class);

        new Carbon('2020-01-01', "Europe/Paris\0");
    }

    public function testOversizedIsoPeriodEndDoesNotEmitAPhpWarning(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            // Like the usual application handlers, leave @-suppressed notices alone
            // (rawParse() silences the DateTime::modify() warning of PHP < 8.3 that way).
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            try {
                CarbonPeriod::create('2020-01-01/P1D/'.str_repeat('1-', 20_000).'1');
                $this->fail('An invalid ISO 8601 period must throw.');
            } catch (InvalidPeriodParameterException|InvalidFormatException) {
                $this->addToAssertionCount(1);
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testShortIsoPeriodEndStillCompletesMissingParts(): void
    {
        $period = CarbonPeriod::create('2020-01-01/P1D/05');

        $this->assertSame('2020-01-05', $period->getEndDate()->format('Y-m-d'));
    }
}
