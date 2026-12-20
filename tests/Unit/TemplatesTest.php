<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use craft\elements\Asset;
use craft\elements\Entry;
use craft\services\Elements;
use craft\web\View;
use Maduser\Craft\Weave\RenderRequest;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\PresentationName;
use Maduser\Craft\Weave\Templates;
use Maduser\Craft\Weave\FieldRenderer;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\Sources;
use RuntimeException;
use Twig\Loader\ArrayLoader;
use Twig\Loader\LoaderInterface;
use PHPUnit\Framework\TestCase;

final class TemplatesTest extends TestCase
{
    private Renderer $renderer;

    private function build(View $view, LoaderInterface $loader, bool $hints): Templates
    {
        $sources = new Sources(['default' => ['uses' => ['studio']], 'studio' => []], __DIR__ . '/../fixtures');
        $templates = new Templates($view, $loader, $this->createStub(Elements::class), $hints);
        $fields = new FieldRenderer($templates, 'Content', new FieldTypes());
        $this->renderer = new Renderer($templates, $fields, $sources, $this->createStub(Elements::class), 'default');
        return $templates;
    }

    private function render(Templates $templates, Presentation $presentation): string
    {
        $request = RenderRequest::element($this->renderer, $presentation, $this->createStub(Entry::class));
        return (string)$templates->render($request, []);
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
            '@weave/default/fields/field.twig' => 'generic',
            '@weave/default/fields/types/plain-text.twig' => 'local',
            '@weave/studio/fields/field--heading.twig' => 'shared',
            '@weave/weave/fields/field--heading.twig' => 'default',
        ], true);
        $request = Presentation::field('PlainText', 'heading');
        $result = $this->render($templates, $request);
        self::assertStringEndsWith('shared', $result);
        self::assertSame('shared', preg_replace('/<!--.*?-->/s', '', $result));
        self::assertStringContainsString('miss @weave/default/fields/field--heading.twig', $result);
        self::assertStringContainsString('used @weave/studio/fields/field--heading.twig', $result);
        self::assertStringContainsString('override @weave/default/fields/field--plain-text--heading.twig', $result);
        self::assertStringNotContainsString('@weave/weave/fields/field--heading.twig', $result);
    }

    public function testTypesAndHandlesDoNotClaimEachOthersTemplates(): void
    {
        $templates = $this->templates([
            '@weave/studio/fields/types/link.twig' => 'link type {class}',
            '@weave/weave/fields/types/plain-text.twig' => 'text type {class}',
            '@weave/default/fields/field--plain-text.twig' => 'local handle {class}',
        ]);
        $render = fn(string $type, string $handle): string =>
            $this->render($templates, Presentation::field($type, $handle));

        self::assertSame('text type field--link', $render('PlainText', 'link'));
        self::assertSame('link type field--website', $render('Link', 'website'));
        self::assertSame('local handle field--plain-text', $render('Link', 'plainText'));
        self::assertSame('local handle field--plain-text', $render('PlainText', 'plainText'));
    }

    public function testPlainTextHandlesCannotSelectUnrelatedFieldTypesOrProjectAliases(): void
    {
        $handles = ['link', 'action', 'matrix', 'assets', 'entries', 'contentBlock'];
        $files = ['@weave/weave/fields/types/plain-text.twig' => 'plain {class}'];
        foreach ($handles as $handle) {
            $type = Presentation::field($handle, 'other')->type;
            $files["@weave/default/fields/types/$type.twig"] = 'wrong type';
        }
        $templates = $this->templates($files);
        foreach ($handles as $handle) {
            $request = Presentation::field('plain-text', $handle);
            $out = $this->render($templates, $request);
            self::assertSame("plain $request->className", $out);
        }
    }

    public function testAnUnaliasedFieldCanStillUseAHandleOverride(): void
    {
        $templates = $this->templates([
            '@weave/default/fields/field--summary.twig' => 'custom {class}',
            '@weave/default/fields/types/field.twig' => 'ambiguous',
            '@weave/weave/fields/field.twig' => '',
        ]);
        self::assertSame('custom field--summary', $this->render($templates, Presentation::field(null, 'summary')));
        self::assertSame('', $this->render($templates, Presentation::field(null, 'other')));
    }

    public function testEmptyProjectOverrideWinsAndEmitsNothing(): void
    {
        $templates = $this->templates([
            '@weave/default/fields/field--anchor.twig' => '',
            '@weave/studio/fields/field--anchor.twig' => 'unwanted',
        ], true);
        $request = Presentation::field('PlainText', 'anchor');
        self::assertSame('', $this->render($templates, $request));
    }

    public function testRequestedIdentityAndVariantReachTheWinningTemplate(): void
    {
        $view = $this->createStub(View::class);
        $loader = $this->createStub(LoaderInterface::class);
        $loader->method('exists')->willReturnCallback(
            static fn(string $path): bool => in_array($path, [
                '@weave/default/entries/entry--home--short-view.twig',
                '@weave/default/blocks/block.twig',
                '@weave/default/items/item.twig',
                '@weave/default/items/items.twig',
                '@weave/default/assets/asset--image.twig',
                '@weave/default/fields/field.twig',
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
        $variant = PresentationName::variant(...);
        $cases = [
            [
                Presentation::view('entries', 'entry', 'home', $variant('shortView')),
                'entry--home--short-view|home|short-view|-',
            ],
            [Presentation::block('story', $variant('wide')), 'block--story--wide|story|wide|-'],
            [Presentation::item('staff', $variant('bio')), 'item--staff--bio|staff|bio|-'],
            [Presentation::collection('staff', $variant('row')), 'items--staff--row|staff|row|-'],
            [
                Presentation::view('assets', 'asset', 'image', $variant('coverImage')),
                'asset--image--cover-image|image|cover-image|-',
            ],
            [Presentation::field('rich-text', 'bodyCopy'), 'field--body-copy|body-copy|-|rich-text'],
        ];
        foreach ($cases as [$request, $expected]) {
            self::assertSame($expected, $this->render($templates, $request));
        }
    }

    public function testGenericAssetRetainsRequestedClassWithoutDebugComments(): void
    {
        $templates = $this->templates(['@weave/weave/assets/asset.twig' => '{class}']);
        $request = Presentation::view('assets', 'asset', 'image', PresentationName::variant('coverImage'));
        self::assertSame(
            'asset--image--cover-image',
            $this->render($templates, $request)
        );
    }

    public function testWrapperAndParentStayDistinctInTheSameBatch(): void
    {
        $path = 'fields/_base';
        $child = '@weave/default/fields/_base.twig';
        $library = '@weave/studio/fields/_base.twig';
        $stock = '@weave/weave/fields/_base.twig';
        $loader = new ArrayLoader([$child => 'project', $stock => 'stock']);
        $templates = $this->build($this->createStub(View::class), $loader, false);
        $order = $this->renderer->order;
        $result = $templates->batch(function () use ($templates, $order, $path, $child, $library, $loader) {
            $project = $templates->exact($order, $path);
            $first = $templates->parent($order, $child);
            $loader->setTemplate($library, 'shared');
            $second = $templates->parent($order, $child);
            return new \Twig\Markup("$project|$first|$second", 'UTF-8');
        });
        self::assertSame("$child|$stock|$stock", (string)$result);
        self::assertSame($library, $templates->parent($order, $child));
    }

    public function testTemplateChoicesExpireAfterABatchEvenIfTheStreamThrows(): void
    {
        $loader = new ArrayLoader(['@weave/weave/assets/asset.twig' => 'base']);
        $view = $this->createStub(View::class);
        $view->method('renderTemplate')->willReturnCallback(
            static fn(string $file): string => $loader->getSourceContext($file)->getCode()
        );
        $this->build($view, $loader, false);
        $asset = $this->createStub(Asset::class);
        $asset->kind = Asset::KIND_IMAGE;
        $rows = (static function () use ($loader, $asset) {
            yield $asset;
            $loader->setTemplate('@weave/studio/assets/asset--image.twig', 'shared');
            yield $asset;
        })();
        self::assertSame('basebase', (string)$this->renderer->view($rows));
        self::assertSame('shared', (string)$this->renderer->view([$asset]));

        $broken = (static function () use ($loader, $asset) {
            yield $asset;
            $loader->setTemplate('@weave/default/assets/asset--image.twig', 'project');
            throw new RuntimeException('Interrupted');
        })();
        try {
            $this->renderer->view($broken);
            self::fail('Expected the stream error.');
        } catch (RuntimeException $error) {
            self::assertSame('Interrupted', $error->getMessage());
        }
        self::assertSame('project', (string)$this->renderer->view($asset));
    }
}
