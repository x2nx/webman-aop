<?php

namespace X2nx\WebmanAop\Collector;

use ReflectionClass;
use ReflectionMethod;
use X2nx\WebmanAop\Attribute\Aspect as AspectAttribute;
use support\Log;

/**
 * Aspect collector - scans and collects aspect information
 */
class AspectCollector
{
    protected static array $aspects = [];
    protected static array $classAspects = [];
    protected static array $processedClasses = [];

    public static function init(array $scanPaths): void
    {
        foreach ($scanPaths as $path) {
            if (is_dir($path)) {
                self::scanDirectory($path);
            }
        }
    }

    protected static function scanDirectory(string $dir): void
    {
        if (!is_dir($dir) || !is_readable($dir)) {
            Log::debug('AspectCollector cannot scan directory', [
                'dir' => $dir
            ]);
            return;
        }

        $excludeDirs = config('plugin.x2nx.webman-aop.app.exclude_dirs', ['vendor', 'runtime', 'config', 'public']);
        
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $file) {
                try {
                    if ($file->isFile() && $file->getExtension() === 'php') {
                        $filePath = $file->getPathname();
                        
                        $shouldExclude = false;
                        foreach ($excludeDirs as $excludeDir) {
                            if (strpos($filePath, $excludeDir) !== false) {
                                $shouldExclude = true;
                                break;
                            }
                        }
                        
                        if (!$shouldExclude) {
                            self::processFile($filePath);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::debug('AspectCollector skip file', [
                        'file' => $file->getPathname() ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }
        } catch (\Throwable $e) {
            Log::debug('AspectCollector scan directory error', [
                'dir' => $dir,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process file - load file and use reflection API to read attributes
     */
    protected static function processFile(string $file): void
    {
        if (!is_file($file) || !is_readable($file)) {
            return;
        }

        try {
            $beforeClasses = get_declared_classes();
            require_once $file;
            $afterClasses = get_declared_classes();
            $newClasses = array_diff($afterClasses, $beforeClasses);
            
            foreach ($newClasses as $className) {
                if (isset(self::$processedClasses[$className])) {
                    continue;
                }
                
                try {
                    $reflection = new ReflectionClass($className);
                    
                    if ($reflection->isAbstract() || 
                        $reflection->isInterface() || 
                        $reflection->isTrait()) {
                        continue;
                    }
                    
                    if (self::hasAspectAttributes($reflection)) {
                        self::processClass($className);
                    }
                } catch (\Throwable $e) {
                    Log::debug('AspectCollector skip class', [
                        'class' => $className,
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }
        } catch (\ParseError $e) {
            Log::debug('AspectCollector parse error', [
                'file' => $file,
                'error' => $e->getMessage()
            ]);
        } catch (\Throwable $e) {
            Log::debug('AspectCollector process file error', [
                'file' => $file,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    protected static function hasAspectAttributes(ReflectionClass $reflection): bool
    {
        $classAttributes = $reflection->getAttributes(AspectAttribute::class);
        if (!empty($classAttributes)) {
            return true;
        }
        
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
        foreach ($methods as $method) {
            if ($method->isConstructor() || 
                $method->isStatic() || 
                $method->isAbstract() ||
                strpos($method->getName(), '__') === 0) {
                continue;
            }
            
            $methodAttributes = $method->getAttributes(AspectAttribute::class);
            if (!empty($methodAttributes)) {
                return true;
            }
        }
        
        return false;
    }

    public static function processClass(string $className): void
    {
        if (isset(self::$processedClasses[$className])) {
            return;
        }

        try {
            $reflection = new ReflectionClass($className);
            
            if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
                return;
            }

            $classAttributes = $reflection->getAttributes(AspectAttribute::class);
            $classAspectList = [];
            foreach ($classAttributes as $attribute) {
                $instance = $attribute->newInstance();
                $classAspectList[] = [
                    'class' => $instance->getAspectClass(),
                    'priority' => $instance->getPriority(),
                    'params' => $instance->getParams()
                ];
            }

            if (!empty($classAspectList)) {
                usort($classAspectList, fn($a, $b) => $a['priority'] <=> $b['priority']);
                self::$classAspects[$className] = $classAspectList;
            }

            $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
            foreach ($methods as $method) {
                if ($method->isConstructor() || 
                    $method->isStatic() || 
                    $method->isAbstract() ||
                    strpos($method->getName(), '__') === 0) {
                    continue;
                }

                $methodAttributes = $method->getAttributes(AspectAttribute::class);
                if (empty($methodAttributes) && empty($classAspectList)) {
                    continue;
                }

                $methodAspectList = [];
                foreach ($methodAttributes as $attribute) {
                    $instance = $attribute->newInstance();
                    $methodAspectList[] = [
                        'class' => $instance->getAspectClass(),
                        'priority' => $instance->getPriority(),
                        'params' => $instance->getParams()
                    ];
                }

                $allAspects = array_merge($classAspectList, $methodAspectList);
                usort($allAspects, fn($a, $b) => $a['priority'] <=> $b['priority']);
                
                if (!empty($allAspects)) {
                    $key = $className . '::' . $method->getName();
                    self::$aspects[$key] = $allAspects;
                }
            }

            self::$processedClasses[$className] = true;
        } catch (\Throwable $e) {
            Log::error('AspectCollector process class error', [
                'class' => $className,
                'error' => $e->getMessage()
            ]);
        }
    }

    public static function getAspects(string $className, string $methodName): array
    {
        $key = $className . '::' . $methodName;
        return self::$aspects[$key] ?? [];
    }

    public static function getClassAspects(string $className): array
    {
        return self::$classAspects[$className] ?? [];
    }

    public static function hasAspect(string $className, string $methodName): bool
    {
        $key = $className . '::' . $methodName;
        return isset(self::$aspects[$key]) || isset(self::$classAspects[$className]);
    }
}
