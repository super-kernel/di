<?php

declare(strict_types=1);

namespace SuperKernel\Di\Exception;

use Psr\Container\ContainerExceptionInterface;
use RuntimeException;

/**
 * Base of the exceptions that the container raises; catch Psr\Container\ContainerExceptionInterface or a
 * concrete subclass.
 */
abstract class ContainerException extends RuntimeException implements ContainerExceptionInterface
{
}
