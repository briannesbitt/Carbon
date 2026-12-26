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
use Carbon\Exceptions\InvalidFormatException;
use Carbon\Exceptions\InvalidTimeZoneException;
use Carbon\Exceptions\OutOfRangeException;
use Carbon\Translator;
use DateTime;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\AbstractTestCase;

class CreateTest extends AbstractTestCase
{
    public function testCreateReturnsDatingInstance()
    {
        $d = Carbon::create();
        $this->assertInstanceOfCarbon($d);
    }

    public function testCreateWithDefaults()
    {
        $d = Carbon::create();
        $this->assertSame($d->getTimestamp(), Carbon::create('0000-01-01 00:00:00')->getTimestamp());
    }

    public function testCreateWithNull()
    {
        $d = Carbon::create(null, null, null, null, null, null);
        $this->assertSame($d->getTimestamp(), Carbon::now()->getTimestamp());
    }

    public function testCreateWithYear()
    {
        $d = Carbon::create(2012);
        $this->assertSame(2012, $d->year);
    }

    public function testCreateHandlesNegativeYear()
    {
        $c = Carbon::create(-1, 10, 12, 1, 2, 3);
        $this->assertCarbon($c, -1, 10, 12, 1, 2, 3);
    }

    public function testCreateHandlesFiveDigitsPositiveYears()
    {
        $c = Carbon::create(999999999, 10, 12, 1, 2, 3);
        $this->assertCarbon($c, 999999999, 10, 12, 1, 2, 3);
    }

    public function testCreateHandlesFiveDigitsNegativeYears()
    {
        $c = Carbon::create(-999999999, 10, 12, 1, 2, 3);
        $this->assertCarbon($c, -999999999, 10, 12, 1, 2, 3);
    }

    public function testCreateWithMonth()
    {
        $d = Carbon::create(null, 3);
        $this->assertSame(3, $d->month);
    }

