<?php

namespace X2nx\WebmanAop;

use Webman\Bootstrap as WebmanBootstrap;
use Workerman\Worker;
use X2nx\WebmanAop\Proxy\ProxyFactory;
use X2nx\WebmanAop\Aop;

/**
 * AOP Bootstrap
 */
class Bootstrap implements WebmanBootstrap
{
    public static function start(?Worker $worker): void
    {
        $config = config('plugin.x2nx.webman-aop.app', []);
        if (!($config['enable'] ?? true)) {
            return;
        }

        ProxyFactory::init();

        $scanPaths = $config['scan_dirs'] ?? [app_path()];
        Aop::init($scanPaths);
    }
}
