<?php

declare(strict_types=1);

namespace SuperKernel\Di\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;
use SplPriorityQueue;
use SuperKernel;
use SuperKernel\Annotator\Model\AttributeMetadata;
use SuperKernel\Attribute\Definer;
use SuperKernel\Attribute\FactoryProvider;
use SuperKernel\Attribute\Provider;
use SuperKernel\Contract\AnnotationCollectorInterface;
use SuperKernel\Contract\AttributeMetadataInterface;
use SuperKernel\Di\Contract\DefinitionFactoryInterface;
use SuperKernel\Di\Contract\DefinitionInterface;
use SuperKernel\Di\Definition\ClassDefinition;
use SuperKernel\Di\Exception\ResolutionException;
use SuperKernel\Di\Factory\DefinitionFactory;
use SuperKernel\Di\Tests\Fixture\AnnotatedProvider;
use SuperKernel\Di\Tests\Fixture\ContainerFactory;
use SuperKernel\Di\Tests\Fixture\Dependency;
use SuperKernel\Di\Tests\Fixture\FactoryProduct;
use SuperKernel\Di\Tests\Fixture\HighPriorityDefiner;
use SuperKernel\Di\Tests\Fixture\LowPriorityDefiner;
use SuperKernel\Di\Tests\Fixture\Provider\AnnotatedProvider as ProviderAnnotatedProvider;
use SuperKernel\Di\Tests\Fixture\Provider\MethodInjectedProvider;
use SuperKernel\Di\Tests\Fixture\ProviderContract;
use SuperKernel\Di\Tests\Fixture\Service;
use SuperKernel\Di\Tests\Fixture\SkippingDefiner;
use SuperKernel\Di\Tests\Fixture\ThrowingDefiner;
use Throwable;

use function array_map;
use function iterator_to_array;
use function sprintf;

final class DefinitionFactoryTest extends TestCase
{
    /** @throws Throwable When a definer or its metadata cannot be resolved */
    public function testOrdersDefinersUsingIndependentMetadata(): void
    {
        self::resetDefiners();
        $metadata = $this->createStub(AttributeMetadataInterface::class);
        $metadata->method('attribute')->willReturn(new Definer(priority: 20));
        $queried = [];
        $collector = $this->createStub(AnnotationCollectorInterface::class);
        $collector->method('getClassesWithAttribute')->willReturnCallback(
            static function (string $attribute) use ($metadata, &$queried): array {
                $queried[] = $attribute;

                return Definer::class === $attribute
                    ? [
                        LowPriorityDefiner::class => [
                            new AttributeMetadata(new Definer(priority: 10)),
                        ],
                        HighPriorityDefiner::class => [
                            $metadata,
                        ],
                    ]
                    : [];
            },
        );
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())->method('get')
            ->with(AnnotationCollectorInterface::class)->willReturn($collector);
        $factory = new DefinitionFactory($container);

        $definition = $factory->get('service');

