<?php

namespace X2nx\WebmanAop\Middleware;

use Webman\MiddlewareInterface;
use Webman\Http\Request;
use Webman\Http\Response;
use X2nx\WebmanAop\Aop;
use X2nx\WebmanAop\Collector\AspectCollector;

/**
 * AOP middleware - intercepts controller calls and applies aspects
 */
class AopMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $route = $request->route;
        if (!$route) {
            return $handler($request);
        }

        $callback = $route->getCallback();
        if (!is_array($callback) || count($callback) !== 2) {
            return $handler($request);
        }

        [$controllerClass, $method] = $callback;

        if (!is_string($controllerClass) || !class_exists($controllerClass)) {
            return $handler($request);
        }

        AspectCollector::processClass($controllerClass);

        if (!AspectCollector::hasAspect($controllerClass, $method)) {
            return $handler($request);
        }

        $wrappedHandler = function(Request $request) use ($controllerClass, $method, $handler) {
            $controller = Aop::proxy($controllerClass);
            
            $reflection = new \ReflectionMethod($controllerClass, $method);
            $params = [];
            
            foreach ($reflection->getParameters() as $param) {
                $paramName = $param->getName();
                
                $route = $request->route;
                if ($route) {
                    $routeParams = method_exists($route, 'param') ? $route->param() : [];
                    if (isset($routeParams[$paramName])) {
                        $params[] = $routeParams[$paramName];
                        continue;
                    }
                }
                
                $value = $request->input($paramName);
                if ($value !== null) {
                    $params[] = $value;
                } elseif ($param->isDefaultValueAvailable()) {
                    $params[] = $param->getDefaultValue();
                } else {
                    $params[] = null;
                }
            }
            
            $result = $controller->__call($method, $params);
            
            if ($result instanceof Response) {
                return $result;
            }
            
            return response($result);
        };

        return $wrappedHandler($request);
    }
}
