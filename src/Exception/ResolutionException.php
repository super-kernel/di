<?php

declare(strict_types=1);

namespace SuperKernel\Di\Exception;

use SuperKernel\Di\Contract\DefinitionInterface;
use Throwable;

use function get_debug_type;
use function implode;
use function sprintf;

/**
 * Raised by the container for every failure other than a missing definition, with the original failure as its previous
 * exception.
 *
 * A custom resolver may raise unsupportedDefinition() and constructionFailed(); the other named constructors belong
 * to the built-in definers and resolvers.
 */
final class ResolutionException extends ContainerException
{
    /**
     * @internal
     */
    public static function definitionLookupFailed(string $identifier, Throwable $previous): self
    {
        return new self(sprintf('Unable to obtain a definition for container entry "%s".', $identifier), 0, $previous);
    }

    /**
     * @internal
     */
    public static function resolverDispatchFailed(DefinitionInterface $definition, Throwable $previous): self
    {
        return new self(
            sprintf('Unable to resolve definition "%s".', get_debug_type($definition)),
            0,
            $previous,
        );
    }

    /**
     * Raised by a resolver whose resolve() receives a definition it does not support.
     */
    public static function unsupportedDefinition(DefinitionInterface $definition): self
    {
        return new self(sprintf('No resolver supports definition "%s".', get_debug_type($definition)));
    }

    /**
     * @param class-string $identifier
     *
     * @internal
     */
    public static function entryTypeMismatch(string $identifier, string $actualType): self
    {
        return new self(sprintf(
            'Container entry "%s" resolved to %s instead of an instance of %s.',
            $identifier,
            $actualType,
            $identifier,
        ));
    }

    /**
     * @param non-empty-list<string> $chain The entries being created, from the first occurrence of the repeated entry
     *                                      to its repetition
     *
     * @internal
     */
    public static function circularDependency(array $chain): self
    {
        return new self(sprintf('Circular dependency: %s.', implode(' -> ', $chain)));
    }

    /**
     * Raised by a resolver that cannot create the entry of a class, with the failure as the previous exception.
     */
    public static function constructionFailed(string $class, Throwable $previous): self
    {
        return new self(sprintf('Unable to construct container entry "%s".', $class), 0, $previous);
    }

    /**
     * @param class-string $factoryClass
     * @param class-string $className
     *
     * @internal
     */
    public static function factoryInvocationFailed(
        string    $factoryClass,
        string    $className,
        Throwable $previous,
    ): self
    {
        return new self(sprintf(
            'Unable to invoke factory "%s" for container entry "%s".',
            $factoryClass,
            $className,
        ), 0, $previous);
    }

    /**
     * @param class-string $providerClass
     * @param class-string $className
     *
     * @internal
     */
    public static function providerResolutionFailed(
        string    $providerClass,
        string    $className,
        Throwable $previous,
    ): self
    {
        return new self(sprintf(
            'Unable to resolve provider "%s" for container entry "%s".',
            $providerClass,
            $className,
        ), 0, $previous);
    }

    /**
     * @internal
     */
    public static function methodNotFound(string $class, string $method): self
    {
        return new self(sprintf('Method %s::%s does not exist.', $class, $method));
    }

    /**
     * @internal
     */
    public static function methodInspectionFailed(string $class, string $method, Throwable $previous): self
    {
        return new self(sprintf('Unable to inspect method %s::%s.', $class, $method), 0, $previous);
    }

    /**
     * @internal
     */
    public static function invalidMethodArguments(string $class, string $method, string $type): self
    {
        return new self(sprintf(
            'Resolving method %s::%s returned %s instead of an argument list.',
            $class,
            $method,
            $type,
        ));
    }

    /**
     * @internal
     */
    public static function propertyInspectionFailed(string $class, Throwable $previous): self
    {
        return new self(sprintf('Unable to inspect injectable properties on %s.', $class), 0, $previous);
    }

