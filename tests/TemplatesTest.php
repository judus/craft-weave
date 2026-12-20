<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests;

use craft\web\View;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\Templates;
use PHPUnit\Framework\TestCase;

final class TemplatesTest extends TestCase
{
    /** @param array<string, string> $files */
    private function templates(array $files, bool $hints = false): Templates
    {
        $view = $this->createStub(View::class);
        $view->method('doesTemplateExist')->willReturnCallback(
            static fn(string $file): bool => array_key_exists($file, $files)
        );
        $view->method('renderTemplate')->willReturnCallback(
            static fn(string $file, array $vars): string => str_replace('{class}', $vars['className'], $files[$file])
        );

        return new Templates($view, ['_studio', '_weave'], $hints);
    }

    public function testSharedSpecificBeatsProjectGenericAndBundledSpecific(): void
    {
        $templates = $this->templates([
            'fields/field' => 'generic',
            'fields/field--plain-text' => 'local',
            '_studio/fields/field--heading' => 'shared',
            '_weave/fields/field--heading' => 'default',
        ], true);
        $result = (string)$templates->render(Presentation::field('PlainText', 'heading'), []);
        self::assertStringEndsWith('shared', $result);
        self::assertStringContainsString('miss fields/field--heading.twig', $result);
        self::assertStringContainsString('used _studio/fields/field--heading.twig', $result);
        self::assertStringContainsString('override fields/field--plain-text--heading.twig', $result);
        self::assertStringNotContainsString('_weave/fields/field--heading.twig', $result);
    }

    public function testEmptyProjectOverrideWinsAndEmitsNothing(): void
    {
        $templates = $this->templates([
            'fields/field--anchor' => '',
            '_studio/fields/field--anchor' => 'unwanted',
        ], true);
        self::assertSame('', (string)$templates->render(Presentation::field('PlainText', 'anchor'), []));
    }

    public function testRequestedIdentityAndVariantReachTheWinningTemplate(): void
    {
        $view = $this->createStub(View::class);
        $view->method('doesTemplateExist')->willReturnCallback(
            static fn(string $path): bool => in_array($path, [
                'entries/entry--home--short-view',
                'blocks/block',
                'items/item',
                'items/items',
                'assets/asset--image',
                'fields/field',
            ], true)
        );
        $view->method('renderTemplate')->willReturnCallback(
            static fn(string $path, array $vars): string => implode('|', [
                $vars['attributes']['class'][0],
                $vars['name'],
                $vars['variant'] ?? '-',
                $vars['type'] ?? '-',
            ])
        );
        $templates = new Templates($view, [], false);
        $cases = [
            [Presentation::entry('home', 'shortView'), 'entry--home--short-view|home|short-view|-'],
            [Presentation::block('story', 'wide'), 'block--story--wide|story|wide|-'],
            [Presentation::item('staff', 'bio'), 'item--staff--bio|staff|bio|-'],
            [Presentation::collection('staff', 'row'), 'items--staff--row|staff|row|-'],
            [Presentation::asset('image', 'coverImage'), 'asset--image--cover-image|image|cover-image|-'],
            [Presentation::field('rich-text', 'bodyCopy'), 'field--body-copy|body-copy|-|rich-text'],
        ];
        foreach ($cases as [$request, $expected]) {
            self::assertSame($expected, (string)$templates->render($request, []));
        }
    }

    public function testGenericAssetRetainsRequestedClassWithoutDebugComments(): void
    {
        $templates = $this->templates(['_weave/assets/asset' => '{class}']);
        self::assertSame(
            'asset--image--cover-image',
            (string)$templates->render(Presentation::asset('image', 'coverImage'), [])
        );
    }
}
