<?php

namespace X2nx\WebmanAop\Contract;

use X2nx\WebmanAop\JoinPoint;

/**
 * Aspect interface
 * All aspect classes must implement this interface
 */
interface AspectInterface
{
    /**
     * Before advice - executed before target method execution
     *
     * @param JoinPoint $joinPoint
     * @return void
     */
    public function before(JoinPoint $joinPoint): void;

    /**
     * After advice - executed after target method execution (regardless of exceptions)
     *
     * @param JoinPoint $joinPoint
     * @return void
     */
    public function after(JoinPoint $joinPoint): void;

    /**
     * Around advice - controls target method execution, can modify parameters and return value
     *
     * @param JoinPoint $joinPoint
     * @param callable $proceed Callback to execute target method
     * @return mixed
     */
    public function around(JoinPoint $joinPoint, callable $proceed): mixed;

    /**
     * AfterReturning advice - executed after target method returns normally
     *
     * @param JoinPoint $joinPoint
     * @param mixed $result Target method return value
     * @return void
     */
    public function afterReturning(JoinPoint $joinPoint, mixed $result): void;

    /**
     * AfterThrowing advice - executed after target method throws exception
     *
     * @param JoinPoint $joinPoint
     * @param \Throwable $exception
     * @return void
     */
    public function afterThrowing(JoinPoint $joinPoint, \Throwable $exception): void;
}
