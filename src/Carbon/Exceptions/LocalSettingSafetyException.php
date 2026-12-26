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

namespace Carbon\Exceptions;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\Traits\TogglableDetection;
use RuntimeException as BaseRuntimeException;
use Throwable;

final class LocalSettingSafetyException extends BaseRuntimeException implements RuntimeException
{
    use TogglableDetection;

    /**
     * Local settings which can hold a callable, mapped to their public setting name.
     */
    private const UNSAFE_SETTINGS = [
        'localSerializer' => 'toJsonFormat',
        'localMacros' => 'macros',
        'localGenericMacros' => 'genericMacros',
        'localFormatFunction' => 'formatFunction',
    ];

    /**
     * @var bool
     */
    private static $skipping = false;

    /**
     * The class of the object being unserialized.
     *
     * @var string
     */
    public $className;

    /**
     * The public name of the disallowed setting.
     *
     * @var string
     */
    public $disallowedSetting;

    /**
     * Constructor.
     *
     * @param string         $className
     * @param string         $disallowedSetting
     * @param int            $code
     * @param Throwable|null $previous
     */
    public function __construct(string $className, string $disallowedSetting, int $code = 0, ?Throwable $previous = null)
    {
        $this->className = $className;
        $this->disallowedSetting = $disallowedSetting;

        parent::__construct(
            "For safety reason, unserializing $className objects with the $disallowedSetting setting is disallowed.\n".
            "If your serialized string is fully safe and you're sure you want to allow it, wrap the unserialization".
            ' into $result = LocalSettingSafetyException::allow(static function () use ($data) { return unserialize($data); })'."\n".
            'Or to unserialize the object without this setting, use'.
            ' $result = LocalSettingSafetyException::skip(static function () use ($data) { return unserialize($data); })',
            $code,
            $previous
        );
    }

    public static function isSkipping(): bool
    {
        return self::$skipping;
    }

    /**
     * Run the given action, dropping unsafe local settings from unserialized objects instead of throwing.
     *
     * @param callable $action
     *
     * @return mixed
     */
    public static function skip(callable $action)
    {
        $previous = self::$skipping;
        self::$skipping = true;

        try {
            return $action();
        } finally {
            self::$skipping = $previous;
        }
    }

    /**
     * Return the given local settings (property name => value) without the unsafe ones if skipping,
     * throw if any is present and detection is enabled.
     *
     * @param array<string, mixed> $settings
     * @param string               $className
     *
     * @throws self
     *
     * @return array<string, mixed>
     */
    public static function filter(array $settings, string $className): array
    {
        if (!self::isDetectionEnabled()) {
            return $settings;
        }

        foreach ($settings as $property => $value) {
            if ($value === null || !isset(self::UNSAFE_SETTINGS[$property]) || self::isSafeSetting($property, $value)) {
                continue;
            }

            if (self::$skipping) {
                unset($settings[$property]);

                continue;
            }

            throw new self($className, self::UNSAFE_SETTINGS[$property]);
        }

        return $settings;
    }

    /**
     * Return the names of the properties that can hold an unsafe local setting.
     *
     * @return string[]
     */
    public static function getUnsafeProperties(): array
    {
        return array_keys(self::UNSAFE_SETTINGS);
    }

    private static function isSafeSetting(string $property, $value): bool
    {
        switch ($property) {
            case 'localSerializer':
                // String serializers are formats, they are not called
                return \is_string($value) || self::isCarbonStaticCallable($value);
            case 'localFormatFunction':
                // format() resolves strings naming a method of the date as [$this, $method]
                return (\is_string($value) && method_exists(Carbon::class, $value))
                    || self::isCarbonStaticCallable($value);
            default:
                return false;
        }
    }

    private static function isCarbonStaticCallable($value): bool
    {
        return \is_array($value)
            && \count($value) === 2
            && \is_string($value[0] ?? null)
            && \is_string($value[1] ?? null)
            && is_a($value[0], CarbonInterface::class, true);
    }
}
