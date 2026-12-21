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
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\Factory;
use Carbon\Translator;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use ReflectionException;
use ReflectionMethod;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tests\AbstractTestCase;
use Tests\Carbon\Fixtures\BadIsoCarbon;
use Tests\Carbon\Fixtures\MyCarbon;

class StringsTest extends AbstractTestCase
{
    public function testToStringCast()
    {
        $d = Carbon::now();
        $this->assertSame(Carbon::now()->toDateTimeString(), ''.$d);
    }

    public function testToString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu Dec 25 1975 14:15:16 GMT-0500', $d->toString());

        $fr = Carbon::create(2026, 11, 27, 10, 30, 45, 'Europe/Paris')->locale('fr');
        $this->assertSame('Fri Nov 27 2026 10:30:45 GMT+0100', $fr->toString());
        $this->assertSame('fr', $fr->locale);
        $this->assertSame('Europe/Paris', $fr->timezoneName);

        $smallYear = Carbon::create(5, 6, 7, 8, 9, 10, 'UTC');
        $this->assertSame('Tue Jun 07 0005 08:09:10 GMT+0000', $smallYear->toString());

        $negYear = Carbon::create(-75, 12, 25, 14, 15, 16, 'UTC');
        $this->assertSame('Fri Dec 25 -0075 14:15:16 GMT+0000', $negYear->toString());

        $largeYear = Carbon::create(21975, 12, 25, 14, 15, 16, 'UTC');
        $this->assertSame('Thu Dec 25 21975 14:15:16 GMT+0000', $largeYear->toString());

        $paris1850 = Carbon::create(1850, 1, 1, 12, 0, 0, 'Europe/Paris');
        $this->assertSame('Tue Jan 01 1850 12:00:00 GMT+0009', $paris1850->toString());

