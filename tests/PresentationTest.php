<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests;

use InvalidArgumentException;
use Maduser\Craft\Weave\Presentation;
use PHPUnit\Framework\TestCase;

final class PresentationTest extends TestCase
{
    public function testNamesSurviveGenericFallback(): void
    {
        $block = Presentation::block('contentColumns', 'twoUp');
        self::assertSame('block--content-columns--two-up', $block->className);
        self::assertSame([
            'blocks/block--content-columns--two-up',
            'blocks/block--content-columns',
            'blocks/block',
        ], $block->candidates);

        $asset = Presentation::asset('image', 'coverImage');
        self::assertSame('asset--image--cover-image', $asset->className);
        self::assertSame(
            ['assets/asset--image--cover-image', 'assets/asset--image', 'assets/asset'],
            $asset->candidates
        );
        self::assertSame('item--service-links', Presentation::item('serviceLinks')->className);
    }

    public function testWrapperAndItemHaveIndependentResolutionChains(): void
    {
        $list = Presentation::collection('serviceLinks', 'firstRow');
        self::assertSame('service-links', $list->name);
        self::assertSame('first-row', $list->variant);
        self::assertSame('items--service-links--first-row', $list->className);
        self::assertSame([
            'items/items--service-links--first-row',
            'items/items--service-links',
            'items/items',
        ], $list->candidates);
        self::assertSame([
            'items/item--service-links--first-row',
            'items/item--service-links',
            'items/item',
        ], Presentation::item('serviceLinks', 'firstRow')->candidates);
        self::assertSame(
            ['items/items--service-links', 'items/items'],
            Presentation::collection('serviceLinks')->candidates
        );
    }

    public function testNamedViewsAreStrict(): void
    {
        self::assertSame(['entries/entry--employee--card'], Presentation::entry('employee', 'card')->candidates);
        self::assertSame(
            ['entries/entry--employee', 'entries/entry'],
            Presentation::entry('employee', null)->candidates
        );
    }

    public function testMatrixSpecificity(): void
    {
        self::assertSame([
            'fields/field--matrix--blocks',
            'fields/field--blocks',
            'fields/field--matrix',
            'fields/field',
        ], Presentation::field('Matrix', 'blocks')->candidates);
    }

    public function testDisallowsTemplatePathsInVariant(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Presentation::entry('person', '../other');
    }
}
