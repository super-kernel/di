<?php

declare(strict_types=1);

namespace SuperKernel\Di\Contract;

use Psr\Container\ContainerExceptionInterface;

/**
 * Dispatches an identifier to the highest-priority supporting definer.
 *
 * Direct callers may pass a returned definition to ResolverFactoryInterface::resolve() when they own the resolved
 * value. They must handle an unsupported identifier returning null.
 */
interface DefinitionFactoryInterface
{
    /**
     * Returns the definition of the highest-priority definer that supports the identifier, or null when none does.
     *
     * The first call creates every registered definer, and a definer validates its declarations when it is created,
     * for example a #[Provider] or #[FactoryProvider] declared twice for one identifier. Such a failure is raised by
     * every call until it is fixed, whatever the identifier, with the definer's error as the innermost cause.
     * Container::has() reports it as false instead, so a caller that must surface invalid declarations, such as an
     * application build, calls this method once.
     *
     * @throws ContainerExceptionInterface When a definer cannot be created or dispatch fails
     */
    public function get(string $id): ?DefinitionInterface;
}