    /**
     * @internal
     */
    public static function invalidPropertyValues(string $class, string $type): self
    {
        return new self(sprintf(
            'Resolving properties on %s returned %s instead of a property-value map.',
            $class,
            $type,
        ));
    }

    /**
     * @internal
     */
    public static function invalidPropertyName(string $class, mixed $property): self
    {
        return new self(sprintf(
            'Resolving properties on %s returned invalid property key %s.',
            $class,
            get_debug_type($property),
        ));
    }

    /**
     * @internal
     */
    public static function staticPropertyInjectionUnsupported(string $class, string $property): self
    {
        return new self(sprintf('Static property %s::$%s cannot be injected.', $class, $property));
    }

    /**
     * @internal
     */
    public static function unresolvableProperty(
        string  $class,
        string  $property,
        ?string $type,
    ): self
    {
        return new self(sprintf(
            'Unable to resolve property %s::$%s%s.',
            $class,
            $property,
            null === $type ? '' : sprintf(' of type %s', $type),
        ));
    }

    /**
     * @internal
     */
    public static function propertyInjectionFailed(
        string    $class,
        string    $property,
        Throwable $previous,
    ): self
    {
        return new self(sprintf('Unable to inject property %s::$%s.', $class, $property), 0, $previous);
    }

    /**
     * @param class-string $handler
     * @param class-string $attribute
     *
     * @internal
     */
    public static function propertyHandlerFailed(
        string    $handler,
        string    $attribute,
        string    $class,
        string    $property,
        Throwable $previous,
    ): self
    {
        return new self(sprintf(
            'Property handler %s failed while processing %s on %s::$%s.',
            $handler,
            $attribute,
            $class,
            $property,
        ), 0, $previous);
    }

    /**
     * @internal
     */
    public static function lazyPropertyUnsupported(
        string $class,
        string $property,
        string $identifier,
    ): self
    {
        return new self(sprintf(
            'Property %s::$%s cannot lazily resolve %s because no concrete proxy class is available.',
            $class,
            $property,
            $identifier,
        ));
    }

    /**
     * @internal
     */
    public static function lazyPropertyCreationFailed(
        string    $class,
        string    $property,
        string    $identifier,
        Throwable $previous,
    ): self
    {
        return new self(sprintf(
            'Unable to create a lazy proxy for property %s::$%s using %s.',
            $class,
            $property,
            $identifier,
        ), 0, $previous);
    }

    /**
     * @param class-string $expectedClass
     *
     * @internal
     */
    public static function lazyPropertyTypeMismatch(
        string $identifier,
        string $expectedClass,
        string $actualType,
    ): self
    {
        return new self(sprintf(
            'Lazy container entry %s returned %s instead of an instance of %s.',
            $identifier,
            $actualType,
            $expectedClass,
        ));
    }

    /**
     * @internal
     */
    public static function referenceParameterUnsupported(string $class, string $method, string $parameter): self
    {
        return new self(sprintf(
            'Method parameter %s::%s($%s) cannot be resolved because references are unsupported.',
            $class,
            $method,
            $parameter,
        ));
    }

    /**
     * @internal
     */
    public static function unresolvableParameter(
        string     $class,
        string     $method,
        string     $parameter,
        ?string    $type,
        ?Throwable $previous = null,
    ): self
    {
        return new self(sprintf(
            'Unable to resolve method parameter %s::%s($%s)%s.',
            $class,
            $method,
            $parameter,
            null === $type ? '' : sprintf(' of type %s', $type),
        ), 0, $previous);
    }

    /**
     * @param list<string> $candidates
     *
     * @internal
     */
    public static function ambiguousParameter(
        string $class,
        string $method,
        string $parameter,
        array  $candidates,
    ): self
    {
        return new self(sprintf(
            'Method parameter %s::%s($%s) is ambiguous: %s are available.',
            $class,
            $method,
            $parameter,
            implode(', ', $candidates),
        ));
    }
}
