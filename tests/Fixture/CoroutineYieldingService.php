<?php

declare(strict_types=1);

namespace SuperKernel\Di\Tests\Fixture;

use Swoole\Coroutine;

final class CoroutineYieldingService
{
    public static int $constructions = 0;

    public function __construct()
    {
        ++self::$constructions;

        Coroutine::sleep(0.01);
    }
}
