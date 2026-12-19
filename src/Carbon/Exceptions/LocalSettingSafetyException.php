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

    private static bool $skipping = false;

    public function __construct(
        public string $className,
        public string $disallowedSetting,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            "For safety reason, unserializing $className objects with the $disallowedSetting setting is disallowed.\n".
            "If your serialized string is fully safe and you're sure you want to allow it, wrap the unserialization".
            ' into $result = LocalSettingSafetyException::allow(static fn () => unserialize($data))'."\n".
            'Or to unserialize the object without this setting, use'.
            ' $result = LocalSettingSafetyException::skip(static fn () => unserialize($data))',
            $code,
            $previous,
        );
    }

    public static function isSkipping(): bool
    {
        return self::$skipping;
    }

    /**
     * Run the given action, dropping unsafe local settings from unserialized objects instead of throwing.
     */
    public static function skip(callable $action): mixed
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
     * Return the unserialized data without unsafe local settings if skipping,
     * throw if any is present and detection is enabled.
     *
     * @param array<array-key, mixed> $data
     *
     * @throws self
     *
     * @return array<array-key, mixed>
     */
    public static function filter(array $data, string $className): array
    {
        if (!self::isDetectionEnabled()) {
            return $data;
        }

        foreach ($data as $key => $value) {
            $property = \is_string($key) ? preg_replace('/^\0[^\0]*\0/', '', $key) : $key;

            if ($value === null || !isset(self::UNSAFE_SETTINGS[$property]) || self::isSafeSetting($property, $value)) {
                continue;
            }

            if (self::$skipping) {
                unset($data[$key]);

                continue;
            }

            throw new self($className, self::UNSAFE_SETTINGS[$property]);
        }

        return $data;
    }

    private static function isSafeSetting(string $property, mixed $value): bool
    {
        return match ($property) {
            // String serializers are formats, they are not called
            'localSerializer' => \is_string($value) || self::isCarbonStaticCallable($value),
            // format() resolves strings naming a method of the date as [$this, $method]
            'localFormatFunction' => (\is_string($value) && method_exists(Carbon::class, $value))
                || self::isCarbonStaticCallable($value),
            default => false,
        };
    }

    private static function isCarbonStaticCallable(mixed $value): bool
    {
        return \is_array($value)
            && \count($value) === 2
            && \is_string($value[0] ?? null)
            && \is_string($value[1] ?? null)
            && is_a($value[0], CarbonInterface::class, true);
    }
}
