<?php

namespace X2nx\WebmanAop\Interceptor;

use X2nx\WebmanAop\Aop;
use X2nx\WebmanAop\Collector\AspectCollector;
use Webman\Http\Request;
use Webman\Http\Response;

/**
 * 控制器拦截器
 * 在控制器实例化时应用 AOP 代理
 */
class ControllerInterceptor
{
    /**
     * 拦截控制器创建
     * 
     * @param string $className 控制器类名
     * @param array $args 构造函数参数
     * @return object 代理对象或原对象
     */
    public static function intercept(string $className, array $args = []): object
    {
        // 确保类已处理
        AspectCollector::processClass($className);

        // 检查是否有切面
        $reflection = new \ReflectionClass($className);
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

        // 如果有切面，创建代理
        if ($hasAspect) {
            return Aop::proxy($className, ...$args);
        }

        // 否则直接创建
        return new $className(...$args);
    }
}

