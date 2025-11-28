<?php

namespace X2nx\WebmanAop\Attribute;

use Attribute;

/**
 * Aspect attribute for marking methods or classes with aspects
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Aspect
{
    protected string $aspectClass;
    protected array $params;
    protected int $priority;

    /**
     * @param string $aspectClass Aspect class name, must implement AspectInterface
     * @param array $params Aspect parameters
     * @param int $priority Priority, lower number means higher priority, default 100
     */
    public function __construct(string $aspectClass, array $params = [], int $priority = 100)
    {
        $this->aspectClass = $aspectClass;
        $this->params = $params;
        $this->priority = $priority;
    }

    public function getAspectClass(): string
    {
        return $this->aspectClass;
    }

    public function getParams(): array
    {
        return $this->params;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }
}
