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
use Carbon\Translator;
use Tests\AbstractTestCase;

class IsoFormatTest extends AbstractTestCase
{
    /**
     * @dataProvider dateClasses
     */
    public function testIsoFormatWithLiteralsAndLocaleMacros(string $class): void
    {
        $date = new $class('2020-01-01 12:34:56', 'UTC');
        /** @var CarbonInterface $date */
        $date = $date->locale('fr');

        $this->assertSame(
            'é [x] mercredi 1 janvier 2020 12:34 Y 2020-01-01 12:34:56 à',
            $date->isoFormat('\é [[x]] LLLL \Y YYYY-MM-DD HH:mm:ss à')
        );
        $this->assertSame('1er', $date->isoFormat('Do'));
        $this->assertSame('01/01/2020', $date->isoFormat('L'));
        $this->assertSame('1 janv. 2020', $date->isoFormat('ll'));
        $this->assertSame('2020', $date->isoFormat('YYYY\\'));
        $this->assertSame('YYYY', $date->isoFormat('[YYYY'));
    }

    /**
     * @dataProvider dateClasses
     */
    public function testIsoFormatWithCustomLocaleMacros(string $class): void
    {
        /** @var CarbonInterface $date */
        $date = new $class('2020-01-01 12:34:56', 'UTC');
        $translator = new Translator('en');
        $translator->setTranslations([
            'formats' => [
                'L' => 'YYYY LT',
                'LL' => 'YY',
                'LLL' => 'éYYYY',
                'LLLL' => 'LT',
                'LT' => 'HH:mm',
            ],
        ]);
        $date->setLocalTranslator($translator);

        $this->assertSame('2020 12:34', $date->isoFormat('L'));
        $this->assertSame('2020', $date->isoFormat('LLYY'));
        $this->assertSame('L2020', $date->isoFormat('LLL'));
        $this->assertSame('LT', $date->isoFormat('LLLL'));
    }

    /**
     * @dataProvider dateClasses
     */
    public function testTranslatedFormatWithMultibyteLiterals(string $class): void
    {
        /** @var CarbonInterface $date */
        $date = new $class('2020-01-01 12:34:56', 'UTC');
        $date = $date->locale('fr');

        $this->assertSame('mercredi 1 janvier 2020 à 12h34 (é\\)', $date->translatedFormat('l j F Y \à G\hi (é\\\\)'));
        $this->assertSame('ééé 2020', $date->translatedFormat('ééé Y'));
        $this->assertSame('2020', $date->translatedFormat('Y\\'));
    }

    /**
     * @dataProvider dateClasses
     */
    public function testTranslatedFormatOmitsEscapedCharactersFromLocaleContext(string $class): void
    {
        /** @var CarbonInterface $date */
        $date = new $class('2020-01-01 12:34:56', 'UTC');
        $date = $date->locale('ka');

        $this->assertSame('xოთხშაბათი', $date->translatedFormat('\xl'));
        $this->assertSame('éოთხშაბათი', $date->translatedFormat('\él'));
        $this->assertSame('📅ოთხშაბათი', $date->translatedFormat('\📅l'));
    }

    public function dateClasses(): array
    {
        return [
            'mutable' => [Carbon::class],
            'immutable' => [CarbonImmutable::class],
        ];
    }
}
