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

namespace Tests\CarbonPeriod;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Carbon\CarbonPeriodImmutable;
use Carbon\Exceptions\LocalSettingSafetyException;
use Carbon\Exceptions\NotACarbonClassException;
use Carbon\Exceptions\PeriodFilterSafetyException;
use DateTime;
use Tests\AbstractTestCase;

class SerializationSafetyBackportTest extends AbstractTestCase
{
    public function testBuiltInFiltersAreAllowed()
    {
        $period = CarbonPeriod::create('2026-09-01', '2026-09-03');
        $recurrences = CarbonPeriodImmutable::create('2026-09-01', 3);

        $this->assertSame(['2026-09-01', '2026-09-02', '2026-09-03'], $this->getDates(unserialize(serialize($period))));
        $this->assertSame(['2026-09-01', '2026-09-02', '2026-09-03'], $this->getDates(unserialize(serialize($recurrences))));
    }

    public function testFiltersSafetyProtectionOn()
    {
        $this->expectException(PeriodFilterSafetyException::class);
        $this->expectExceptionMessage(
            "For safety reason, unserializing CarbonPeriod objects with custom filters is disallowed.\n".
            "If your serialized string is fully safe and you're sure you want to allow them, wrap the unserialization".
            ' into $result = PeriodFilterSafetyException::allow(static function () use ($data) { return unserialize($data); })'
        );

        $period = CarbonPeriod::create('2026-09-01', '2026-09-20')->setFilters([['strtoupper', null]]);

        unserialize(serialize($period));
    }

    public function testFiltersSafetyProtectionForNonDateObjects()
    {
        $this->expectException(PeriodFilterSafetyException::class);
        $this->expectExceptionMessage(
            'For safety reason, unserializing CarbonPeriod objects with filters not referring to date method is disallowed.'
        );

        $period = CarbonPeriodImmutable::create('2026-09-01', '2026-09-20')
            ->setFilters([[[PeriodFilterSafetyException::class, 'allow'], null]]);

        unserialize(serialize($period));
    }

    public function testFiltersSafetyProtectionOff()
    {
        $filters = [['strtoupper', null]];
        $string = serialize(CarbonPeriod::create('2026-09-01', '2026-09-20')->setFilters($filters));

        $period = PeriodFilterSafetyException::allow(static function () use ($string) {
            return unserialize($string);
        });

        $this->assertSame($filters, $period->getFilters());
        $this->assertTrue(PeriodFilterSafetyException::isDetectionEnabled());
    }

    public function testNotACarbonClassExceptionOn()
    {
        $this->expectException(NotACarbonClassException::class);
        $this->expectExceptionMessage(
            "Given class does not implement Carbon\\CarbonInterface: DateTime\n".
            "Behavior can be unpredictable and unsecure (in particular if you are unserializing data from a source you can't fully trust)\n".
            "But if you're sure you want to allow it use \$result = NotACarbonClassException::allow(static function () use (\$data) { return unserialize(\$data); })"
        );

        unserialize($this->getSerializedPeriodWithDateClass('s:8:"DateTime"'));
    }

    public function testNotACarbonClassExceptionOff()
    {
        $string = $this->getSerializedPeriodWithDateClass('s:8:"DateTime"');

        $period = NotACarbonClassException::allow(static function () use ($string) {
            return unserialize($string);
        });

        $this->assertSame(DateTime::class, $period->getDateClass());
        $this->assertTrue(NotACarbonClassException::isDetectionEnabled());
    }

    public function testNotACarbonClassExceptionForNonStringValue()
    {
        $this->expectException(NotACarbonClassException::class);
        $this->expectExceptionMessage('Given class does not implement Carbon\\CarbonInterface: integer');

        unserialize($this->getSerializedPeriodWithDateClass('i:0'));
    }

    public function testSetDateClassStaysStrict()
    {
        $this->expectException(NotACarbonClassException::class);
        $this->expectExceptionMessage('Given class does not implement Carbon\\CarbonInterface: DateTime');

        NotACarbonClassException::allow(static function () {
            return CarbonPeriod::create('2026-09-01', '2026-09-20')->setDateClass(DateTime::class);
        });
    }

    public static function dataForUnsafeLocalSettings(): array
    {
        return [
            'formatFunction' => ['formatFunction', 'strtoupper'],
            'formatFunction non-Carbon static' => ['formatFunction', [DateTime::class, 'createFromFormat']],
            'macros' => ['macros', ['foo' => 'strtoupper']],
            'genericMacros' => ['genericMacros', ['strtoupper']],
            'toJsonFormat' => ['toJsonFormat', [DateTime::class, 'createFromFormat']],
        ];
    }

    public static function dataForSafeLocalSettings(): array
    {
        return [
            'formatFunction method name' => ['formatFunction', 'isoFormat'],
            'formatFunction Carbon static' => ['formatFunction', [Carbon::class, 'parse']],
            'toJsonFormat format' => ['toJsonFormat', 'Y-m-d'],
            'toJsonFormat Carbon static' => ['toJsonFormat', [CarbonImmutable::class, 'parse']],
        ];
    }

