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

namespace Carbon\Traits;

trait TogglableDetection
{
    /**
     * @var bool
     */
    private static $detectionEnabled = true;

    public static function isDetectionEnabled(): bool
    {
        return self::$detectionEnabled;
    }

    /**
     * Run the given action with the detection disabled.
     *
     * @param callable $action
     *
     * @return mixed
     */
    public static function allow(callable $action)
    {
        $previous = self::$detectionEnabled;
        self::$detectionEnabled = false;

        try {
            return $action();
        } finally {
            self::$detectionEnabled = $previous;
        }
    }
}