        $subMinuteNeg = Carbon::create(2026, 1, 15, 12, 0, 0, '-00:00:30');
        $this->assertSame('Thu Jan 15 2026 12:00:00 GMT-0000', $subMinuteNeg->toString());
    }

    public function testToStringWithCustomIsoFormatting()
    {
        $units = new class('1975-12-25 14:15:16') extends Carbon {
            public static function getIsoUnits(): array
            {
                return ['DD' => static fn (CarbonInterface $date) => 'D'.$date->day] + parent::getIsoUnits();
            }
        };
        $this->assertSame('Thu Dec D25 1975 14:15:16 GMT-0500', $units->toString());

        $format = new class('1975-12-25 14:15:16') extends Carbon {
            public function isoFormat(string $format, ?string $originalFormat = null): string
            {
                return '<'.parent::isoFormat($format, $originalFormat).'>';
            }
        };
        $this->assertSame('<Thu Dec 25 1975 14:15:16 GMT-0500>', $format->toString());

        $dayName = new class('1975-12-25 14:15:16') extends Carbon {
            public function getTranslatedShortDayName(?string $dateFormat = null): string
            {
                return 'Xxx';
            }
        };
        $this->assertSame('Xxx Dec 25 1975 14:15:16 GMT-0500', $dayName->toString());

        $monthName = new class('1975-12-25 14:15:16') extends Carbon {
            public function getTranslatedShortMonthName(?string $dateFormat = null): string
            {
                return 'Yyy';
            }
        };
        $this->assertSame('Thu Yyy 25 1975 14:15:16 GMT-0500', $monthName->toString());

        $offset = new class('1975-12-25 14:15:16') extends Carbon {
            public function getOffsetString(string $separator = ':'): string
            {
                return '+9999';
            }
        };
        $this->assertSame('Thu Dec 25 1975 14:15:16 GMT+9999', $offset->toString());

        $fullDayName = new class('1975-12-25 14:15:16') extends Carbon {
            public function getTranslatedDayName(
                ?string $context = null,
                string $keySuffix = '',
                ?string $defaultValue = null,
            ): string {
                return 'Day';
            }
        };
        $this->assertSame('Day Dec 25 1975 14:15:16 GMT-0500', $fullDayName->toString());

        $fullMonthName = new class('1975-12-25 14:15:16') extends Carbon {
            public function getTranslatedMonthName(
                ?string $context = null,
                string $keySuffix = '',
                ?string $defaultValue = null,
            ): string {
                return 'Mon';
            }
        };
        $this->assertSame('Thu Mon 25 1975 14:15:16 GMT-0500', $fullMonthName->toString());

        $avoidMutation = new class('1975-12-25 14:15:16') extends Carbon {
            public function avoidMutation(): static
            {
                return parent::avoidMutation()->addDay();
            }
        };
        $this->assertSame('Fri Dec 26 1975 14:15:16 GMT-0500', $avoidMutation->toString());

        $localeOverride = new class('1975-12-25 14:15:16') extends Carbon {
            public function locale(?string $locale = null, string ...$fallbackLocales): static|string
            {
                return $locale === null ? parent::locale() : parent::locale('fr');
            }
        };
        $this->assertSame('jeu. déc. 25 1975 14:15:16 GMT-0500', $localeOverride->toString());

        $offsetOverride = new class('1975-12-25 14:15:16') extends Carbon {
            public function getOffset(): int
            {
                return 0;
            }
        };
        $this->assertSame('Thu Dec 25 1975 14:15:16 GMT+0000', $offsetOverride->toString());

        $rawFormatOverride = new class('1975-12-25 14:15:16') extends Carbon {
            public function rawFormat(string $format): string
            {
                return $format === 'd' ? 'D'.parent::rawFormat('d') : parent::rawFormat($format);
            }
        };
        $this->assertSame('Thu Dec D25 1975 14:15:16 GMT-0500', $rawFormatOverride->toString());
    }

    public function testToStringUsesFastPathForCarbonClasses()
    {
        foreach ([Carbon::class, CarbonImmutable::class, MyCarbon::class] as $class) {
            $this->assertTrue(
                (new ReflectionMethod($class, 'hasDefaultToStringMethods'))->invoke(null),
                "$class should use the fast path of toString()",
            );
        }
    }

    public function testToISOString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T19:15:16.000000Z', $d->toISOString());
        $d = Carbon::create(21975, 12, 25, 14, 15, 16);
        $this->assertSame('+021975-12-25T19:15:16.000000Z', $d->toISOString());
        $d = Carbon::create(-75, 12, 25, 14, 15, 16);
        $this->assertStringStartsWith('-000075-', $d->toISOString());
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T14:15:16.000000-05:00', $d->toISOString(true));
        $d = Carbon::create(21975, 12, 25, 14, 15, 16);
        $this->assertSame('+021975-12-25T14:15:16.000000-05:00', $d->toISOString(true));
        $d = Carbon::create(-75, 12, 25, 14, 15, 16);
        $this->assertStringStartsWith('-000075-', $d->toISOString(true));
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T19:15:16.000000Z', $d->toJSON());
        $d = Carbon::create(21975, 12, 25, 14, 15, 16);
        $this->assertSame('+021975-12-25T19:15:16.000000Z', $d->toJSON());
        $d = Carbon::create(-75, 12, 25, 14, 15, 16);
        $this->assertStringStartsWith('-000075-', $d->toJSON());
        $d = Carbon::create(0);
        $this->assertNull($d->toISOString());
    }

    public function testToISOStringWithCustomIsoFormatting()
    {
        $units = new class('1975-12-25 14:15:16') extends Carbon {
            public static function getIsoUnits(): array
            {
                return ['DD' => static fn (CarbonInterface $date) => 'D'.$date->day] + parent::getIsoUnits();
            }
        };
        $this->assertSame('1975-12-D25T19:15:16.000000Z', $units->toISOString());
        $this->assertSame('1975-12-D25T14:15:16.000000-05:00', $units->toISOString(true));

        $format = new class('1975-12-25 14:15:16') extends Carbon {
            public function isoFormat(string $format, ?string $originalFormat = null): string
            {
                return '<'.parent::isoFormat($format, $originalFormat).'>';
            }
        };
        $this->assertSame('<1975-12-25T19:15:16.000000Z>', $format->toISOString());

        $offset = new class('1975-12-25 14:15:16') extends Carbon {
            public function getOffsetString(string $separator = ':'): string
            {
                return 'Z';
            }
        };
        $this->assertSame('1975-12-25T14:15:16.000000Z', $offset->toISOString(true));
    }

    public function testToISOStringUsesLocalYearForPadding()
    {
        $d = Carbon::create(9999, 12, 31, 23, 0, 0, 'America/Toronto');
        $this->assertSame('10000-01-01T04:00:00.000000Z', $d->toISOString());
        $this->assertSame('9999-12-31T23:00:00.000000-05:00', $d->toISOString(true));
        $this->assertSame('9999-12-31 23:00:00 America/Toronto', $d->format('Y-m-d H:i:s e'));

        $d = Carbon::create(10000, 1, 1, 0, 0, 0, '+05:45');
        $this->assertSame('+009999-12-31T18:15:00.000000Z', $d->toISOString());
        $this->assertSame('+010000-01-01T00:00:00.000000+05:45', $d->toISOString(true));

        $d = Carbon::create(1, 1, 1, 0, 0, 0, '+01:00')->toImmutable();
        $this->assertSame('0000-12-31T23:00:00.000000Z', $d->toJSON());
        $this->assertNull(Carbon::create(0, 12, 31, 23, 0, 0, '-01:00')->toJSON());
    }

    public function testToISOStringWithZeroOffset()
    {
        $d = Carbon::create(2026, 1, 2, 3, 4, 5.123456, 'Europe/London');
        $this->assertSame('2026-01-02T03:04:05.123456Z', $d->toISOString());
        $this->assertSame('2026-01-02T03:04:05.123456+00:00', $d->toISOString(true));
    }

    public function testToISOStringUsesSubclassIsValid()
    {
        $d = new class('1900-01-01', 'UTC') extends Carbon {
            public function isValid(): bool
            {
                return $this->year >= 1970;
            }
        };

        $this->assertNull($d->toJSON());
    }

    public function testToISOStringUsesFastPathForCarbonClasses()
    {
        // CarbonImmutable::setTimezone() is in CarbonImmutable.php and getOffset() comes from PHP:
        // both must still count as Carbon's own methods.
        foreach ([Carbon::class, CarbonImmutable::class, MyCarbon::class] as $class) {
            $this->assertTrue(
                (new ReflectionMethod($class, 'hasDefaultIsoStringMethods'))->invoke(null),
                "$class should use the fast path of toISOString()",
            );
        }
    }

    public function testToISOStringUsesSubclassTimezoneConversion()
    {
        $utc = new class('2026-01-02 03:04:05.123456', 'UTC') extends Carbon {
            public function utc(): static
            {
                return parent::utc()->startOfSecond();
            }
        };
        $this->assertSame('2026-01-02T03:04:05.000000Z', $utc->toISOString());

        $avoidMutation = new class('2026-01-02 03:04:05.123456', 'UTC') extends Carbon {
            public function avoidMutation(): static
            {
                return parent::avoidMutation()->startOfSecond();
            }
        };
        $this->assertSame('2026-01-02T03:04:05.000000Z', $avoidMutation->toISOString());

        $setTimezone = new class('2026-01-02 03:04:05.123456', 'UTC') extends CarbonImmutable {
            public function setTimezone(DateTimeZone|string|int $timeZone): static
            {
                return parent::setTimezone($timeZone)->startOfSecond();
            }
        };
        $this->assertSame('2026-01-02T03:04:05.000000Z', $setTimezone->toISOString());

        $getOffset = new class('2026-01-02 03:04:05.123456', 'Europe/Paris') extends Carbon {
            public function getOffset(): int
            {
                return 0;
            }
        };
        $this->assertSame('2026-01-02T02:04:05.123456Z', $getOffset->toISOString());
    }

    public function testToISOStringUsesSubclassRawFormat()
    {
        $d = new class('2026-01-02 03:04:05.123456', 'UTC') extends Carbon {
            public function rawFormat(string $format): string
            {
                return $format === 'd' ? 'D'.parent::rawFormat('d') : parent::rawFormat($format);
            }
        };

        $this->assertSame('2026-01-D02T03:04:05.123456Z', $d->toISOString());
    }

    public function testSetToStringFormatString()
    {
        Carbon::setToStringFormat('jS \o\f F, Y g:i:s a');
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('25th of December, 1975 2:15:16 pm', ''.$d);
    }

    public function testSetToStringFormatClosure()
    {
        Carbon::setToStringFormat(function (CarbonInterface $d) {
            $format = $d->year === 1976 ?
                'jS \o\f F g:i:s a' :
                'jS \o\f F, Y g:i:s a';

            return $d->format($format);
        });

        $d = Carbon::create(1976, 12, 25, 14, 15, 16);
        $this->assertSame('25th of December 2:15:16 pm', ''.$d);

        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('25th of December, 1975 2:15:16 pm', ''.$d);
    }

    public function testSetToStringFormatViaSettings()
    {
        $factory = new Factory([
            'toStringFormat' => function (CarbonInterface $d) {
                return $d->isoFormat('dddd');
            },
        ]);

        $d = $factory->create(1976, 12, 25, 14, 15, 16);
        $this->assertSame('Saturday', ''.$d);
    }

    public function testResetToStringFormat()
    {
        $d = Carbon::now();
        Carbon::setToStringFormat('123');
        Carbon::resetToStringFormat();
        $this->assertSame($d->toDateTimeString(), ''.$d);
    }

    public function testExtendedClassToString()
    {
        $d = MyCarbon::now();
        $this->assertSame($d->toDateTimeString(), ''.$d);
    }

    public function testToDateString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25', $d->toDateString());
    }

    public function testToDateTimeLocalString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16.615342);
        $this->assertSame('1975-12-25T14:15:16', $d->toDateTimeLocalString());
        $this->assertSame('1975-12-25T14:15', $d->toDateTimeLocalString('minute'));
        $this->assertSame('1975-12-25T14:15:16', $d->toDateTimeLocalString('second'));
        $this->assertSame('1975-12-25T14:15:16.615', $d->toDateTimeLocalString('millisecond'));
        $this->assertSame('1975-12-25T14:15:16.615342', $d->toDateTimeLocalString('µs'));

        $message = null;

        try {
            $d->toDateTimeLocalString('hour');
        } catch (InvalidArgumentException $exception) {
            $message = $exception->getMessage();
        }

        $this->assertSame('Precision unit expected among: minute, second, millisecond and microsecond.', $message);
    }

    public function testToFormattedDateString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Dec 25, 1975', $d->toFormattedDateString());
    }

    public function testToTimeString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('14:15:16', $d->toTimeString());
    }

    public function testToDateTimeString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25 14:15:16', $d->toDateTimeString());
    }

    public function testToDateTimeStringWithPaddedZeroes()
    {
        $d = Carbon::create(2000, 5, 2, 4, 3, 4);
        $this->assertSame('2000-05-02 04:03:04', $d->toDateTimeString());
    }

    public function testToDayDateTimeString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, Dec 25, 1975 2:15 PM', $d->toDayDateTimeString());
    }

    public function testToDayDateString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, Dec 25, 1975', $d->toFormattedDayDateString());
    }

    public function testToAtomString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T14:15:16-05:00', $d->toAtomString());
    }

    public function testToCOOKIEString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame(
            DateTime::COOKIE === 'l, d-M-y H:i:s T'
                ? 'Thursday, 25-Dec-75 14:15:16 EST'
                : 'Thursday, 25-Dec-1975 14:15:16 EST',
            $d->toCookieString(),
        );
    }

    public function testToIso8601String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T14:15:16-05:00', $d->toIso8601String());
    }

    public function testToIso8601ZuluString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T19:15:16Z', $d->toIso8601ZuluString());
    }

    public function testToRC822String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, 25 Dec 75 14:15:16 -0500', $d->toRfc822String());
    }

    public function testToRfc850String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thursday, 25-Dec-75 14:15:16 EST', $d->toRfc850String());
    }

    public function testToRfc1036String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, 25 Dec 75 14:15:16 -0500', $d->toRfc1036String());
    }

    public function testToRfc1123String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, 25 Dec 1975 14:15:16 -0500', $d->toRfc1123String());
    }

    public function testToRfc2822String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, 25 Dec 1975 14:15:16 -0500', $d->toRfc2822String());
    }

    public function testToRfc3339String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T14:15:16-05:00', $d->toRfc3339String());

        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T14:15:16.000-05:00', $d->toRfc3339String(true));
    }

    public function testToRssString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, 25 Dec 1975 14:15:16 -0500', $d->toRssString());
    }

    public function testToW3cString()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('1975-12-25T14:15:16-05:00', $d->toW3cString());
    }

    public function testToRfc7231String()
    {
        $d = Carbon::create(1975, 12, 25, 14, 15, 16, 'GMT');
        $this->assertSame('Thu, 25 Dec 1975 14:15:16 GMT', $d->toRfc7231String());

        $d = Carbon::create(1975, 12, 25, 14, 15, 16);
        $this->assertSame('Thu, 25 Dec 1975 19:15:16 GMT', $d->toRfc7231String());
    }

    public function testIsoFormat()
    {
        $d = Carbon::parse('midnight');
        $this->assertSame('24', $d->isoFormat('k'));

        $d = Carbon::parse('2017-01-01');
        $this->assertSame('2017', $d->isoFormat('g'));
        $this->assertSame('2017', $d->locale('en_US')->isoFormat('g'));
        $this->assertSame('2016', $d->locale('fr')->isoFormat('g'));
        $this->assertSame('2016', $d->isoFormat('G'));
        $this->assertSame('2016', $d->locale('en_US')->isoFormat('G'));
        $this->assertSame('2016', $d->locale('fr')->isoFormat('G'));

        $d = Carbon::parse('2015-12-31');
        $this->assertSame('2016', $d->isoFormat('g'));
        $this->assertSame('2016', $d->locale('en_US')->isoFormat('g'));
        $this->assertSame('2015', $d->locale('fr')->isoFormat('g'));
        $this->assertSame('2015', $d->isoFormat('G'));
        $this->assertSame('2015', $d->locale('en_US')->isoFormat('G'));
        $this->assertSame('2015', $d->locale('fr')->isoFormat('G'));

        $d = Carbon::parse('2024-12-30');
        $this->assertSame('25 2025', $d->isoFormat('GG GGGG'));
        $this->assertSame('25 2025', $d->locale('en_US')->isoFormat('gg gggg'));
        $this->assertSame('25 2025', $d->locale('fr')->isoFormat('gg gggg'));
        $this->assertSame('05', Carbon::parse('2005-01-03')->isoFormat('GG'));

        $d = Carbon::parse('2017-01-01 22:25:24.182937');
        $this->assertSame('1 18 182 1829 18293 182937 1829370 18293700 182937000', $d->isoFormat('S SS SSS SSSS SSSSS SSSSSS SSSSSSS SSSSSSSS SSSSSSSSS'));

        $this->assertSame('02017 +002017', $d->isoFormat('YYYYY YYYYYY'));
        $this->assertSame(-117, Carbon::create(-117, 1, 1)->year);
        $this->assertSame('-00117 -000117', Carbon::create(-117, 1, 1)->isoFormat('YYYYY YYYYYY'));

        $this->assertSame('M01', $d->isoFormat('\\MMM'));

        $this->assertSame('Jan', $d->isoFormat('MMM'));
        $this->assertSame('janv.', $d->locale('fr')->isoFormat('MMM'));
        $this->assertSame('ene.', $d->locale('es')->isoFormat('MMM'));
        $this->assertSame('1 de enero de 2017', $d->locale('es')->isoFormat('LL'));
        $this->assertSame('1 de ene. de 2017', $d->locale('es')->isoFormat('ll'));

        $this->assertSame('1st', Carbon::parse('2018-06-01')->isoFormat('Do'));
        $this->assertSame('11th', Carbon::parse('2018-06-11')->isoFormat('Do'));
        $this->assertSame('21st', Carbon::parse('2018-06-21')->isoFormat('Do'));
        $this->assertSame('15th', Carbon::parse('2018-06-15')->isoFormat('Do'));
    }

    public function testBadIsoFormat()
    {
        $d = BadIsoCarbon::parse('midnight');

        $this->assertSame('', $d->isoFormat('MMM'));
    }

    public function testIsoFractionalSecondsKeepLeadingZerosAndNeverRound()
    {
        $format = 'S SS SSS SSSS SSSSS SSSSSS SSSSSSS SSSSSSSS SSSSSSSSS';
        $date = Carbon::parse('2000-01-01 00:00:00.001209', 'UTC');
        $this->assertSame('0 00 001 0012 00120 001209 0012090 00120900 001209000', $date->isoFormat($format));
        $this->assertSame('9 99 999 9999 99999 999999 9999990 99999900 999999000', $date->micro(999999)->isoFormat($format));
    }

    public function testGetPaddedUnitKeepsTheSignOutsideCustomPadding()
    {
        $date = Carbon::create(-75, 4, 2);
        $this->assertSame('-75___', $date->getPaddedUnit('year', 5, '_', STR_PAD_RIGHT));
        $this->assertSame('-0075 -00075 -000075', $date->isoFormat('YYYY YYYYY YYYYYY'));
    }

    public function testOffsetStringTruncatesSecondsWithoutLosingTheSign()
    {
        $date = Carbon::parse('2000-01-01 00:00:00', '-00:00:30');
        $this->assertSame('-00:00 -0000', $date->isoFormat('Z ZZ'));
        $this->assertSame('+05@@45', $date->setTimezone('+05:45:59')->getOffsetString('@@'));
    }

    public function testIsoFormatKeepsLiteralTextAroundAdjacentTokens()
    {
        $date = Carbon::create(-75, 4, 2, 3, 5, 6.000007, 'UTC');

        $this->assertSame(
            '年-0075月04日02 [YYYY] 06000007',
            $date->isoFormat('\\年YYYY月MM日DD [\\[YYYY\\]] ssSSSSSS'),
        );
    }

    public function testIsoFormatWithPropertyUnits()
    {
        // The unit D is mapped to a property name, so isoFormat() reads it through __get().
        $d = new class('2026-01-02 03:04:05', 'UTC') extends Carbon {
            public static function getIsoUnits(): array
            {
                return ['D' => 'custom'] + parent::getIsoUnits();
            }
        };

        // The getter throws UnknownGetterException: the unit is printed as is.
        $this->assertSame('D', $d->isoFormat('D'));

        // The getter returns a value: the value is printed.
        $d->settings(['macros' => ['getCustom' => static fn () => 'value']]);
        $this->assertSame('value', $d->isoFormat('D'));

        // The getter returns null: the unit is printed as is.
        $d->settings(['macros' => ['getCustom' => static fn () => null]]);
        $this->assertSame('D', $d->isoFormat('D'));

        // The getter throws ReflectionException: the unit is printed as is.
        $d->settings(['macros' => ['getCustom' => static fn () => throw new ReflectionException('Broken getter')]]);
        $this->assertSame('D', $d->isoFormat('D'));
    }

    public function testIsoFormatEras()
    {
        $th = Carbon::parse('2026-09-30')->locale('th');

        $this->assertSame('30 กันยายน พ.ศ. 2569', $th->isoFormat('D MMMM N y'));
        $this->assertSame('พ.ศ. พ.ศ. พ.ศ. พุทธศักราช พ.ศ.', $th->isoFormat('N NN NNN NNNN NNNNN'));
        $this->assertSame('2569 2569 2569 2569 2569', $th->isoFormat('y yy yyy yyyy yo'));
        $this->assertSame('พ.ศ.', $th->eraAbbr());
        $this->assertSame('พุทธศักราช', $th->eraName());
        $this->assertSame('พ.ศ.', $th->eraNarrow());
        $this->assertSame(2569, $th->eraYear());
        $this->assertSame('29/02/2567', Carbon::parse('2024-02-29')->locale('th_TH')->isoFormat('DD/MM/y'));
        $this->assertSame('544 0544', Carbon::parse('0001-01-01')->locale('th')->isoFormat('y yyyy'));

        // Before the first day of the Buddhist Era, no era applies
        $this->assertSame('| -600', Carbon::create(-600)->locale('th')->isoFormat('N| y'));

        $en = Carbon::parse('2026-09-30')->locale('en');

        // yy..yyyy zero-pad the era year to a minimum length, unlike YY they never truncate it
        $this->assertSame('AD Anno Domini AD 2026 2026 2026th', $en->isoFormat('N NNNN NNNNN y yy yo'));
        $this->assertSame('AD 1', Carbon::create(1, 1, 1)->locale('en')->isoFormat('N y'));
        $this->assertSame('AD', $en->eraAbbr());
        $this->assertSame('Anno Domini', $en->eraName());
        $this->assertSame('AD', $en->eraNarrow());
        $this->assertSame('BC 1 01 001 0001 1st', Carbon::create(0, 12, 31)->locale('en')->isoFormat('N y yy yyy yyyy yo'));
        $this->assertSame('BC 100', Carbon::create(-99, 6, 1)->locale('en')->isoFormat('N y'));

        // Locales without eras use AD/BC like in moment.js
        $this->assertSame('AD 2026', $en->locale('fr')->isoFormat('N y'));

        // Escaped era tokens stay as-is
        $this->assertSame('N y Ny', $th->isoFormat('[N y] \N\y'));

        // Defaults are unchanged, the Buddhist Era can be opted in by overriding the locale formats
        $this->assertSame('30/09/2026', $th->isoFormat('L'));
        $translator = Translator::get('th');
        $translator->setTranslations([
            'formats' => [
                'L' => 'D MMMM N y',
            ],
        ]);
        $this->assertSame('30 กันยายน พ.ศ. 2569', $th->isoFormat('L'));
        $translator->resetMessages();

        $en = Carbon::parse('2026-09-30')->setLocalTranslator(
            $this->createStub(TranslatorInterface::class),
        );
        $this->assertSame('AD Anno Domini AD 2026 2026 2026', $en->isoFormat('N NNNN NNNNN y yy yo'));
        $this->assertSame('AD 1', Carbon::create(1, 1, 1)->locale('en')->isoFormat('N y'));
        $this->assertSame('AD', $en->eraAbbr());
        $this->assertSame('Anno Domini', $en->eraName());
        $this->assertSame('AD', $en->eraNarrow());
        $this->assertSame('BC 1 01 001 0001 1st', Carbon::create(0, 12, 31)->locale('en')->isoFormat('N y yy yyy yyyy yo'));
        $this->assertSame('BC 100', Carbon::create(-99, 6, 1)->locale('en')->isoFormat('N y'));
    }

    public function testIsoFormatCustomEras()
    {
        $translator = Translator::get('en_Eras');
        $translator->setTranslations([
            'formats' => [
                'L' => 'N y',
            ],
            'eras' => [
                [
                    'since' => '2019-05-01',
                    'until' => INF,
                    'offset' => 1,
                    'name' => 'Reiwa',
                    'narrow' => 'R',
                    'abbr' => 'R.',
                ],
                [
                    'since' => '1989-01-08',
                    'until' => '2019-04-30',
                    'offset' => 1,
                    'name' => 'Heisei',
                    'abbr' => 'H.',
                ],
            ],
        ]);

        $this->assertSame('H. 31', Carbon::parse('2019-04-30 23:59')->locale('en_Eras')->isoFormat('L'));
        $this->assertSame('R. 1', Carbon::parse('2019-05-01')->locale('en_Eras')->isoFormat('L'));
        $this->assertSame('Reiwa R 8', Carbon::parse('2026-09-30')->locale('en_Eras')->isoFormat('NNNN NNNNN y'));
        // Missing narrow name stays empty
        $this->assertSame('Heisei | 1', Carbon::parse('1989-01-08')->locale('en_Eras')->isoFormat('NNNN |NNNNN y'));
        // Outside of all eras: no name, calendar year
        $this->assertSame('|1988', Carbon::parse('1988-12-31')->locale('en_Eras')->isoFormat('N|y'));

        $translator->resetMessages();
    }

    public function testErasAreNotMixedWithFallbackLocale()
    {
        /** @var Translator $translator */
        $translator = Carbon::getTranslator();
        $translator->setLocale('de');
        $translator->setTranslations([
            'eras' => [
                ['since' => '2010-01-01', 'until' => INF, 'offset' => 1, 'abbr' => 'Y'],
                ['since' => '1000-01-01', 'until' => '1999-12-31', 'offset' => 1, 'abbr' => 'Z'],
            ],
        ]);
        $translator->setLocale('fr');
        $translator->setTranslations([
            'eras' => [
                ['since' => '2000-01-01', 'until' => INF, 'offset' => 1, 'abbr' => 'X'],
            ],
        ]);
        $translator->setFallbackLocales(['de']);

        // Key by key, the fallback would provide a second era
        $this->assertSame('Z', Carbon::parse('1500-01-01')->getTranslationMessage('eras.1.abbr'));

        $this->assertSame('X 27', Carbon::parse('2026-09-30')->isoFormat('N y'));
        // But eras are taken as a whole from fr, so 1500 is in no era
        $this->assertSame('|1500', Carbon::parse('1500-01-01')->isoFormat('N|y'));
    }

    public function testInvalidEraDate()
    {
        $translator = Translator::get('en_BadEra');
        $translator->setTranslations([
            'eras' => [
                ['since' => '2019/05/01', 'until' => INF, 'offset' => 1, 'abbr' => 'X'],
            ],
        ]);

        try {
            $this->expectExceptionObject(new InvalidArgumentException("Invalid era date '2019/05/01', expected YYYY-MM-DD."));

            Carbon::parse('2026-09-30')->locale('en_BadEra')->eraAbbr();
        } finally {
            $translator->resetMessages();
        }
    }

    public function testIsoFormatMacroStartingWithLiteral()
    {
        $d = Carbon::parse('2026-09-30 14:05');

        $this->assertSame('วันพุธที่ 30 กันยายน 2026 เวลา 14:05', $d->locale('th')->isoFormat('LLLL'));
        $this->assertSame('วันพุธที่ 30 ก.ย. 2026 เวลา 14:05', $d->locale('th')->isoFormat('llll'));
        $this->assertSame('พุธ วันพุธที่ 30 กันยายน 2026 เวลา 14:05', $d->locale('th')->isoFormat('dddd LLLL'));
        $this->assertSame('ວັນພຸດ 30 ກັນຍາ 2026 14:05', $d->locale('lo')->isoFormat('LLLL'));
        $this->assertSame('པསྱི་ལོ26ཟལ09ཚེས30', $d->locale('dz')->isoFormat('L'));
        $this->assertSame('د 2026 د سېپتمبر 30 14:05', $d->locale('ps')->isoFormat('LLL'));

        $translator = Translator::get('en_Macro');
        $translator->setTranslations([
            'formats' => [
                'LT' => 'H:mm',
                'L' => '[Day] D',
                'LL' => '\\DD',
                'LLL' => 'L [at] LT',
            ],
        ]);
        $d = $d->locale('en_Macro');

        $this->assertSame('Day 30', $d->isoFormat('L'));
        $this->assertSame('Day 30', $d->isoFormat('l'));
        $this->assertSame('D30', $d->isoFormat('LL'));
        $this->assertSame('Day 30 at 14:05', $d->isoFormat('LLL'));
        $this->assertSame('x Day 30', $d->isoFormat('[x] L'));
        $this->assertSame('🕓 Day 30 at 14:05 🌙', $d->isoFormat('[🕓] LLL \\🌙'));

        $translator->resetMessages();

        $translator = Translator::get('en_SelfMacro');
        $translator->setTranslations([
            'formats' => [
                'L' => 'L',
            ],
        ]);

        // A macro expanding to itself is output as-is instead of looping forever
        $this->assertSame('L', $d->locale('en_SelfMacro')->isoFormat('L'));

        $translator->resetMessages();
    }

    public function testTranslatedFormat()
    {
        $this->assertSame('1st', Carbon::parse('01-01-01')->translatedFormat('jS'));
        $this->assertSame('1er', Carbon::parse('01-01-01')->locale('fr')->translatedFormat('jS'));
        $this->assertSame('31 мая', Carbon::parse('2019-05-15')->locale('ru')->translatedFormat('t F'));
        $this->assertSame('5 май', Carbon::parse('2019-05-15')->locale('ru')->translatedFormat('n F'));
    }

    public function testTranslatedFormatMatchesRawFormatForUntranslatableCharacters()
    {
        $zone = 'America/New_York';
        $date = Carbon::parse('2024-03-15 14:30:45.123456', $zone)->locale('en');
        $native = new DateTimeImmutable('2024-03-15 14:30:45.123456', new DateTimeZone($zone));

        // Every character documented for date() must produce the same output as
        // date() itself when nothing in it can be translated.
        foreach (str_split('dDjlNSwzWFmMntLoXxYyaABgGhHisuveIOPpTZcrU') as $character) {
            $this->assertSame(
                $native->format($character),
                $date->translatedFormat($character),
                "translatedFormat('$character') should match format('$character')",
            );
        }

        $this->assertSame('America/New_York', $date->translatedFormat('e'));
        $this->assertSame('-04:00', $date->translatedFormat('p'));
        $this->assertSame('Z', Carbon::parse('2024-03-15 14:30:45', 'UTC')->translatedFormat('p'));
    }
}