    public function testCreateWithInvalidMonth()
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'month must be between 0 and 99, -5 given',
        ));

        Carbon::create(null, -5);
    }

    public function testOutOfRangeException()
    {
        /** @var OutOfRangeException $error */
        $error = null;

        try {
            Carbon::create(null, -5);
        } catch (OutOfRangeException $exception) {
            $error = $exception;
        }

        $this->assertInstanceOf(OutOfRangeException::class, $error);
        $this->assertSame('month', $error->getUnit());
        $this->assertSame(-5, $error->getValue());
        $this->assertSame(0, $error->getMin());
        $this->assertSame(99, $error->getMax());
    }

    public function testCreateWithInvalidMonthNonStrictMode()
    {
        Carbon::useStrictMode(false);
        $this->assertFalse(Carbon::isStrictModeEnabled());
        $this->assertNull(Carbon::create(null, -5));
        Carbon::useStrictMode(true);
        $this->assertTrue(Carbon::isStrictModeEnabled());
    }

    public function testCreateMonthWraps()
    {
        $d = Carbon::create(2011, 0, 1, 0, 0, 0);
        $this->assertCarbon($d, 2010, 12, 1, 0, 0, 0);
    }

    public function testCreateWithDay()
    {
        $d = Carbon::create(null, null, 21);
        $this->assertSame(21, $d->day);
    }

    public function testCreateWithInvalidDay()
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'day must be between 0 and 99, -4 given',
        ));

        Carbon::create(null, null, -4);
    }

    public function testCreateDayWraps()
    {
        $d = Carbon::create(2011, 1, 40, 0, 0, 0);
        $this->assertCarbon($d, 2011, 2, 9, 0, 0, 0);
    }

    public function testCreateWithHourAndDefaultMinSecToZero()
    {
        $d = Carbon::create(null, null, null, 14);
        $this->assertSame(14, $d->hour);
        $this->assertSame(0, $d->minute);
        $this->assertSame(0, $d->second);
    }

    public function testCreateWithInvalidHour()
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'hour must be between 0 and 99, -1 given',
        ));

        Carbon::create(null, null, null, -1);
    }

    public function testCreateHourWraps()
    {
        $d = Carbon::create(2011, 1, 1, 24, 0, 0);
        $this->assertCarbon($d, 2011, 1, 2, 0, 0, 0);
    }

    public function testCreateWithMinute()
    {
        $d = Carbon::create(null, null, null, null, 58);
        $this->assertSame(58, $d->minute);
    }

    public function testCreateWithInvalidMinute()
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'minute must be between 0 and 99, -2 given',
        ));

        Carbon::create(2011, 1, 1, 0, -2, 0);
    }

    public function testCreateMinuteWraps()
    {
        $d = Carbon::create(2011, 1, 1, 0, 62, 0);
        $this->assertCarbon($d, 2011, 1, 1, 1, 2, 0);
    }

    public function testCreateWithSecond()
    {
        $d = Carbon::create(null, null, null, null, null, 59);
        $this->assertSame(59, $d->second);
    }

    public function testCreateWithInvalidSecond()
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'second must be between 0 and 99, -2 given',
        ));

        Carbon::create(null, null, null, null, null, -2);
    }

    public function testCreateSecondsWrap()
    {
        $d = Carbon::create(2012, 1, 1, 0, 0, 61);
        $this->assertCarbon($d, 2012, 1, 1, 0, 1, 1);
    }

    public function testCreateWithDateTimeZone()
    {
        $d = Carbon::create(2012, 1, 1, 0, 0, 0, new DateTimeZone('Europe/London'));
        $this->assertCarbon($d, 2012, 1, 1, 0, 0, 0);
        $this->assertSame('Europe/London', $d->tzName);
    }

    public function testCreateWithTimeZoneString()
    {
        $d = Carbon::create(2012, 1, 1, 0, 0, 0, 'Europe/London');
        $this->assertCarbon($d, 2012, 1, 1, 0, 0, 0);
        $this->assertSame('Europe/London', $d->tzName);
    }

    public function testMake()
    {
        $this->assertCarbon(Carbon::make('2017-01-05'), 2017, 1, 5, 0, 0, 0);
        $this->assertCarbon(Carbon::make(new DateTime('2017-01-05')), 2017, 1, 5, 0, 0, 0);
        $this->assertCarbon(Carbon::make(new Carbon('2017-01-05')), 2017, 1, 5, 0, 0, 0);
        $this->assertNull(Carbon::make(3));
    }

    public function testCreateWithInvalidTimezoneOffset()
    {
        $this->expectExceptionObject(new InvalidTimeZoneException(
            'Unknown or bad timezone (-28236)',
        ));

        Carbon::createFromDate(2000, 1, 1, -28236);
    }

    public function testCreateWithValidTimezoneOffset()
    {
        $dt = Carbon::createFromDate(2000, 1, 1, -4);
        $this->assertSame('America/New_York', $dt->tzName);

        $dt = Carbon::createFromDate(2000, 1, 1, '-4');
        $this->assertSame('-04:00', $dt->tzName);
    }

    public function testParseFromLocale()
    {
        $dateToday = Carbon::parseFromLocale('now', 'en');
        $dateTest = Carbon::parseFromLocale('à l\'instant', 'fr');

        $this->assertSame($dateToday->format('Y-m-d H:i:s'), $dateTest->format('Y-m-d H:i:s'));

        $dateToday = Carbon::parseFromLocale('today', 'en');
        $dateTest = Carbon::parseFromLocale('Aujourd\'hui', 'fr');

        $this->assertSame($dateToday->format('Y-m-d'), $dateTest->format('Y-m-d'));

        $dateTest = Carbon::parseFromLocale('Aujourd\'hui à 19:34', 'fr');

        $this->assertSame($dateToday->format('Y-m-d').' 19:34', $dateTest->format('Y-m-d H:i'));

        $dateTest = Carbon::parseFromLocale('Heute', 'de');

        $this->assertSame($dateToday->format('Y-m-d'), $dateTest->format('Y-m-d'));

        $dateTest = Carbon::parseFromLocale('Heute um 19:34', 'de');

        $this->assertSame($dateToday->format('Y-m-d').' 19:34', $dateTest->format('Y-m-d H:i'));

        $date = date('Y-m-d', strtotime($dateToday.' + 1 days'));
        $dateTest = Carbon::parseFromLocale('demain', 'fr');

        $this->assertSame($date, $dateTest->format('Y-m-d'));

        $date = date('Y-m-d', strtotime($dateToday.' + 2 days'));
        $dateTest = Carbon::parseFromLocale('après-demain', 'fr');

        $this->assertSame($date, $dateTest->format('Y-m-d'));

        $date = date('Y-m-d', strtotime($dateToday.' - 1 days'));
        $dateTest = Carbon::parseFromLocale('hier', 'fr');

        $this->assertSame($date, $dateTest->format('Y-m-d'));

        $date = date('Y-m-d', strtotime($dateToday.' - 2 days'));
        $dateTest = Carbon::parseFromLocale('avant-hier', 'fr');

        $this->assertSame($date, $dateTest->format('Y-m-d'));

        $date = Carbon::parseFromLocale('23 Okt 2019', 'de');

        $this->assertSame('Wednesday, October 23, 2019 12:00 AM America/Toronto', $date->isoFormat('LLLL zz'));

        $date = Carbon::parseFromLocale('23 Okt 2019', 'de', 'Europe/Berlin')->locale('de');

        $this->assertSame('Mittwoch, 23. Oktober 2019 00:00 Europe/Berlin', $date->isoFormat('LLLL zz'));

        $date = Carbon::parseFromLocale('23 červenec 2019', 'cs');

        $this->assertSame('2019-07-23', $date->format('Y-m-d'));

        $date = Carbon::parseFromLocale('23 červen 2019', 'cs');

        $this->assertSame('2019-06-23', $date->format('Y-m-d'));

        Carbon::setTestNow('2021-01-26 15:45:13');

        $date = Carbon::parseFromLocale('завтра', 'ru');

        $this->assertSame('2021-01-27 00:00:00', $date->format('Y-m-d H:i:s'));
    }

    #[Group('localization')]
    #[DataProvider('dataForLocales')]
    public function testParseFromLocaleForEachLocale($locale)
    {
        $expectedDate = Carbon::parse('today 4:26');

        $date = Carbon::parseFromLocale($expectedDate->locale($locale)->calendar(), $locale);

        $this->assertSame($expectedDate->format('Y-m-d H:i'), $date->format('Y-m-d H:i'));
    }

    public function testParseTurkishYesterdayWithTime(): void
    {
        Carbon::setTestNow('2018-05-15 20:49:13');

        foreach (['dün saat 14:30', 'dün 14:30'] as $input) {
            $this->assertSame('2018-05-14 14:30:00', Carbon::parseFromLocale($input, 'tr')->format('Y-m-d H:i:s'));
        }
    }

    public function testParseFromLocaleWithDefaultLocale()
    {
        Carbon::setLocale('fr');

        $date = Carbon::parseFromLocale('Dimanche');

        $this->assertSame('dimanche', $date->dayName);

        $date = Carbon::parseFromLocale('Lundi');

        $this->assertSame('lundi', $date->dayName);

        $date = Carbon::parseFromLocale('à l’instant');

        $this->assertEquals(Carbon::now(), $date);

        $date = Carbon::parseFromLocale('après-demain');

        $this->assertEquals(Carbon::today()->addDays(2), $date);
    }

    public function testCreateFromLocaleFormatWithNumericMonthAndDay()
    {
        Carbon::setTestNow('2026-03-15 12:00:00 UTC');

        foreach ([
            ['Y年n月j日', 'ja', '2026年3月15日'],
            ['Y年n月j日', 'zh', '2026年3月15日'],
            ['Y年n月j日', 'zh_TW', '2026年3月15日'],
            ['Y년 n월 j일', 'ko', '2026년 3월 15일'],
        ] as [$format, $locale, $time]) {
            $this->assertSame('2026-03-15', Carbon::createFromLocaleFormat($format, $locale, $time)->format('Y-m-d'), "$locale: $time");
        }

        // Names are still read when the format asks for them
        $this->assertSame('2026-03-15', Carbon::createFromLocaleFormat('F j Y', 'ja', '3月 15 2026')->format('Y-m-d'));
        $this->assertSame('2026-03-15 15:04', Carbon::createFromLocaleFormat('Y-m-d A g:i', 'ko', '2026-03-15 오후 3:04')->format('Y-m-d H:i'));
        $this->assertSame('2026-03-15', Carbon::createFromLocaleFormat('Y-m-d l', 'ja', '2026-03-15 日曜日')->format('Y-m-d'));
    }

    public function testCreateFromLocaleIsoFormatWithNumericMonthAndDay()
    {
        Carbon::setTestNow('2026-03-15 12:00:00 UTC');

        foreach ([
            ['YYYY年M月D日', 'ja', '2026年3月15日'],
            ['YYYY年M月D日', 'zh', '2026年3月15日'],
            ['YYYY년 M월 D일', 'ko', '2026년 3월 15일'],
            ['LL', 'ja', '2026年3月15日'],
            ['LL', 'zh_TW', '2026年3月15日'],
            ['LL', 'ko', '2026년 3월 15일'],
            ['LLLL', 'ja', '2026年3月15日 日曜日 15:04'],
            ['LLLL', 'ko', '2026년 3월 15일 일요일 오후 3:04'],
            ['\\3\\月 YYYY-MM-DD', 'ja', '3月 2026-03-15'],
        ] as [$format, $locale, $time]) {
            $this->assertSame('2026-03-15', Carbon::createFromLocaleIsoFormat($format, $locale, $time)->format('Y-m-d'), "$locale: $time");
        }
    }

    public function testParseFromLocaleWithUnitThatLooksLikeDayName()
    {
        Carbon::setTestNow('2026-03-15 12:00:00 UTC');

        $this->assertSame('2026-03-18', Carbon::parseFromLocale('+3日', 'ja')->format('Y-m-d'));
        $this->assertSame('2026-03-18', Carbon::parseFromLocale('+3일', 'ko')->format('Y-m-d'));
        $this->assertSame('2026-03-22', Carbon::parseFromLocale('日曜日', 'ja', 'UTC')->addWeek()->format('Y-m-d'));
    }

    public function testCreateFromLocaleFormat()
    {
        $date = Carbon::createFromLocaleFormat('Y M d H,i,s', 'zh_CN', '2019 四月 4 12,04,21');

        $this->assertSame('Thursday, April 4, 2019 12:04 PM America/Toronto', $date->isoFormat('LLLL zz'));

        $date = Carbon::createFromLocaleFormat('Y M d H,i,s', 'zh_TW', '2019 四月 4 12,04,21', 'Asia/Shanghai')->locale('zh');

        $this->assertSame('2019年4月4日星期四 中午 12点04分 Asia/Shanghai', $date->isoFormat('LLLL zz'));

        $this->assertSame(
            '2022-12-05 America/Mexico_City',
            Carbon::createFromLocaleFormat('d * F * Y', 'es', '05 de diciembre de 2022', 'America/Mexico_City')
                ->format('Y-m-d e')
        );

        $this->assertSame(
            '2022-12-05 America/Mexico_City',
            Carbon::createFromLocaleFormat('d \of F \of Y', 'es', '05 de diciembre de 2022', 'America/Mexico_City')
                ->format('Y-m-d e')
        );

        $this->assertSame(
            '2022-12-05 America/Mexico_City',
            Carbon::createFromLocaleFormat('d \o\f F \o\f Y', 'es', '05 de diciembre de 2022', 'America/Mexico_City')
                ->format('Y-m-d e')
        );

        $this->assertSame(
            '2022-12-05 America/Mexico_City',
            Carbon::createFromLocaleFormat('d \d\e F \d\e Y', 'es', '05 de diciembre de 2022', 'America/Mexico_City')
                ->format('Y-m-d e')
        );

        $this->assertSame(
            '2022-12-05 America/Mexico_City',
            Carbon::createFromLocaleFormat('d \n\o\t F \n\o\t Y', 'es', '05 not diciembre not 2022', 'America/Mexico_City')
                ->format('Y-m-d e')
        );
    }

    public function testCreateFromIsoFormat()
    {
        $date = Carbon::createFromIsoFormat('!YYYYY MMMM D', '2019 April 4');

        $this->assertSame('Thursday, April 4, 2019 12:00 AM America/Toronto', $date->isoFormat('LLLL zz'));
    }

    public function testCreateFromIsoFormatWithEras()
    {
        $this->assertSame('2024-02-29', Carbon::createFromLocaleIsoFormat('D MMMM N y', 'th', '29 กุมภาพันธ์ พ.ศ. 2567')->format('Y-m-d'));
        // No era name: the era of today's date is used
        $this->assertSame('2026-09-30', Carbon::createFromLocaleIsoFormat('D/M/yyyy', 'th', '30/9/2569')->format('Y-m-d'));
        $this->assertSame('1957-01-01', Carbon::createFromLocaleIsoFormat('D MMMM NNNN y', 'th', '1 มกราคม พุทธศักราช 2500')->format('Y-m-d'));
        $this->assertSame('2024-02-29', Carbon::createFromLocaleIsoFormat('D MMMM y NNNNN', 'th', '29 กุมภาพันธ์ 2567 พ.ศ.')->format('Y-m-d'));
        // Era name only, no year
        $this->assertSame('2020-05-17', Carbon::createFromLocaleIsoFormat('!D MMMM N Y', 'th', '17 พฤษภาคม พ.ศ. 2020')->format('Y-m-d'));
        $this->assertSame('2024-02-29 18:30', Carbon::createFromIsoFormat('y-MM-DD N HH:mm', '2024-02-29 AD 18:30')->format('Y-m-d H:i'));
        $this->assertSame('0000-01-01', Carbon::createFromIsoFormat('!y-MM-DD N', '1-01-01 BC')->format('Y-m-d'));
        $this->assertSame('1999-12-31', Carbon::createFromIsoFormat('yo N MM DD', '1999th ad 12 31')->format('Y-m-d'));
        // Day of year counted in the era year (BE 2567 is a leap year)
        $this->assertSame('2024-02-29', Carbon::createFromLocaleIsoFormat('y N DDD', 'th', '2567 พ.ศ. 60')->format('Y-m-d'));
        // A format which is not valid UTF-8 is not searched for era tokens: each letter matches one character
        $this->assertSame('2024-01-01', Carbon::createFromIsoFormat("!YYYY N \xff", "2024 x \xff")->format('Y-m-d'));
        // Escaped letters are not era tokens
        $this->assertSame('2024-01-01', Carbon::createFromIsoFormat('!YYYY \\N\\y', '2024 Ny')->format('Y-m-d'));
        $this->assertSame('2024-01-01', Carbon::createFromIsoFormat('!y \\N N', '2024 N AD')->format('Y-m-d'));
    }

    public function testCreateFromIsoFormatErasRoundTrip()
    {
        foreach ([2024, 2026] as $year) {
            for ($date = Carbon::create($year, 1, 1); $date->year === $year; $date = $date->addDay()) {
                foreach (['D MMMM N y', 'DD/MM/yyyy NNN', 'NNNN y-MM-DD', 'yo NNNNN, MMM D'] as $format) {
                    $string = $date->locale('th')->isoFormat($format);
                    $parsed = Carbon::createFromLocaleIsoFormat("!$format", 'th', $string);

                    $this->assertSame($date->format('Y-m-d'), $parsed->format('Y-m-d'), "$format: $string");
                }
            }
        }
    }

    public function testCreateFromIsoFormatCustomEras()
    {
        $translator = Translator::get('en_ParseEras');
        $translator->setTranslations([
            'eras' => [
                ['since' => '2019-05-01', 'until' => INF, 'offset' => 1, 'name' => 'Reiwa', 'narrow' => 'R', 'abbr' => 'R.'],
                ['since' => '1989-01-08', 'until' => '2019-04-30', 'offset' => 1, 'name' => 'Heisei', 'narrow' => 'H', 'abbr' => 'H.'],
            ],
        ]);

        $this->assertSame('2026-09-30', Carbon::createFromIsoFormat('NNNN y MM DD', 'Reiwa 8 09 30', null, 'en_ParseEras')->format('Y-m-d'));
        $this->assertSame('2019-04-30', Carbon::createFromIsoFormat('NNNNN y MM DD', 'H 31 04 30', null, 'en_ParseEras')->format('Y-m-d'));
        $this->assertSame('1989-02-01', Carbon::createFromIsoFormat('N y MM DD', 'H. 1 02 01', null, 'en_ParseEras')->format('Y-m-d'));
        $this->assertSame('2019-05-01', Carbon::createFromIsoFormat('N-y-MM-DD', 'r.-1-05-01', null, 'en_ParseEras')->format('Y-m-d'));

        $translator->resetMessages();
    }

    #[DataProvider('dataForInvalidEras')]
    public function testCreateFromIsoFormatInvalidEras(string $format, string $locale, string $time, string $message)
    {
        $this->expectExceptionObject(new InvalidFormatException($message));

        Carbon::createFromLocaleIsoFormat($format, $locale, $time);
    }

    public static function dataForInvalidEras(): array
    {
        return [
            'unknown era' => ['D MMMM N y', 'th', '1 มกราคม ค.ศ. 2500', "Unknown era 'ค.ศ.' for locale 'th' in '1 มกราคม ค.ศ. 2500'."],
            'before the first year of the era' => ['D MMMM N y', 'th', '1 มกราคม พ.ศ. 0', "Year 0 is out of the era 'พ.ศ.'."],
            'no year before Anno Domini' => ['y N', 'en', '0 AD', "Year 0 is out of the era 'AD'."],
            'Gregorian year out of range' => ['y N', 'th', '12000 พ.ศ.', "Year 12000 of the era 'พ.ศ.' is Gregorian year 11457, only years from 0 to 9999 can be created."],
            'not matching' => ['D MMMM N y', 'th', 'xx', "Could not parse 'xx' with format 'D MMMM N y'."],
            'not matching, translated' => ['D MMMM N y', 'th', '29 กุมภาพันธ์ x', "Could not parse '29 กุมภาพันธ์ x' with format 'D MMMM N y'."],
            'Thai digits in the year' => ['D MMMM N y', 'th', '29 กุมภาพันธ์ พ.ศ. ๒๕๖๗', "Could not parse '29 กุมภาพันธ์ พ.ศ. ๒๕๖๗' with format 'D MMMM N y'."],
            'Arabic-Indic digits in the year' => ['y N', 'en', '٢٠٢٤ AD', "Could not parse '٢٠٢٤ AD' with format 'y N'."],
            'Thai digits in the day' => ['D MMMM N y', 'th', '๒๙ กุมภาพันธ์ พ.ศ. 2567', "Could not parse '๒๙ กุมภาพันธ์ พ.ศ. 2567' with format 'D MMMM N y'."],
        ];
    }

    public function testCreateFromIsoFormatWithDayOfYear()
    {
        $this->assertSame('2019-01-01', Carbon::createFromIsoFormat('!YYYY DDDD', '2019 001')->format('Y-m-d'));
        $this->assertSame('2019-01-01', Carbon::createFromIsoFormat('!YYYY DDD', '2019 1')->format('Y-m-d'));
        $this->assertSame('2019-04-04', Carbon::createFromIsoFormat('!YYYY DDDD', '2019 094')->format('Y-m-d'));
        $this->assertSame('2020-12-31', Carbon::createFromIsoFormat('!YYYY DDDD', '2020 366')->format('Y-m-d'));

        $date = Carbon::parse('2019-04-04 13:45');
        $this->assertSame('2019-04-04 13:45', Carbon::createFromIsoFormat('YYYY-DDDD HH:mm', $date->isoFormat('YYYY-DDDD HH:mm'))->format('Y-m-d H:i'));
    }

    #[DataProvider('dataForIsoFormatWithFractionalSeconds')]
    public function testCreateFromIsoFormatWithFractionalSeconds(string $format, string $time, string $expected)
    {
        $this->assertSame($expected, Carbon::createFromIsoFormat($format, $time)->format('Y-m-d H:i:s.u P'));
    }

    public static function dataForIsoFormatWithFractionalSeconds(): array
    {
        return [
            'S' => ['YYYY-MM-DD HH:mm:ss.S Z', '2019-04-04 13:07:09.1 +00:00', '2019-04-04 13:07:09.100000 +00:00'],
            'SS' => ['YYYY-MM-DD HH:mm:ss.SS Z', '2019-04-04 13:07:09.12 +00:00', '2019-04-04 13:07:09.120000 +00:00'],
            'SSS' => ['YYYY-MM-DD HH:mm:ss.SSS Z', '2019-04-04 13:07:09.123 +00:00', '2019-04-04 13:07:09.123000 +00:00'],
            'SSS with leading zeros' => ['YYYY-MM-DD HH:mm:ss.SSS Z', '2019-04-04 13:07:09.007 +00:00', '2019-04-04 13:07:09.007000 +00:00'],
            'SSS followed by the offset' => ['YYYY-MM-DD\\THH:mm:ss.SSSZ', '2019-04-04T13:07:09.123+02:00', '2019-04-04 13:07:09.123000 +02:00'],
            'SSS without separator' => ['YYYYMMDDHHmmssSSS Z', '20190404130709123 +00:00', '2019-04-04 13:07:09.123000 +00:00'],
            'SSSS' => ['YYYY-MM-DD HH:mm:ss.SSSS Z', '2019-04-04 13:07:09.1234 +00:00', '2019-04-04 13:07:09.123400 +00:00'],
            'SSSSS' => ['YYYY-MM-DD HH:mm:ss.SSSSS Z', '2019-04-04 13:07:09.12345 +00:00', '2019-04-04 13:07:09.123450 +00:00'],
            'SSSSSS' => ['YYYY-MM-DD HH:mm:ss.SSSSSS Z', '2019-04-04 13:07:09.123456 +00:00', '2019-04-04 13:07:09.123456 +00:00'],
        ];
    }

    #[DataProvider('dataForIsoFormatWithOrdinals')]
    public function testCreateFromIsoFormatWithOrdinals(string $format, string $time, string $expected)
    {
        $this->assertSame($expected, Carbon::createFromIsoFormat("!$format", $time)->format('Y-m-d'));
    }

    public static function dataForIsoFormatWithOrdinals(): array
    {
        return [
            'Do first' => ['Do MMMM YYYY', '2nd January 2020', '2020-01-02'],
            'Do before a comma' => ['MMMM Do, YYYY', 'January 11th, 2020', '2020-01-11'],
            'Do last' => ['YYYY MMMM Do', '2020 January 23rd', '2020-01-23'],
            'Do in upper case' => ['MMMM Do YYYY', 'JANUARY 1ST 2020', '2020-01-01'],
            'Do without suffix' => ['MMMM Do YYYY', 'January 2 2020', '2020-01-02'],
            'Do last without suffix' => ['YYYY MMMM Do', '2020 January 2', '2020-01-02'],
            'Mo' => ['Do/Mo/YYYY', '3rd/11th/2020', '2020-11-03'],
            'Mo last without suffix' => ['YYYY Mo', '2020 11', '2020-11-01'],
            'only Mo with suffix' => ['YYYY-Mo-Do', '2020-11th-3', '2020-11-03'],
            'suffix in the format' => ['MMMM Do[th] YYYY', 'January 25th 2020', '2020-01-25'],
            'Do last without suffix after a text with one' => ['[1st term:] YYYY MMMM Do', '1st term: 2020 January 2', '2020-01-02'],
            'DDDo' => ['YYYY DDDo', '2020 366th', '2020-12-31'],
            'DDDo without suffix' => ['YYYY DDDo', '2020 60', '2020-02-29'],
            'word that starts like a suffix' => ['YYYYdddd Do', '2020Thursday 2', '2020-01-02'],
        ];
    }

    public function testCreateFromIsoFormatException()
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'Format wo not supported for creation.',
        ));

        Carbon::createFromIsoFormat('YY D wo', '2019 April 4');
    }

    public function testCreateFromLocaleIsoFormat()
    {
        $date = Carbon::createFromLocaleIsoFormat('YYYY MMMM D HH,mm,ss', 'zh_TW', '2019 四月 4 12,04,21');

        $this->assertSame('Thursday, April 4, 2019 12:04 PM America/Toronto', $date->isoFormat('LLLL zz'));

        $date = Carbon::createFromLocaleIsoFormat('LLL zz', 'zh', '2019年4月4日 下午 2点04分 Asia/Shanghai');

        $this->assertSame('Thursday, April 4, 2019 2:04 PM Asia/Shanghai', $date->isoFormat('LLLL zz'));

        $this->assertSame('2019年4月4日星期四 下午 2点04分 Asia/Shanghai', $date->locale('zh')->isoFormat('LLLL zz'));

        $date = Carbon::createFromLocaleIsoFormat('llll', 'fr_CA', 'mar. 24 juil. 2018 08:34');

        $this->assertSame('2018-07-24 08:34', $date->format('Y-m-d H:i'));
    }

    public function testCreateFromIsoFormatWithTextBetweenBrackets()
    {
        foreach ([
            ['!YYYY-MM-DD[T]HH:mm', '2026-03-05T15:04'],
            ['![Day] D [of] MMMM, YYYY [at] H:mm', 'Day 5 of March, 2026 at 15:04'],
            ['![LLLL] YYYY-MM-DD H:mm', 'LLLL 2026-03-05 15:04'],
            ['![Ny] y N MM DD H:mm', 'Ny 2026 AD 03 05 15:04'],
            ['![*?+!|#\\]\\\\] YYYY-MM-DD H:mm', '*?+!|#]\\ 2026-03-05 15:04'],
            ['!D [März, 三月] YYYY-MM H:mm', '5 März, 三月 2026-03 15:04'],
            ['!YYYY-MM-DD[] H:mm', '2026-03-05 15:04'],
            ['!\\[YYYY-MM-DD\\] H:mm', '[2026-03-05] 15:04'],
        ] as [$format, $time]) {
            $date = Carbon::createFromIsoFormat($format, $time);

            $this->assertSame('2026-03-05 15:04', $date->format('Y-m-d H:i'), $format);
            $this->assertSame($time, $date->isoFormat(substr($format, 1)), $format);
        }

        $this->expectException(InvalidFormatException::class);

        Carbon::createFromIsoFormat('!YYYY [of] MM', '2026 or 03');
    }

    #[TestWith(['ca', 'dijous 5 de març de 2026 a les 15:04'])]
    #[TestWith(['da', 'torsdag d. 5. marts 2026 kl. 15:04'])]
    #[TestWith(['es', 'jueves, 5 de marzo de 2026 15:04'])]
    #[TestWith(['es_MX', 'jueves, 5 de marzo de 2026 15:04'])]
    #[TestWith(['lv', '2026. gada 5. marts, 15:04'])]
    #[TestWith(['nb', 'torsdag 5. mars 2026 kl. 15:04'])]
    #[TestWith(['sv', 'torsdag 5 mars 2026 kl. 15:04'])]
    public function testCreateFromLocaleIsoFormatWithWordsInLocaleFormat(string $locale, string $time)
    {
        $date = Carbon::createFromLocaleIsoFormat('!LLLL', $locale, $time);

        $this->assertSame('2026-03-05 15:04', $date->format('Y-m-d H:i'));
        $this->assertSame($time, $date->locale($locale)->isoFormat('LLLL'));
    }

    public static function dataForLocales(): array
    {
        $locales = [
            'aa_ER',
            'aa_ER@saaho',
            'aa_ET',
            'af',
            'af_NA',
            'af_ZA',
            'agq',
            'agr',
            'agr_PE',
            'ak',
            'ak_GH',
            'am',
            'am_ET',
            'an',
            'an_ES',
            'anp',
            'anp_IN',
            'ar',
            'ar_AE',
            'ar_BH',
            'ar_DJ',
            'ar_DZ',
            'ar_EG',
            'ar_EH',
            'ar_ER',
            'ar_IL',
            'ar_IN',
            'ar_IQ',
            'ar_JO',
            'ar_KM',
            'ar_KW',
            'ar_LB',
            'ar_LY',
            'ar_MA',
            'ar_MR',
            'ar_OM',
            'ar_PS',
            'ar_QA',
            'ar_SA',
            'ar_SD',
            'ar_SO',
            'ar_SS',
            'ar_SY',
            'ar_Shakl',
            'ar_TD',
            'ar_TN',
            'ar_YE',
            'as',
            'as_IN',
            'asa',
            'ast',
            'ast_ES',
            'ayc',
            'ayc_PE',
            'az',
            'az_AZ',
            'az_Cyrl',
            'az_Latn',
            'bas',
            'be',
            'be_BY',
            'bem',
            'bem_ZM',
            'ber',
            'ber_DZ',
            'ber_MA',
            'bez',
            'bg',
            'bg_BG',
            'bhb',
            'bhb_IN',
            'bho',
            'bho_IN',
            'bi',
            'bi_VU',
            'bm',
            'bo_IN',
            'br',
            'br_FR',
            'brx',
            'brx_IN',
            'bs',
            'bs_BA',
            'bs_Cyrl',
            'bs_Latn',
            'ca',
            'ca_AD',
            'ca_ES',
            'ca_ES_Valencia',
            'ca_FR',
            'ca_IT',
            'ccp',
            'ccp_IN',
            'ce',
            'ce_RU',
            'cgg',
            'chr',
            'chr_US',
            'cmn',
            'cmn_TW',
            'crh',
            'crh_UA',
            'cu',
            'cy',
            'cy_GB',
            'da',
            'da_DK',
            'da_GL',
            'dav',
            'dje',
            'doi',
            'doi_IN',
            'dsb',
            'dsb_DE',
            'dua',
            'dv',
            'dv_MV',
            'dyo',
            'dz',
            'dz_BT',
            'ebu',
            'ee_TG',
            'el',
            'el_CY',
            'el_GR',
            'en',
            'en_001',
            'en_150',
            'en_AG',
            'en_AI',
            'en_AS',
            'en_AT',
            'en_AU',
            'en_BB',
            'en_BE',
            'en_BI',
            'en_BM',
            'en_BS',
            'en_BW',
            'en_BZ',
            'en_CA',
            'en_CC',
            'en_CH',
            'en_CK',
            'en_CM',
            'en_CX',
            'en_CY',
            'en_DE',
            'en_DG',
            'en_DK',
            'en_DM',
            'en_ER',
            'en_FI',
            'en_FJ',
            'en_FK',
            'en_FM',
            'en_GB',
            'en_GD',
            'en_GG',
            'en_GH',
            'en_GI',
            'en_GM',
            'en_GU',
            'en_GY',
            'en_HK',
            'en_IE',
            'en_IL',
            'en_IM',
            'en_IN',
            'en_IO',
            'en_ISO',
            'en_JE',
            'en_JM',
            'en_KE',
            'en_KI',
            'en_KN',
            'en_KY',
            'en_LC',
            'en_LR',
            'en_LS',
            'en_MG',
            'en_MH',
            'en_MO',
            'en_MP',
            'en_MS',
            'en_MT',
            'en_MU',
            'en_MW',
            'en_MY',
            'en_NA',
            'en_NF',
            'en_NG',
            'en_NL',
            'en_NR',
            'en_NU',
            'en_NZ',
            'en_PG',
            'en_PH',
            'en_PK',
            'en_PN',
            'en_PR',
            'en_PW',
            'en_RW',
            'en_SB',
            'en_SC',
            'en_SD',
            'en_SE',
            'en_SG',
            'en_SH',
            'en_SI',
            'en_SL',
            'en_SS',
            'en_SX',
            'en_SZ',
            'en_TC',
            'en_TK',
            'en_TO',
            'en_TT',
            'en_TV',
            'en_TZ',
            'en_UG',
            'en_UM',
            'en_US',
            'en_US_Posix',
            'en_VC',
            'en_VG',
            'en_VI',
            'en_VU',
            'en_WS',
            'en_ZA',
            'en_ZM',
            'en_ZW',
            'eo',
            'es',
            'es_419',
            'es_AR',
            'es_BO',
            'es_BR',
            'es_BZ',
            'es_CL',
            'es_CO',
            'es_CR',
            'es_CU',
            'es_DO',
            'es_EA',
            'es_EC',
            'es_ES',
            'es_GQ',
            'es_GT',
            'es_HN',
            'es_IC',
            'es_MX',
            'es_NI',
            'es_PA',
            'es_PE',
            'es_PH',
            'es_PR',
            'es_PY',
            'es_SV',
            'es_US',
            'es_UY',
            'es_VE',
            'et',
            'et_EE',
            'ewo',
            'ff',
            'ff_CM',
            'ff_GN',
            'ff_MR',
            'ff_SN',
            'fil',
            'fil_PH',
            'fo',
            'fo_DK',
            'fo_FO',
            'fr',
            'fr_BE',
            'fr_BF',
            'fr_BI',
            'fr_BJ',
            'fr_BL',
            'fr_CA',
            'fr_CD',
            'fr_CF',
            'fr_CG',
            'fr_CH',
            'fr_CI',
            'fr_CM',
            'fr_DJ',
            'fr_DZ',
            'fr_FR',
            'fr_GA',
            'fr_GF',
            'fr_GN',
            'fr_GP',
            'fr_GQ',
            'fr_HT',
            'fr_KM',
            'fr_LU',
            'fr_MA',
            'fr_MC',
            'fr_MF',
            'fr_MG',
            'fr_ML',
            'fr_MQ',
            'fr_MR',
            'fr_MU',
            'fr_NC',
            'fr_NE',
            'fr_PF',
            'fr_PM',
            'fr_RE',
            'fr_RW',
            'fr_SC',
            'fr_SN',
            'fr_SY',
            'fr_TD',
            'fr_TG',
            'fr_TN',
            'fr_VU',
            'fr_WF',
            'fr_YT',
            'fy',
            'fy_NL',
            'ga',
            'ga_IE',
            'gd',
            'gd_GB',
            'gez',
            'gez_ER',
            'gez_ET',
            'gl',
            'gl_ES',
            'guz',
            'gv',
            'gv_GB',
            'ha',
            'ha_GH',
            'ha_NE',
            'ha_NG',
            'hak',
            'hak_TW',
            'haw',
            'he',
            'he_IL',
            'hif',
            'hif_FJ',
            'hne',
            'hne_IN',
            'hr',
            'hr_BA',
            'hr_HR',
            'hsb',
            'hsb_DE',
            'ht',
            'ht_HT',
            'hy',
            'hy_AM',
            'ia',
            'ia_FR',
            'id',
            'id_ID',
            'ig',
            'ig_NG',
            'ii',
            'ik',
            'ik_CA',
            'in',
            'it',
            'it_CH',
            'it_IT',
            'it_SM',
            'it_VA',
            'iu',
            'iu_CA',
            'iw',
            'ja',
            'ja_JP',
            'jgo',
            'jmc',
            'jv',
            'kab',
            'kab_DZ',
            'kam',
            'kde',
            'kea',
            'khq',
            'ki',
            'kk',
            'kk_KZ',
            'kkj',
            'kl',
            'kl_GL',
            'kln',
            'km',
            'km_KH',
            'kok',
            'kok_IN',
            'ks',
            'ks_IN',
            'ks_IN@devanagari',
            'ksb',
            'ksf',
            'ksh',
            'kw',
            'kw_GB',
            'ky',
            'ky_KG',
            'lag',
            'lg',
            'lg_UG',
            'li',
            'li_NL',
            'lij',
            'lij_IT',
            'lkt',
            'ln',
            'ln_AO',
            'ln_CD',
            'ln_CF',
            'ln_CG',
            'lo',
            'lo_LA',
            'lrc',
            'lrc_IQ',
            'lt',
            'lt_LT',
            'lu',
            'luo',
            'luy',
            'lzh',
            'lzh_TW',
            'mag',
            'mag_IN',
            'mai',
            'mai_IN',
            'mas',
            'mas_TZ',
            'mer',
            'mfe',
            'mfe_MU',
            'mg',
            'mg_MG',
            'mgh',
            'mgo',
            'mhr',
            'mhr_RU',
            'mi',
            'mi_NZ',
            'miq',
            'miq_NI',
            'mjw',
            'mjw_IN',
            'mk',
            'mk_MK',
            'mni',
            'mni_IN',
            'mo',
            'ms',
            'ms_BN',
            'ms_MY',
            'ms_SG',
            'mt',
            'mt_MT',
            'mua',
            'mzn',
            'nan',
            'nan_TW',
            'nan_TW@latin',
            'naq',
            'nb',
            'nb_NO',
            'nb_SJ',
            'nd',
            'nds',
            'nds_DE',
            'nds_NL',
            'ne_IN',
            'nhn',
            'nhn_MX',
            'niu',
            'niu_NU',
            'nl',
            'nl_AW',
            'nl_BE',
            'nl_BQ',
            'nl_CW',
            'nl_NL',
            'nl_SR',
            'nl_SX',
            'nmg',
            'nn',
            'nn_NO',
            'nnh',
            'no',
            'nr',
            'nr_ZA',
            'nso',
            'nso_ZA',
            'nus',
            'nyn',
            'oc',
            'oc_FR',
            'om',
            'om_ET',
            'om_KE',
            'os',
            'os_RU',
            'pa_Arab',
            'pa_Guru',
            'pl',
            'pl_PL',
            'prg',
            'pt',
            'pt_AO',
            'pt_BR',
            'pt_CH',
            'pt_CV',
            'pt_GQ',
            'pt_GW',
            'pt_LU',
            'pt_MO',
            'pt_MZ',
            'pt_PT',
            'pt_ST',
            'pt_TL',
            'qu',
            'qu_BO',
            'qu_EC',
            'quz',
            'quz_PE',
            'raj',
            'raj_IN',
            'rm',
            'rn',
            'ro',
            'ro_MD',
            'ro_RO',
            'rof',
            'ru',
            'ru_BY',
            'ru_KG',
            'ru_KZ',
            'ru_MD',
            'ru_RU',
            'ru_UA',
            'rw',
            'rw_RW',
            'rwk',
            'sa',
            'sa_IN',
            'sah',
            'sah_RU',
            'saq',
            'sat',
            'sat_IN',
            'sbp',
            'sd',
            'sd_IN',
            'sd_IN@devanagari',
            'se',
            'se_FI',
            'se_NO',
            'se_SE',
            'seh',
            'ses',
            'sg',
            'sgs',
            'sgs_LT',
            'shi',
            'shi_Latn',
            'shi_Tfng',
            'shn',
            'shn_MM',
            'shs',
            'shs_CA',
            'sid',
            'sid_ET',
            'sl',
            'sl_SI',
            'sm',
            'sm_WS',
            'smn',
            'sn',
            'so',
            'so_DJ',
            'so_ET',
            'so_KE',
            'so_SO',
            'sq',
            'sq_AL',
            'sq_MK',
            'sq_XK',
            'sr',
            'sr_Cyrl',
            'sr_Cyrl_BA',
            'sr_Cyrl_ME',
            'sr_Cyrl_XK',
            'sr_Latn',
            'sr_Latn_BA',
            'sr_Latn_ME',
            'sr_Latn_XK',
            'sr_ME',
            'sr_RS',
            'sr_RS@latin',
            'ss',
            'ss_ZA',
            'st',
            'st_ZA',
            'sv',
            'sv_AX',
            'sv_FI',
            'sv_SE',
            'sw',
            'sw_CD',
            'sw_KE',
            'sw_TZ',
            'sw_UG',
            'szl',
            'szl_PL',
            'ta',
            'ta_IN',
            'ta_LK',
            'tcy',
            'tcy_IN',
            'teo',
            'teo_KE',
            'tet',
            'tg',
            'tg_TJ',
            'th',
            'th_TH',
            'the',
            'the_NP',
            'ti',
            'ti_ER',
            'ti_ET',
            'tk',
            'tk_TM',
            'tlh',
            'tn',
            'tn_ZA',
            'to',
            'to_TO',
            'tpi',
            'tpi_PG',
            'tr',
            'tr_TR',
            'ts',
            'ts_ZA',
            'tt_RU@iqtelif',
            'twq',
            'tzl',
            'tzm',
            'tzm_Latn',
            'ug',
            'ug_CN',
            'uk',
            'uk_UA',
            'unm',
            'unm_US',
            'ur',
            'ur_IN',
            'ur_PK',
            'uz_Arab',
            'vai',
            'vai_Vaii',
            've',
            've_ZA',
            'vi',
            'vi_VN',
            'vo',
            'vun',
            'wa',
            'wa_BE',
            'wae',
            'wae_CH',
            'wal',
            'wal_ET',
            'xh',
            'xh_ZA',
            'xog',
            'yav',
            'yi',
            'yi_US',
            'yo',
            'yo_BJ',
            'yo_NG',
            'yue',
            'yue_HK',
            'yue_Hans',
            'yue_Hant',
            'yuw',
            'yuw_PG',
            'zh',
            'zh_CN',
            'zh_HK',
            'zh_Hans',
            'zh_Hans_HK',
            'zh_Hans_MO',
            'zh_Hans_SG',
            'zh_Hant',
            'zh_Hant_HK',
            'zh_Hant_MO',
            'zh_Hant_TW',
            'zh_MO',
            'zh_SG',
            'zh_TW',
            'zh_YUE',
            'zu',
            'zu_ZA',
        ];

        return array_combine(
            $locales,
            array_map(
                static fn (string $locale) => [$locale],
                $locales,
            ),
        );
    }
}
