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

use Carbon\Carbon;
use Carbon\CarbonInterval;
use Carbon\Exceptions\LocalSettingSafetyException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AbstractTestCase;

class SerializationSafetyTest extends AbstractTestCase
{
    public static function getUnsafeLocalSettings(): array
    {
        return [
            'formatFunction' => ['formatFunction', 'strtoupper'],
            'macros' => ['macros', ['foo' => 'strtoupper']],
            'genericMacros' => ['genericMacros', ['strtoupper']],
            'toJsonFormat' => ['toJsonFormat', [Carbon::class, 'parse']],
        ];
    }

    #[DataProvider('getUnsafeLocalSettings')]
    public function testLocalSettingsSafetyProtectionOn(string $setting, mixed $value): void
    {
        $this->expectException(LocalSettingSafetyException::class);
        $this->expectExceptionMessage(
            "For safety reason, unserializing Carbon\\CarbonInterval objects with the $setting setting is disallowed.",
        );

        unserialize(serialize(CarbonInterval::days(2)->settings([$setting => $value])));
    }

    #[DataProvider('getUnsafeLocalSettings')]
    public function testLocalSettingsSafetyProtectionOff(string $setting, mixed $value): void
    {
        $string = serialize(CarbonInterval::days(2)->settings([$setting => $value]));

        /** @var CarbonInterval $interval */
        $interval = LocalSettingSafetyException::allow(static fn () => unserialize($string));

        $this->assertSame($value, $interval->getSettings()[$setting] ?? null);
        $this->assertSame(2, $interval->d);
    }

    #[DataProvider('getUnsafeLocalSettings')]
    public function testLocalSettingsSafetyProtectionSkip(string $setting, mixed $value): void
    {
        $string = serialize(CarbonInterval::days(2)->settings([
            $setting => $value,
            'toStringFormat' => '%d days',
        ]));

        /** @var CarbonInterval $interval */
        $interval = LocalSettingSafetyException::skip(static fn () => unserialize($string));

        $this->assertArrayNotHasKey($setting, $interval->getSettings());
        $this->assertSame('%d days', $interval->getSettings()['toStringFormat'] ?? null);
        $this->assertSame(2, $interval->d);
        $this->assertFalse(LocalSettingSafetyException::isSkipping());
    }
}
