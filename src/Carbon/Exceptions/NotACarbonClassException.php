<?php

/**
 * This file is part of the Carbon package.
 *
 * (c) Brian Nesbitt <brian@nesbot.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Carbon\Exceptions;

use Carbon\CarbonInterface;
use Carbon\Traits\TogglableDetection;
use InvalidArgumentException as BaseInvalidArgumentException;
use Throwable;

class NotACarbonClassException extends BaseInvalidArgumentException implements InvalidArgumentException
{
    use TogglableDetection;

    /**
     * The className.
     *
     * @var string
     */
    protected $className;

    /**
     * Constructor.
     *
     * @param string         $className
     * @param int            $code
     * @param Throwable|null $previous
     */
    public function __construct($className, $code = 0, ?Throwable $previous = null)
    {
        $this->className = $className;

        parent::__construct(\sprintf('Given class does not implement %s: %s', CarbonInterface::class, $className), $code, $previous);
    }

    /**
     * Throw if the given value is not the name of a class implementing CarbonInterface,
     * unless the detection is disabled.
     *
     * @param mixed $className
     *
     * @throws self
     */
    public static function expectCarbonInterface($className): void
    {
        if (!self::$detectionEnabled || (\is_string($className) && is_a($className, CarbonInterface::class, true))) {
            return;
        }

        $exception = new self(\is_string($className) ? $className : \gettype($className));
        $exception->message .= "\nBehavior can be unpredictable and unsecure ".
            "(in particular if you are unserializing data from a source you can't fully trust)\n".
            "But if you're sure you want to allow it use \$result = ".
            'NotACarbonClassException::allow(static function () use ($data) { return unserialize($data); })';

        throw $exception;
    }

    /**
     * Get the className.
     *
     * @return string
     */
    public function getClassName(): string
    {
        return $this->className;
    }
}
