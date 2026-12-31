<?php

declare(strict_types=1);

namespace SuperKernel\Di\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use ReflectionClass;
use ReflectionException;
use SplPriorityQueue;
use SuperKernel;
use SuperKernel\Attribute\Autowired;
use SuperKernel\Di\Contract\DefinitionFactoryInterface;
use SuperKernel\Di\Contract\ResolverFactoryInterface;
use SuperKernel\Di\Factory\DefinitionFactory;
use SuperKernel\Di\Factory\ResolverFactory;
use SuperKernel\Di\Property\PropertyDispatcher;
use SuperKernel\Di\Tests\Fixture\ContainerFactory;
use SuperKernel\Di\Tests\Fixture\Service;

use function array_map;
use function iterator_to_array;

final class AnnotationTest extends TestCase
{
    /** @return iterable<class-string, array{class-string}> */
    public static function builtIns(): iterable
    {
        foreach ([
            SuperKernel\Di\Definer\ProviderDefiner::class,
            SuperKernel\Di\Definer\FactoryDefiner::class,
            SuperKernel\Di\Definer\ClassDefiner::class,
            SuperKernel\Di\Resolver\FactoryResolver::class,
            SuperKernel\Di\Resolver\ProviderResolver::class,
            SuperKernel\Di\Resolver\ClassResolver::class,
            SuperKernel\Di\Resolver\PropertyResolver::class,
            SuperKernel\Di\Resolver\MethodResolver::class,
            SuperKernel\Di\PropertyHandler\AutowiredPropertyHandler::class,
        ] as $class) {
            yield $class => [
                $class,
            ];
        }
    }

    /**
     * @param class-string $class
     *
     * @throws ReflectionException When the built-in class cannot be reflected
     */
    #[DataProvider('builtIns')]
    public function testBuiltInsDeclareNoDiscoveryAttribute(string $class): void
    {
        $this->assertSame([], new ReflectionClass($class)->getAttributes());
    }

    /**
     * @throws ContainerExceptionInterface When the definition factory cannot be resolved
     * @throws ReflectionException         When the factory's queue cannot be read
     */
    public function testAnEmptyCollectorGetsTheBuiltInDefinersInPriorityOrder(): void
    {
        $factory = ContainerFactory::create()->get(DefinitionFactoryInterface::class);
        $this->assertInstanceOf(DefinitionFactory::class, $factory);
        $factory->get(Service::class);

        $this->assertSame(
            [
                SuperKernel\Di\Definer\ProviderDefiner::class,
                SuperKernel\Di\Definer\FactoryDefiner::class,
                SuperKernel\Di\Definer\ClassDefiner::class,
            ],
            self::classes(
                new ReflectionClass(DefinitionFactory::class)->getProperty('definers')->getRawValue($factory),
            ),
        );
    }

    /**
     * @throws ContainerExceptionInterface When the resolver factory cannot be resolved
     * @throws ReflectionException         When the factory's queue cannot be read
     */
    public function testAnEmptyCollectorGetsTheBuiltInResolversInPriorityOrder(): void
    {
        $factory = ContainerFactory::create()->get(ResolverFactoryInterface::class);
        $this->assertInstanceOf(ResolverFactory::class, $factory);
        $factory->support(new SuperKernel\Di\Definition\ClassDefinition(Service::class));

        $this->assertSame(
            [
                SuperKernel\Di\Resolver\FactoryResolver::class,
                SuperKernel\Di\Resolver\ProviderResolver::class,
                SuperKernel\Di\Resolver\ClassResolver::class,
                SuperKernel\Di\Resolver\PropertyResolver::class,
                SuperKernel\Di\Resolver\MethodResolver::class,
            ],
            self::classes(new ReflectionClass(ResolverFactory::class)->getProperty('resolvers')->getRawValue($factory)),
        );
    }

    /** @throws ContainerExceptionInterface When the property handlers cannot be created */
    public function testAnEmptyCollectorGetsTheBuiltInAutowiredPropertyHandler(): void
    {
        $this->assertTrue(new PropertyDispatcher(ContainerFactory::create())->supports(Autowired::class));
    }

    /**
     * @param SplPriorityQueue<object, array{int, int}> $queue
     *
     * @return list<class-string>
     */
    private static function classes(SplPriorityQueue $queue): array
    {
        return array_map(
            static fn(object $entry): string => $entry::class,
            iterator_to_array(clone $queue, false),
        );
    }
}
