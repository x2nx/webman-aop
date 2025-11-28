<?php

namespace X2nx\WebmanAop\Proxy;

use X2nx\WebmanAop\Collector\AspectCollector;
use X2nx\WebmanAop\JoinPoint;
use X2nx\WebmanAop\Contract\AspectInterface;
use ReflectionClass;
use ReflectionMethod;

/**
 * Runtime proxy implementation
 */
class Proxy
{
    protected object $target;
    protected ReflectionClass $reflection;
    protected array $methodAspects = [];

    public function __construct(object $target)
    {
        $this->target = $target;
        $this->reflection = new ReflectionClass($target);
        $this->buildAspectCache();
    }

    protected function buildAspectCache(): void
    {
        $className = $this->reflection->getName();
        $classAspects = AspectCollector::getClassAspects($className);
        
        $methods = $this->reflection->getMethods(ReflectionMethod::IS_PUBLIC);
        foreach ($methods as $method) {
            if ($method->isConstructor() || 
                $method->isStatic() || 
                $method->isAbstract() ||
                strpos($method->getName(), '__') === 0) {
                continue;
            }

            $methodName = $method->getName();
            $methodAspects = AspectCollector::getAspects($className, $methodName);
            
            $allAspects = array_merge($classAspects, $methodAspects);
            
            if (!empty($allAspects)) {
                $this->methodAspects[$methodName] = $allAspects;
            }
        }
    }

    public function __call(string $method, array $args): mixed
    {
        if (!isset($this->methodAspects[$method])) {
            return $this->invokeMethod($method, $args);
        }

        $joinPoint = new JoinPoint($this->target, $method, $args);
        return $this->executeAspectChain($joinPoint, $this->methodAspects[$method]);
    }

    /**
     * Execute aspect chain with standard AOP advice types
     */
    protected function executeAspectChain(JoinPoint $joinPoint, array $aspects): mixed
    {
        $aspectInstances = [];
        foreach ($aspects as $aspectInfo) {
            $aspect = $this->createAspect($aspectInfo);
            if ($aspect) {
                $aspectInstances[] = $aspect;
            }
        }

        foreach ($aspectInstances as $aspect) {
            try {
                $aspect->before($joinPoint);
            } catch (\Throwable $e) {
            }
        }

        $index = 0;
        $proceed = function() use ($joinPoint, &$aspectInstances, &$index, &$proceed) {
            if ($index >= count($aspectInstances)) {
                return $joinPoint->proceed();
            }
            
            $aspect = $aspectInstances[$index++];
            return $aspect->around($joinPoint, $proceed);
        };

        try {
            $result = $proceed();
            
            foreach ($aspectInstances as $aspect) {
                try {
                    $aspect->afterReturning($joinPoint, $result);
                } catch (\Throwable $e) {
                }
            }
            
            return $result;
        } catch (\Throwable $exception) {
            foreach ($aspectInstances as $aspect) {
                try {
                    $aspect->afterThrowing($joinPoint, $exception);
                } catch (\Throwable $e) {
                }
            }
            
            throw $exception;
        } finally {
            foreach ($aspectInstances as $aspect) {
                try {
                    $aspect->after($joinPoint);
                } catch (\Throwable $e) {
                }
            }
        }
    }

    protected function createAspect(array $aspectInfo): ?AspectInterface
    {
        $aspectClass = $aspectInfo['class'] ?? null;
        
        if (!$aspectClass || !class_exists($aspectClass)) {
            return null;
        }
        
        $aspect = new $aspectClass();
        
        if (!($aspect instanceof AspectInterface)) {
            return null;
        }
        
        if (method_exists($aspect, 'setParams')) {
            $aspect->setParams($aspectInfo['params'] ?? []);
        }
        
        return $aspect;
    }

    protected function invokeMethod(string $method, array $args): mixed
    {
        if ($this->reflection->hasMethod($method)) {
            return $this->reflection->getMethod($method)->invokeArgs($this->target, $args);
        }
        if (method_exists($this->target, $method)) {
            return call_user_func_array([$this->target, $method], $args);
        }
        throw new \BadMethodCallException("Method {$method} does not exist");
    }

    public function getTarget(): object
    {
        return $this->target;
    }

    public function __get(string $name): mixed
    {
        return $this->target->$name;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->target->$name = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->target->$name);
    }

    public function __unset(string $name): void
    {
        unset($this->target->$name);
    }
}
