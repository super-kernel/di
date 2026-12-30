<?php

declare(strict_types=1);

namespace SuperKernel\Di\Definition;

use SuperKernel\Di\Contract\DefinitionInterface;

/**
 * Describes an instantiable class entry.
 *
 * Created by the built-in class and provider definers and resolved by the built-in class resolver.
 *
 * @internal
 */
final readonly class ClassDefinition implements DefinitionInterface
{
    /**
     * @param class-string $className
     */
    public function __construct(public string $className)
    {
    }

    public function identifier(): string
    {
        return $this->className;
    }
}
