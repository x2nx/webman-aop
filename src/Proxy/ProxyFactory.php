<?php

namespace X2nx\WebmanAop\Proxy;

use X2nx\WebmanAop\Collector\AspectCollector;
use ReflectionClass;

/**
 * Proxy factory
 */
class ProxyFactory
{
    protected static bool $initialized = false;

    public static function init(): void
    {
        self::$initialized = true;
    }

    /**
     * Create proxy object
     *
     * @param string|object $target
     * @param mixed ...$args
     * @return object
     */
    public static function create(string|object $target, ...$args): object
    {
        if (!self::$initialized) {
            self::init();
        }

        $className = is_string($target) ? $target : get_class($target);
        $object = is_string($target) ? new $target(...$args) : $target;

        $reflection = new ReflectionClass($className);
        $methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);
        
        $hasAspect = false;
        foreach ($methods as $method) {
            if ($method->isConstructor() || 
                $method->isStatic() || 
                $method->isAbstract() ||
                strpos($method->getName(), '__') === 0) {
                continue;
            }

            if (AspectCollector::hasAspect($className, $method->getName())) {
                $hasAspect = true;
                break;
            }
        }

        if (!$hasAspect) {
            return $object;
        }

        return new Proxy($object);
    }
}
