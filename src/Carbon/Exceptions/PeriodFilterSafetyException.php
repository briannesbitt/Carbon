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

use Carbon\Traits\TogglableDetection;
use RuntimeException as BaseRuntimeException;
use Throwable;

final class PeriodFilterSafetyException extends BaseRuntimeException implements RuntimeException
{
    use TogglableDetection;

    /**
     * The kind of filter rejected.
     *
     * @var string
     */
    public $disallowedFilter;

    /**
     * Constructor.
     *
     * @param string         $disallowedFilter
     * @param int            $code
     * @param Throwable|null $previous
     */
    public function __construct(string $disallowedFilter, int $code = 0, ?Throwable $previous = null)
    {
        $this->disallowedFilter = $disallowedFilter;

        parent::__construct(
            "For safety reason, unserializing CarbonPeriod objects with $disallowedFilter is disallowed.\n".
            "If your serialized string is fully safe and you're sure you want to allow them, wrap the unserialization".
            ' into $result = PeriodFilterSafetyException::allow(static function () use ($data) { return unserialize($data); })',
            $code,
            $previous
        );
    }
}
