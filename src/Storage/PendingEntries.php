<?php

declare(strict_types=1);

namespace SuperKernel\Di\Storage;

use Fiber;
use SuperKernel\Di\Contract\PendingEntriesInterface;
use SuperKernel\Di\Exception\ResolutionException;
use Swoole\Coroutine;
use WeakMap;

use function array_pop;
use function array_search;
use function array_slice;
use function class_exists;

/**
 * Keeps one chain of entries being created per Swoole coroutine, per fiber outside a coroutine, and for the main
 * execution, so that concurrent first resolutions of one entry are not mistaken for a cycle.
 *
 * A chain belongs to the coroutine's context or to the fiber and disappears with it.
 *
 * @internal
 */
final class PendingEntries implements PendingEntriesInterface
{
    /** @var WeakMap<object, list<string>> */
    private WeakMap $chains;

    /** @var list<string> */
    private array $mainChain = [];

    public function __construct()
    {
        $this->chains = new WeakMap();
    }

    public function enter(string $id): void
    {
        $owner = $this->owner();
        $chain = null === $owner ? $this->mainChain : $this->chains[$owner] ?? [];
        $position = array_search($id, $chain, true);

        if (false !== $position) {
            throw ResolutionException::circularDependency([
                ...array_slice($chain, $position),
                $id,
            ]);
        }

        $chain[] = $id;
        $this->store($owner, $chain);
    }

    public function leave(): void
    {
        $owner = $this->owner();
        $chain = null === $owner ? $this->mainChain : $this->chains[$owner] ?? [];

        array_pop($chain);
        $this->store($owner, $chain);
    }

    /**
     * @param list<string> $chain
     */
    private function store(?object $owner, array $chain): void
    {
        if (null === $owner) {
            $this->mainChain = $chain;
        } elseif ([] === $chain) {
            unset($this->chains[$owner]);
        } else {
            $this->chains[$owner] = $chain;
        }
    }

    private function owner(): ?object
    {
        if (class_exists(Coroutine::class, false)) {
            $context = Coroutine::getContext();

            if (null !== $context) {
                return $context;
            }
        }

        return Fiber::getCurrent();
    }
}
