<?php

declare(strict_types=1);

namespace SuperKernel\Di\Definition;

use SuperKernel\Di\Contract\DefinitionInterface;

/**
 * Describes an entry that a distinct provider class supplies.
 *
 * Created by the built-in provider definer and resolved by the built-in provider resolver.
 *
 * @internal
 */
final readonly class ProviderDefinition implements DefinitionInterface
{
    /**
     * @param class-string $className
     * @param class-string $providerClass
     */
    public function __construct(public string $className, public string $providerClass)
    {
    }

    public function identifier(): string
    {
        return $this->className;
    }
}
