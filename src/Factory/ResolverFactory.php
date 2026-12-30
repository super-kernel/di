<?php

declare(strict_types=1);

namespace SuperKernel\Di\Factory;

use InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use SplPriorityQueue;
use SuperKernel\Attribute\Resolver as ResolverAttribute;
use SuperKernel\Di\Contract\DefinitionInterface;
use SuperKernel\Di\Contract\ResolverFactoryInterface;
use SuperKernel\Di\Contract\ResolverInterface;
use SuperKernel\Di\Exception\ResolutionException;
use SuperKernel\Di\Resolver\ClassResolver;
use SuperKernel\Di\Resolver\FactoryResolver;
use SuperKernel\Di\Resolver\MethodResolver;
use SuperKernel\Di\Resolver\PropertyResolver;
use SuperKernel\Di\Resolver\ProviderResolver;
use Throwable;

use function is_subclass_of;
use function sprintf;

/**
 * Resolves definitions through the built-in and the collected container-bound resolvers, in priority order.
 */
final class ResolverFactory implements ResolverFactoryInterface
{
    /** The built-in resolvers and their priorities; a collected resolver of the same class adds nothing. */
    private const array BUILT_IN_RESOLVERS = [
        FactoryResolver::class  => 400,
        ProviderResolver::class => 300,
        ClassResolver::class    => 200,
        PropertyResolver::class => 100,
        MethodResolver::class   => 0,
    ];

    /** @var SplPriorityQueue<ResolverInterface, array{int, int}> */
    private SplPriorityQueue $resolvers {
        /**
         * @throws ContainerExceptionInterface When the annotation collector is missing or cannot be resolved
         * @throws InvalidArgumentException    When a resolver is not a ResolverInterface or cannot be
         *                                     constructed with the root container
         */
        get {
            if (!isset($this->resolvers)) {
                $collector = ReservedCollector::from($this->container);

                $resolvers = new SplPriorityQueue();
                $resolvers->setExtractFlags(SplPriorityQueue::EXTR_DATA);
                $position = 0;
                $priorities = self::BUILT_IN_RESOLVERS;

                foreach ($collector->getClassesWithAttribute(ResolverAttribute::class) as $className => [$attribute]) {
                    $priorities[$className] ??= $attribute->attribute()->priority;
                }

                foreach ($priorities as $className => $priority) {
                    if (!is_subclass_of($className, ResolverInterface::class)) {
                        throw new InvalidArgumentException(sprintf(
                            'Annotated resolver %s must implement %s.',
                            $className,
                            ResolverInterface::class,
                        ));
                    }

                    try {
                        $resolver = new $className($this->container);
                    } catch (Throwable $throwable) {
                        throw new InvalidArgumentException(sprintf(
                            'Unable to create resolver %s with the root container.',
                            $className,
                        ), 0, $throwable);
                    }

                    $resolvers->insert(
                        $resolver,
                        [
                            $priority,
                            -$position,
                        ],
                    );
                    ++$position;
                }

                $this->resolvers = $resolvers;
            }

            return $this->resolvers;
        }
    }

    public function __construct(private readonly ContainerInterface $container)
    {
    }

    /**
     * @throws ContainerExceptionInterface When no resolver supports the definition, a resolver cannot be created, or
     *                                     resolution fails
     */
    public function resolve(DefinitionInterface $definition): mixed
    {
        try {
            foreach (clone $this->resolvers as $resolver) {
                if ($resolver->support($definition)) {
                    return $resolver->resolve($definition);
                }
            }
        } catch (Throwable $throwable) {
            if ($throwable instanceof ContainerExceptionInterface) {
                throw $throwable;
            }

            throw ResolutionException::resolverDispatchFailed($definition, $throwable);
        }

        throw ResolutionException::unsupportedDefinition($definition);
    }

    public function support(DefinitionInterface $definition): bool
    {
        foreach (clone $this->resolvers as $resolver) {
            if ($resolver->support($definition)) {
                return true;
            }
        }

        return false;
    }
}
