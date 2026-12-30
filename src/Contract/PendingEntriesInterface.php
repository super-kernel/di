<?php

declare(strict_types=1);

namespace SuperKernel\Di\Contract;

use SuperKernel\Di\Exception\ResolutionException;

/**
 * Defines the entries that the current coroutine or fiber is creating, to reject a circular dependency.
 *
 * @internal
 */
interface PendingEntriesInterface
{
    /**
     * Records that the current coroutine or fiber starts creating an entry.
     *
     * @throws ResolutionException When the current coroutine or fiber is already creating the entry
     */
    public function enter(string $id): void;

    /**
     * Records that the current coroutine or fiber finished creating its latest entry, successfully or not.
     */
    public function leave(): void;
}
