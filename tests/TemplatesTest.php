<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests;

use craft\web\View;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\Templates;
use Maduser\Craft\Weave\FieldRenderer;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\Sources;
use Twig\Loader\LoaderInterface;
use PHPUnit\Framework\TestCase;

final class TemplatesTest extends TestCase
{
    private Renderer $renderer;

    private function build(View $view, LoaderInterface $loader, bool $hints): Templates
    {
        $sources = new Sources(['default' => ['uses' => ['studio']], 'studio' => []], __DIR__ . '/fixtures');
        $templates = new Templates($view, $loader, $hints);
        $fields = new FieldRenderer($templates, 'Content', new FieldTypes());
        $this->renderer = new Renderer($templates, $fields, $sources, 'default');
        return $templates;
    }

    /** @param array<string, string> $files */
    private function templates(array $files, bool $hints = false): Templates
    {
        $view = $this->createStub(View::class);
        $loader = $this->createStub(LoaderInterface::class);
        $loader->method('exists')->willReturnCallback(
            static fn(string $file): bool => array_key_exists($file, $files)
        );
        $view->method('renderTemplate')->willReturnCallback(
            static fn(string $file, array $vars): string => str_replace('{class}', $vars['className'], $files[$file])
        );

        return $this->build($view, $loader, $hints);
    }

    public function testSharedSpecificBeatsProjectGenericAndBundledSpecific(): void
    {
        $templates = $this->templates([
            '_default/fields/field' => 'generic',
            '_default/fields/types/plain-text' => 'local',
            '_studio/fields/field--heading' => 'shared',
            '_weave/fields/field--heading' => 'default',
        ], true);
        $request = Presentation::field('PlainText', 'heading');
        $result = (string)$templates->render($this->renderer, $request, ['element' => $this]);
        self::assertStringEndsWith('shared', $result);
        self::assertStringContainsString('miss _default/fields/field--heading.twig', $result);
        self::assertStringContainsString('used _studio/fields/field--heading.twig', $result);
        self::assertStringContainsString('override _default/fields/field--plain-text--heading.twig', $result);
        self::assertStringNotContainsString('_weave/fields/field--heading.twig', $result);
    }

    public function testTypesAndHandlesDoNotClaimEachOthersTemplates(): void
    {
        $templates = $this->templates([
            '_studio/fields/types/link' => 'link type {class}',
            '_weave/fields/types/plain-text' => 'text type {class}',
            '_default/fields/field--plain-text' => 'local handle {class}',
        ]);
        $render = fn(string $type, string $handle): string =>
            (string)$templates->render($this->renderer, Presentation::field($type, $handle), ['element' => $this]);

        self::assertSame('text type field--link', $render('PlainText', 'link'));
        self::assertSame('link type field--website', $render('Link', 'website'));
        self::assertSame('local handle field--plain-text', $render('Link', 'plainText'));
        self::assertSame('local handle field--plain-text', $render('PlainText', 'plainText'));
    }

    public function testEmptyProjectOverrideWinsAndEmitsNothing(): void
    {
        $templates = $this->templates([
            '_default/fields/field--anchor' => '',
            '_studio/fields/field--anchor' => 'unwanted',
        ], true);
        $request = Presentation::field('PlainText', 'anchor');
        self::assertSame('', (string)$templates->render($this->renderer, $request, ['element' => $this]));
    }

    public function testRequestedIdentityAndVariantReachTheWinningTemplate(): void
    {
        $view = $this->createStub(View::class);
        $loader = $this->createStub(LoaderInterface::class);
        $loader->method('exists')->willReturnCallback(
            static fn(string $path): bool => in_array($path, [
                '_default/entries/entry--home--short-view',
                '_default/blocks/block',
                '_default/items/item',
                '_default/items/items',
                '_default/assets/asset--image',
                '_default/fields/field',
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
        $templates = $this->build($view, $loader, false);
        $cases = [
            [Presentation::entry('home', 'shortView'), 'entry--home--short-view|home|short-view|-'],
            [Presentation::block('story', 'wide'), 'block--story--wide|story|wide|-'],
            [Presentation::item('staff', 'bio'), 'item--staff--bio|staff|bio|-'],
            [Presentation::collection('staff', 'row'), 'items--staff--row|staff|row|-'],
            [Presentation::asset('image', 'coverImage'), 'asset--image--cover-image|image|cover-image|-'],
            [Presentation::field('rich-text', 'bodyCopy'), 'field--body-copy|body-copy|-|rich-text'],
        ];
        foreach ($cases as [$request, $expected]) {
            self::assertSame($expected, (string)$templates->render($this->renderer, $request, ['element' => $this]));
        }
    }

    public function testGenericAssetRetainsRequestedClassWithoutDebugComments(): void
    {
        $templates = $this->templates(['_weave/assets/asset' => '{class}']);
        $request = Presentation::asset('image', 'coverImage');
        self::assertSame(
            'asset--image--cover-image',
            (string)$templates->render($this->renderer, $request, ['element' => $this])
        );
    }
}
