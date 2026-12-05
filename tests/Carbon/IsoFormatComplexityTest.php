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
use PHPUnit\Framework\Attributes\Group;
use Tests\AbstractTestCase;

/**
 * isoFormat() and translatedFormat() must stay linear in the length of the
 * format string, so that a long user-chosen format cannot pin a worker.
 */
class IsoFormatComplexityTest extends AbstractTestCase
{
    #[Group('performance')]
    public function testIsoFormatIsLinearInTheFormatLength(): void
    {
        $date = Carbon::parse('2020-01-01 12:34:56');
        // 16 000 one-letter units (16 KiB): ~6 s on 3.15.1 because the format string is
        // rebuilt for every unit; milliseconds when the output is appended instead.
        $format = str_repeat('x', 16_000);

        $start = microtime(true);
        $result = $date->isoFormat($format);
        $elapsed = microtime(true) - $start;

        $this->assertSame(str_repeat($date->isoFormat('x'), 16_000), $result);
        $this->assertLessThan(
            1.0,
            $elapsed,
            \sprintf('isoFormat() took %.2f s for a %d-byte format, the loop is super-linear.', $elapsed, \strlen($format)),
        );
    }

    #[Group('performance')]
    public function testIsoFormatMacroExpansionIsLinearInTheFormatLength(): void
    {
        $date = Carbon::parse('2020-01-01 12:34:56');
        // 2 000 "LLLL" macro-formats (8 KiB): ~3.5 s on 3.15.1.
        $format = str_repeat('LLLL ', 2_000);

        $start = microtime(true);
        $result = $date->isoFormat($format);
        $elapsed = microtime(true) - $start;

        $this->assertSame(str_repeat('Wednesday, January 1, 2020 12:34 PM ', 2_000), $result);
        $this->assertLessThan(
            1.0,
            $elapsed,
            \sprintf('isoFormat() took %.2f s for %d macro-formats, the expansion is super-linear.', $elapsed, 2_000),
        );
    }

    #[Group('performance')]
    public function testTranslatedFormatIsLinearInTheFormatLength(): void
    {
        $date = Carbon::parse('2020-01-01 12:34:56');
        // 32 000 multibyte literals (64 KiB): ~5 s on 3.15.1, milliseconds when linear.
        $format = str_repeat('é', 32_000);

        $start = microtime(true);
        $result = $date->translatedFormat($format);
        $elapsed = microtime(true) - $start;

        $this->assertSame($format, $result);
        $this->assertLessThan(
            1.0,
            $elapsed,
            \sprintf('translatedFormat() took %.2f s for a %d-byte format, the loop is super-linear.', $elapsed, \strlen($format)),
        );
    }

    public function testIsoFormatKeepsItsSemanticsForMultibyteEscapesAndMacros(): void
    {
        $date = Carbon::parse('2020-01-01 12:34:56')->locale('fr');

        // Escaped multibyte character, bracket literals, nested macro and plain units
        // on the same string: the output must not change when the loop is rewritten.
        $this->assertSame(
            'é [x] mercredi 1 janvier 2020 12:34 Y 2020-01-01 12:34:56 à',
            $date->isoFormat('\é [[x]] LLLL \Y YYYY-MM-DD HH:mm:ss à'),
        );
        $this->assertSame('1er', $date->isoFormat('Do'));
        $this->assertSame('01/01/2020', $date->isoFormat('L'));
        $this->assertSame('1 janv. 2020', $date->isoFormat('ll'));
        // Unterminated escape and unterminated bracket are kept as before.
        $this->assertSame('2020', $date->isoFormat('YYYY\\'));
        $this->assertSame('YYYY', $date->isoFormat('[YYYY'));
    }

    public function testTranslatedFormatKeepsItsSemanticsForMultibyteLiterals(): void
    {
        $date = Carbon::parse('2020-01-01 12:34:56')->locale('fr');

        $this->assertSame('mercredi 1 janvier 2020 à 12h34 (é\\)', $date->translatedFormat('l j F Y \à G\hi (é\\\\)'));
        $this->assertSame('ééé 2020', $date->translatedFormat('ééé Y'));
    }
}
