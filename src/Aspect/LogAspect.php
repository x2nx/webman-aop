<?php

namespace X2nx\WebmanAop\Aspect;

use X2nx\WebmanAop\Contract\AbstractAspect;
use X2nx\WebmanAop\JoinPoint;
use support\Log;

/**
 * Log aspect example
 */
class LogAspect extends AbstractAspect
{
    public function before(JoinPoint $joinPoint): void
    {
        $fullMethodName = $joinPoint->getFullMethodName();
        Log::info("AOP [Before] {$fullMethodName}", [
            'args' => $this->formatArgs($joinPoint->getArgs())
        ]);
    }

    public function after(JoinPoint $joinPoint): void
    {
        $fullMethodName = $joinPoint->getFullMethodName();
        $duration = $this->getDuration($joinPoint);
        Log::info("AOP [After] {$fullMethodName}", [
            'duration' => $duration . 'ms',
            'has_exception' => $joinPoint->getException() !== null
        ]);
    }

    public function around(JoinPoint $joinPoint, callable $proceed): mixed
    {
        $startTime = microtime(true);
        $joinPoint->setData('start_time', $startTime);
        
        return $proceed();
    }

    public function afterReturning(JoinPoint $joinPoint, mixed $result): void
    {
        $fullMethodName = $joinPoint->getFullMethodName();
        $duration = $this->getDuration($joinPoint);
        Log::info("AOP [AfterReturning] {$fullMethodName}", [
            'result' => $this->formatResult($result),
            'duration' => $duration . 'ms'
        ]);
    }

    public function afterThrowing(JoinPoint $joinPoint, \Throwable $exception): void
    {
        $fullMethodName = $joinPoint->getFullMethodName();
        $duration = $this->getDuration($joinPoint);
        Log::error("AOP [AfterThrowing] {$fullMethodName}", [
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'duration' => $duration . 'ms'
        ]);
    }

    protected function formatArgs(array $args): array
    {
        $formatted = [];
        foreach ($args as $key => $value) {
            if (is_object($value)) {
                $formatted[$key] = get_class($value) . ' object';
            } elseif (is_array($value)) {
                $formatted[$key] = 'array(' . count($value) . ')';
            } elseif (is_resource($value)) {
                $formatted[$key] = 'resource';
            } else {
                $formatted[$key] = $value;
            }
        }
        return $formatted;
    }

    protected function formatResult(mixed $result): mixed
    {
        if (is_object($result)) {
            return get_class($result) . ' object';
        } elseif (is_array($result)) {
            return 'array(' . count($result) . ')';
        } elseif (is_resource($result)) {
            return 'resource';
        }
        return $result;
    }

    protected function getDuration(JoinPoint $joinPoint): float
    {
        $startTime = $joinPoint->getData('start_time') ?? microtime(true);
        $endTime = microtime(true);
        return round(($endTime - $startTime) * 1000, 2);
    }
}
