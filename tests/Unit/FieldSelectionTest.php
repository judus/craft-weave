<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use InvalidArgumentException;
use Maduser\Craft\Weave\FieldSelection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldSelectionTest extends TestCase
{
    private const TABS = ['Content' => ['heading', 'introText'], 'Internal' => ['editorNote']];

    public function testDefaultTabIsStrictEvenWithOneTab(): void
    {
        self::assertSame(['heading', 'introText'], FieldSelection::select(self::TABS, 'Content', []));
        $this->expectException(InvalidArgumentException::class);
        FieldSelection::select(['Internal' => ['editorNote']], 'Content', []);
    }

    public function testExplicitOrderAndSubtraction(): void
    {
        $options = ['only' => ['introText', 'editorNote', 'heading'], 'without' => ['editorNote']];
        self::assertSame(['introText', 'heading'], FieldSelection::select(self::TABS, 'Content', $options));
        self::assertSame([], FieldSelection::select(self::TABS, 'Content', ['only' => []]));
        self::assertSame(['editorNote'], FieldSelection::select(self::TABS, 'Content', ['tab' => 'Internal']));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidOptions(): iterable
    {
        yield 'missing tab' => [['tab' => 'Contnet']];
        yield 'outside tab' => [['tab' => 'Content', 'only' => ['editorNote']]];
        yield 'missing handle' => [['only' => ['absent']]];
        yield 'missing exclusion' => [['without' => ['absent']]];
        yield 'duplicate' => [['only' => ['heading', 'heading']]];
        yield 'invalid handle' => [['only' => [true]]];
        yield 'null list' => [['only' => null]];
        yield 'unknown option' => [['onyl' => ['heading']]];
    }

    /** @param array<string, mixed> $options */
    #[DataProvider('invalidOptions')]
    public function testInvalidSelectionFails(array $options): void
    {
        $this->expectException(InvalidArgumentException::class);
        FieldSelection::select(self::TABS, 'Content', $options);
    }
}
