<?php

namespace X2nx\WebmanAop;

use X2nx\WebmanAop\Collector\AspectCollector;
use X2nx\WebmanAop\Proxy\ProxyFactory;
use support\Log;

/**
 * AOP core class
 */
class Aop
{
    protected static bool $initialized = false;
    protected static array $scanPaths = [];
    protected static array $collectors = [];

    /**
     * Initialize AOP
     *
     * @param array $scanPaths
     * @param array $collectors
     * @return void
     */
    public static function init(array $scanPaths = [], array $collectors = []): void
    {
        if (self::$initialized) {
            return;
        }

        $config = config('plugin.x2nx.webman-aop.app', []);
        if (!($config['enable'] ?? true)) {
            return;
        }

        self::$scanPaths = $scanPaths ?: ($config['scan_dirs'] ?? [app_path()]);
        
        self::$collectors = $collectors ?: [
            AspectCollector::class,
        ];

        foreach (self::$collectors as $collectorClass) {
            if (class_exists($collectorClass)) {
                $collectorClass::init(self::$scanPaths);
            }
        }

        ProxyFactory::init();

        self::$initialized = true;
        
        Log::info('WebmanAop initialized', [
            'scan_paths' => self::$scanPaths,
            'collectors' => count(self::$collectors)
        ]);
    }

    public static function isInitialized(): bool
    {
        return self::$initialized;
    }

    /**
     * Create proxy object
     *
     * @param string|object $target
     * @param mixed ...$args
     * @return object
     */
    public static function proxy(string|object $target, ...$args): object
    {
        return ProxyFactory::create($target, ...$args);
    }
}
