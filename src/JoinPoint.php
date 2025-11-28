<?php

namespace X2nx\WebmanAop;

use ReflectionMethod;

/**
 * Join point containing method invocation context
 */
class JoinPoint
{
    protected object $target;
    protected string $className;
    protected string $methodName;
    protected array $args;
    protected ReflectionMethod $reflectionMethod;
    protected mixed $returnValue = null;
    protected ?\Throwable $exception = null;
    protected bool $proceeded = false;
    protected array $data = [];

    public function __construct(object $target, string $methodName, array $args = [])
    {
        $this->target = $target;
        $this->className = get_class($target);
        $this->methodName = $methodName;
        $this->args = $args;
        $this->reflectionMethod = new ReflectionMethod($target, $methodName);
    }

    public function getTarget(): object
    {
        return $this->target;
    }

    public function getClassName(): string
    {
        return $this->className;
    }

    public function getMethodName(): string
    {
        return $this->methodName;
    }

    public function getFullMethodName(): string
    {
        return $this->className . '::' . $this->methodName;
    }

    public function getArgs(): array
    {
        return $this->args;
    }

    public function setArgs(array $args): void
    {
        $this->args = $args;
    }

    public function getArg(int $index): mixed
    {
        return $this->args[$index] ?? null;
    }

    public function setArg(int $index, mixed $value): void
    {
        $this->args[$index] = $value;
    }

    public function getReflectionMethod(): ReflectionMethod
    {
        return $this->reflectionMethod;
    }

    public function getReturnValue(): mixed
    {
        return $this->returnValue;
    }

    public function setReturnValue(mixed $returnValue): void
    {
        $this->returnValue = $returnValue;
    }

    public function getException(): ?\Throwable
    {
        return $this->exception;
    }

    public function setException(?\Throwable $exception): void
    {
        $this->exception = $exception;
    }

    public function isProceeded(): bool
    {
        return $this->proceeded;
    }

    public function proceed(): mixed
    {
        if ($this->proceeded) {
            return $this->returnValue;
        }

        try {
            $this->proceeded = true;
            $result = $this->reflectionMethod->invokeArgs($this->target, $this->args);
            $this->returnValue = $result;
            return $result;
        } catch (\Throwable $e) {
            $this->exception = $e;
            throw $e;
        }
    }

    public function setData(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function getData(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function getAllData(): array
    {
        return $this->data;
    }
}
