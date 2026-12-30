<?php

declare(strict_types=1);

namespace SuperKernel\Di\Tests\Fixture;

use SuperKernel\Annotator\AnnotationCollector;
use SuperKernel\Annotator\Model\AttributeMetadata;
use SuperKernel\Annotator\Model\PackageAnnotations;
use SuperKernel\Di\Container;

final class ContainerFactory
{
    /**
     * @param array<class-string, list<AttributeMetadata<object>>> $classes
     */
    public static function create(array $classes = []): Container
    {
        return new Container(self::collector($classes));
    }

    /**
     * @param array<class-string, list<AttributeMetadata<object>>> $classes
     */
    public static function collector(array $classes = []): AnnotationCollector
    {
        return new AnnotationCollector([
            new PackageAnnotations('super-kernel/di', null, $classes, [], []),
        ]);
    }
}
