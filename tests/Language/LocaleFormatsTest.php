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

namespace Tests\Language;

use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AbstractTestCase;

class LocaleFormatsTest extends AbstractTestCase
{
    public function testTurkishOrdinalsEndingInForty(): void
    {
        $date = Carbon::parse('2025-01-01')->locale('tr');

        $this->assertSame("40'ıncı", $date->dayOfYear(40)->ordinal('dayOfYear'));
        $this->assertSame("140'ıncı", $date->dayOfYear(140)->ordinal('dayOfYear'));
    }

    public function testFormatsHaveNoCldrOnlyLetters()
    {
        $invalid = [];

        foreach (glob(__DIR__.'/../../src/Carbon/Lang/*.php') as $file) {
            $locale = basename($file, '.php');
            $date = Carbon::parse('2026-09-30 14:05')->locale($locale);

            if ($date->locale !== $locale) {
                continue;
            }

            $formats = $date->getIsoFormats();

            foreach ($date->getCalendarFormats() as $key => $format) {
                $formats["calendar.$key"] = $format;
            }

            foreach (array_filter($formats, 'is_string') as $key => $format) {
                // Letters inside [...] or after \ are literal text
                $tokens = preg_replace('/\[[^\]]*]|\\\\./u', '', $format);

                // y and N are CLDR pattern letters (year, era) and isoFormat() era tokens:
                // they are left out of locale defaults, which stay in the calendar year
                if (preg_match('/[yN]/', $tokens)) {
                    $invalid[] = "$locale $key: $format";
                }
            }
        }

        $this->assertSame([], $invalid);
    }

    public function testTranslationsDoNotMixAlphabetsInAWord()
    {
        $invalid = [];

        foreach (glob(__DIR__.'/../../src/Carbon/Lang/*.php') as $file) {
            $locale = basename($file, '.php');
            $translations = include $file;

            array_walk_recursive($translations, static function ($value) use ($locale, &$invalid) {
                if (!\is_string($value)) {
                    return;
                }

                // :count, :time... are placeholders, not words
                $text = preg_replace('/:[a-z]+/', '', $value);

                foreach (preg_split('/[^\p{L}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    // Ossetian commonly writes æ with the Latin letter
                    $letters = str_replace(['æ', 'Æ'], '', $word);
                    $alphabets = array_filter([
                        preg_match('/(?![\p{Cyrillic}\p{Greek}])\p{Latin}/u', $letters),
                        preg_match('/(?![\p{Latin}\p{Greek}])\p{Cyrillic}/u', $letters),
                        preg_match('/(?![\p{Latin}\p{Cyrillic}])\p{Greek}/u', $letters),
                    ]);

                    if (\count($alphabets) > 1) {
                        $invalid[] = "$locale: $word";
                    }
                }
            });
        }

        $this->assertSame([], array_values(array_unique($invalid)));
    }

    public function testDayAndMonthNamesAreDistinct()
    {
        $duplicates = [];

        foreach (glob(__DIR__.'/../../src/Carbon/Lang/*.php') as $file) {
            $locale = basename($file, '.php');
            $date = Carbon::parse('2026-01-04')->locale($locale);

            if ($date->locale !== $locale) {
                continue;
            }

            $names = [
                'dddd' => array_map(static fn (int $day) => $date->copy()->addDays($day)->isoFormat('dddd'), range(0, 6)),
                'ddd' => array_map(static fn (int $day) => $date->copy()->addDays($day)->isoFormat('ddd'), range(0, 6)),
                'MMMM' => array_map(static fn (int $month) => $date->copy()->month($month)->isoFormat('MMMM'), range(1, 12)),
                'MMM' => array_map(static fn (int $month) => $date->copy()->month($month)->isoFormat('MMM'), range(1, 12)),
            ];

            foreach ($names as $format => $list) {
                if (\count(array_unique(array_map('mb_strtolower', $list))) !== \count($list)) {
                    $duplicates[] = "$locale $format: ".implode(', ', $list);
                }
            }
        }

        $this->assertSame([], $duplicates);
    }

    public static function dataForCldrFormats(): array
    {
        return [
            ['es_PH', 'L', '30/9/26'],
            ['fo_DK', 'L', '30.09.26'],
            ['hr_BA', 'L', '30. 9. 26.'],
            ['ms_BN', 'L', '30/09/26'],
            ['ms_SG', 'L', '30/09/26'],
            ['ne_IN', 'L', '26/9/30'],
            ['nnh', 'L', '30/09/26'],
            ['pa_Guru', 'L', '30/9/26'],
            ['sr_Cyrl_BA', 'L', '30.9.26.'],
            ['sr_Cyrl_XK', 'L', '30.9.26.'],
            ['sr_Latn_BA', 'L', '30.9.26.'],
            ['sr_Latn_XK', 'L', '30.9.26.'],
            ['ta_MY', 'L', '30/9/26'],
            ['ta_SG', 'L', '30/9/26'],
            ['uz_Cyrl', 'L', '30/09/26'],
            ['fur', 'LL', '30 di setembar dal 2026'],
            ['fur_IT', 'LLL', '30 di set 14:05'],
            ['fur_IT', 'LLLL', '30 di setembar dal 2026 14:05'],
            ['ps', 'L', '2026/9/30'],
            ['ps_AF', 'L', '2026/9/30'],
            ['seh', 'LL', '30 de Set de 2026'],
            ['seh', 'LLLL', 'Chitatu, 30 de Setembro de 2026 14:05'],
            ['en_ISO', 'L', '2026-09-30'],
            ['ii', 'L', '2026-09-30'],
            ['mgo', 'L', '2026-09-30'],
            ['mzn', 'L', '2026-09-30'],
            ['prg', 'L', '2026-09-30'],
            ['sn', 'L', '2026-09-30'],
            ['sv_AX', 'L', '2026-09-30'],
            ['uz_Arab', 'L', '2026-09-30'],
            ['vo', 'L', '2026-09-30'],
            ['ms_BN', 'LLLL', '30 September 2026, 2:05 p'],
            ['om', 'LL', '30-Ful-2026'],
            ['om', 'LLL', '30 Fuulbana 2026 14:05'],
            ['om_ET', 'LL', '30-Ful-2026'],
            ['om_KE', 'LLL', '30 Fuulbana 2026 14:05'],
        ];
    }

    #[DataProvider('dataForCldrFormats')]
    public function testCldrFormatsUseIsoTokens(string $locale, string $format, string $expected)
    {
        $this->assertSame($expected, Carbon::parse('2026-09-30 14:05')->locale($locale)->isoFormat($format));
    }
}
