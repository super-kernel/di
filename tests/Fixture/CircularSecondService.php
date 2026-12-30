<?php

declare(strict_types=1);

namespace SuperKernel\Di\Tests\Fixture;

final readonly class CircularSecondService
{
    public function __construct(public CircularFirstService $dependency)
    {
    }
}
