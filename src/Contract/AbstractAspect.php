<?php

namespace X2nx\WebmanAop\Contract;

use X2nx\WebmanAop\JoinPoint;

/**
 * Abstract aspect base class
 * Provides default implementations, subclasses only need to override required methods
 */
abstract class AbstractAspect implements AspectInterface
{
    public function before(JoinPoint $joinPoint): void
    {
    }

    public function after(JoinPoint $joinPoint): void
    {
    }

    public function around(JoinPoint $joinPoint, callable $proceed): mixed
    {
        return $proceed();
    }

    public function afterReturning(JoinPoint $joinPoint, mixed $result): void
    {
    }

    public function afterThrowing(JoinPoint $joinPoint, \Throwable $exception): void
    {
    }
}