    /**
     * @dataProvider dataForUnsafeLocalSettings
     */
    public function testLocalSettingsSafetyProtectionOn(string $setting, $value)
    {
        $this->expectException(LocalSettingSafetyException::class);
        $this->expectExceptionMessage(
            "For safety reason, unserializing Carbon\\CarbonPeriod objects with the $setting setting is disallowed.\n".
            "If your serialized string is fully safe and you're sure you want to allow it, wrap the unserialization".
            ' into $result = LocalSettingSafetyException::allow(static function () use ($data) { return unserialize($data); })'."\n".
            'Or to unserialize the object without this setting, use'.
            ' $result = LocalSettingSafetyException::skip(static function () use ($data) { return unserialize($data); })'
        );

        unserialize(serialize(CarbonPeriod::create('2026-09-01', '2026-09-03')->settings([$setting => $value])));
    }

    /**
     * @dataProvider dataForUnsafeLocalSettings
     */
    public function testLocalSettingsSafetyProtectionOff(string $setting, $value)
    {
        $string = serialize(CarbonPeriod::create('2026-09-01', '2026-09-03')->settings([$setting => $value]));

        $period = LocalSettingSafetyException::allow(static function () use ($string) {
            return unserialize($string);
        });

        $this->assertSame($value, $period->getSettings()[$setting] ?? null);
        $this->assertSame('2026-09-03', $period->getEndDate()->rawFormat('Y-m-d'));
        $this->assertTrue(LocalSettingSafetyException::isDetectionEnabled());
    }

    /**
     * @dataProvider dataForUnsafeLocalSettings
     */
    public function testLocalSettingsSafetyProtectionSkip(string $setting, $value)
    {
        $string = serialize(CarbonPeriodImmutable::create('2026-09-01', '2026-09-03')->settings([
            $setting => $value,
            'toStringFormat' => 'd/m/Y',
        ]));

        $period = LocalSettingSafetyException::skip(static function () use ($string) {
            return unserialize($string);
        });

        $this->assertArrayNotHasKey($setting, $period->getSettings());
        $this->assertSame('d/m/Y', $period->getSettings()['toStringFormat'] ?? null);
        $this->assertSame(['2026-09-01', '2026-09-02', '2026-09-03'], $this->getDates($period));
        $this->assertFalse(LocalSettingSafetyException::isSkipping());
    }

    /**
     * @dataProvider dataForSafeLocalSettings
     */
    public function testLocalSettingsSafetyProtectionAllowsSafeValues(string $setting, $value)
    {
        $period = unserialize(serialize(CarbonPeriod::create('2026-09-01', '2026-09-03')->settings([$setting => $value])));

        $this->assertSame($value, $period->getSettings()[$setting] ?? null);
    }

    public function testLocalSettingsSafetyProtectionBlocksCallsOnIteratedDates()
    {
        $string = serialize(CarbonPeriod::create('2026-09-01', '2026-09-03')->settings(['formatFunction' => 'strtoupper']));

        $period = LocalSettingSafetyException::allow(static function () use ($string) {
            return unserialize($string);
        });

        // The setting reaches the iterated dates when explicitly allowed
        $this->assertSame('Y-M-D', $period->first()->format('Y-m-d'));

        $this->expectException(LocalSettingSafetyException::class);

        unserialize($string);
    }

    /**
     * @dataProvider dataForUnsafeLocalSettings
     */
    public function testLocalSettingsSafetyProtectionOnDateWakeup(string $setting, $value)
    {
        // Carbon::__wakeup() is only called by unserialize() on PHP < 7.4, when every property is restored,
        // it can't be called directly on PHP >= 8.5 as DateTime::__wakeup() is deprecated.
        $date = Carbon::parse('2026-09-01')->settings([$setting => $value]);

        $this->expectException(LocalSettingSafetyException::class);
        $this->expectExceptionMessage(
            "For safety reason, unserializing Carbon\\Carbon objects with the $setting setting is disallowed."
        );

        $this->rejectUnsafeLocalSettings($date);
    }

    /**
     * @dataProvider dataForUnsafeLocalSettings
     */
    public function testLocalSettingsSafetyProtectionSkipOnDateWakeup(string $setting, $value)
    {
        $date = CarbonImmutable::parse('2026-09-01')->settings([$setting => $value, 'toStringFormat' => 'Y-m-d']);

        LocalSettingSafetyException::skip(function () use ($date) {
            $this->rejectUnsafeLocalSettings($date);
        });

        $this->assertArrayNotHasKey($setting, $date->getSettings());
    }

    public function testDateWakeupKeepsSafeSettings()
    {
        $date = CarbonImmutable::parse('2026-09-01')->settings(['toJsonFormat' => 'Y-m-d', 'formatFunction' => 'isoFormat']);
        $this->rejectUnsafeLocalSettings($date);

        $this->assertSame('Y-m-d', $date->getSettings()['toJsonFormat'] ?? null);
        $this->assertSame('isoFormat', $date->getSettings()['formatFunction'] ?? null);
    }

    private function rejectUnsafeLocalSettings(CarbonInterface $date)
    {
        (function () {
            $this->rejectUnsafeLocalSettings();
        })->call($date);
    }

    private function getDates(CarbonPeriod $period): array
    {
        return array_map(static function (CarbonInterface $date) {
            return $date->rawFormat('Y-m-d');
        }, $period->toArray());
    }

    private function getSerializedPeriodWithDateClass(string $serializedDateClass): string
    {
        $string = serialize(CarbonPeriod::create('2026-09-01', '2026-09-20'));

        return str_replace('s:13:"Carbon\\Carbon"', $serializedDateClass, $string);
    }
}