        self::assertNotNull($definition);
        self::assertSame('high', $definition->identifier());
        self::assertSame($definition, $factory->get('service'));
        self::assertSame(1, HighPriorityDefiner::$getCalls);
        self::assertSame(0, LowPriorityDefiner::$supportCalls);
        self::assertSame([
            Definer::class,
            Provider::class,
            FactoryProvider::class,
        ], $queried, 'The built-in Provider and FactoryProvider definers read their declarations once.');
    }

    /** @throws Throwable When a definer cannot be created */
    public function testACollectedBuiltInDefinerAddsNothing(): void
    {
        $factory = self::factory([
            SuperKernel\Di\Definer\ClassDefiner::class => [
                new AttributeMetadata(new Definer(priority: 500)),
            ],
            HighPriorityDefiner::class => [
                new AttributeMetadata(new Definer(priority: 20)),
            ],
        ]);
        $factory->get(Service::class);

        $this->assertSame(
            [
                SuperKernel\Di\Definer\ProviderDefiner::class,
                SuperKernel\Di\Definer\FactoryDefiner::class,
                HighPriorityDefiner::class,
                SuperKernel\Di\Definer\ClassDefiner::class,
            ],
            array_map(
                static fn(object $definer): string => $definer::class,
                iterator_to_array(
                    clone new ReflectionClass(DefinitionFactory::class)->getProperty('definers')->getRawValue($factory),
                    false,
                ),
            ),
        );
    }

    public function testContractReturnsDefinitionsOrNull(): void
    {
        $method = new ReflectionMethod(DefinitionFactoryInterface::class, 'get');

        $this->assertSame('?' . DefinitionInterface::class, (string) $method->getReturnType());
        $this->assertTrue($method->getReturnType()?->allowsNull());
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testFactoryIsContainerBoundAndInitializesDefinersLazily(): void
    {
        $container = ContainerFactory::create();
        $factory = $container->get(DefinitionFactoryInterface::class);
        $reflection = new ReflectionClass(DefinitionFactory::class);
        $boundContainer = $reflection->getProperty('container');
        $definers = $reflection->getProperty('definers');

        $this->assertInstanceOf(DefinitionFactory::class, $factory);
        $this->assertSame($container, $boundContainer->getValue($factory));
        $this->assertFalse($definers->isInitialized($factory));
        $this->assertInstanceOf(ClassDefinition::class, $factory->get(Dependency::class));
        $this->assertInstanceOf(SplPriorityQueue::class, $definers->getRawValue($factory));
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testUsesTheHighestPrioritySupportingDefinerAndCachesItsDefinition(): void
    {
        self::resetDefiners();
        $factory = self::factory([
            LowPriorityDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 10,
                )),
            ],
            HighPriorityDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 20,
                )),
            ],
        ]);

        $first = $factory->get('service');
        $second = $factory->get('service');

        $this->assertNotNull($first);
        $this->assertSame('high', $first->identifier());
        $this->assertSame($first, $second);
        $this->assertSame(1, HighPriorityDefiner::$supportCalls);
        $this->assertSame(1, HighPriorityDefiner::$getCalls);
        $this->assertSame(0, LowPriorityDefiner::$supportCalls);
        $this->assertSame(0, LowPriorityDefiner::$getCalls);
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testPreservesRegistrationOrderWhenPrioritiesAreEqual(): void
    {
        self::resetDefiners();
        $factory = self::factory([
            HighPriorityDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 10,
                )),
            ],
            LowPriorityDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 10,
                )),
            ],
        ]);

        $definition = $factory->get('service');

        $this->assertNotNull($definition);
        $this->assertSame('high', $definition->identifier());
        $this->assertSame(1, HighPriorityDefiner::$supportCalls);
        $this->assertSame(0, LowPriorityDefiner::$supportCalls);
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testContinuesToLowerPrioritiesUntilADefinerSupportsTheIdentifier(): void
    {
        SkippingDefiner::$supportCalls = 0;
        $factory = self::factory([
            SkippingDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 300,
                )),
            ],
        ]);

        $definition = $factory->get(Dependency::class);

        $this->assertInstanceOf(ClassDefinition::class, $definition);
        $this->assertSame(1, SkippingDefiner::$supportCalls);
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testCachesUnsupportedIdentifiers(): void
    {
        self::resetDefiners();
        $factory = self::factory([
            HighPriorityDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 300,
                )),
            ],
        ]);

        $this->assertNull($factory->get('missing'));
        $this->assertNull($factory->get('missing'));
        $this->assertSame(1, HighPriorityDefiner::$supportCalls);
        $this->assertSame(0, HighPriorityDefiner::$getCalls);
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testWrapsUnexpectedDefinerFailures(): void
    {
        $factory = self::factory([
            ThrowingDefiner::class => [
                new AttributeMetadata(new Definer(
                    priority : 300,
                )),
            ],
        ]);

        try {
            $factory->get('broken');
            $this->fail('Expected a definition lookup exception.');
        } catch (ResolutionException $exception) {
            $this->assertInstanceOf(RuntimeException::class, $exception->getPrevious());
            $this->assertSame('definition lookup failure', $exception->getPrevious()->getMessage());
        }
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testRejectsAnnotatedClassWithoutTheDefinerContract(): void
    {
        $factory = self::factory([
            Dependency::class => [
                new AttributeMetadata(new Definer()),
            ],
        ]);

        try {
            $factory->get('service');
            $this->fail('Expected invalid definer metadata to fail.');
        } catch (ResolutionException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception->getPrevious());
            $this->assertStringContainsString('instantiable implementation', $exception->getPrevious()->getMessage());
        }
    }

    /**
     * @return iterable<string, array{array<class-string, list<AttributeMetadata<object>>>, string}>
     */
    public static function duplicateDeclarations(): iterable
    {
        yield 'Provider' => [
            [
                AnnotatedProvider::class => [
                    new AttributeMetadata(new Provider(ProviderContract::class)),
                ],
                Service::class => [
                    new AttributeMetadata(new Provider(ProviderContract::class)),
                ],
            ],
            sprintf(
                'Provider %s is declared by both %s and %s.',
                ProviderContract::class,
                AnnotatedProvider::class,
                Service::class,
            ),
        ];

        yield 'FactoryProvider' => [
            [
                ProviderAnnotatedProvider::class => [
                    new AttributeMetadata(new FactoryProvider(FactoryProduct::class)),
                ],
                MethodInjectedProvider::class => [
                    new AttributeMetadata(new FactoryProvider(FactoryProduct::class)),
                ],
            ],
            sprintf(
                'Factory provider for %s is declared by both %s and %s.',
                FactoryProduct::class,
                ProviderAnnotatedProvider::class,
                MethodInjectedProvider::class,
            ),
        ];
    }

    /**
     * The build entry relies on this: has() reports the failure as false, while the first lookup through the reserved
     * definition factory raises it with the duplicate as its innermost cause.
     *
     * @param array<class-string, list<AttributeMetadata<object>>> $classes
     *
     * @throws Throwable When fixture setup fails
     */
    #[DataProvider('duplicateDeclarations')]
    public function testFirstLookupRaisesADuplicateDeclarationNamingBothClasses(array $classes, string $message): void
    {
        $container = ContainerFactory::create($classes);

        self::assertFalse($container->has(Dependency::class));

        try {
            $container->get(DefinitionFactoryInterface::class)->get('any-identifier');
            self::fail('Expected the duplicate declaration to fail the first lookup.');
        } catch (ResolutionException $exception) {
            $cause = $exception;

            while (null !== $cause->getPrevious()) {
                $cause = $cause->getPrevious();
            }

            self::assertInstanceOf(InvalidArgumentException::class, $cause);
            self::assertSame($message, $cause->getMessage());
        }
    }

    /**
     * @throws Throwable When fixture setup or a supplied test callback fails
     */
    private static function factory(array $classes): DefinitionFactoryInterface
    {
        $factory = ContainerFactory::create($classes)->get(DefinitionFactoryInterface::class);

        self::assertInstanceOf(DefinitionFactoryInterface::class, $factory);

        return $factory;
    }

    private static function resetDefiners(): void
    {
        HighPriorityDefiner::$supportCalls = 0;
        HighPriorityDefiner::$getCalls = 0;
        LowPriorityDefiner::$supportCalls = 0;
        LowPriorityDefiner::$getCalls = 0;
    }
}
