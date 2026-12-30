<?php

declare(strict_types=1);

namespace SuperKernel\Di\Tests\Fixture;

final readonly class CircularFirstService
{
    public function __construct(public CircularSecondService $dependency)
    {
    }
}
