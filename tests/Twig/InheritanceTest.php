<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Twig;

use craft\services\Elements;
use craft\web\View;
use LogicException;
use Maduser\Craft\Weave\FieldRenderer;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\SourceLoader;
use Maduser\Craft\Weave\Sources;
use Maduser\Craft\Weave\Templates;
use Maduser\Craft\Weave\WeaveExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Loader\ArrayLoader;

final class InheritanceTest extends TestCase
{
    private const BASE = __DIR__ . '/../fixtures';

    /** @return array{Environment, Renderer} */
    private function environment(): array
    {
        $sources = new Sources([
            'default' => ['publicUrl' => 'https://static.example.test/base/'],
            'forest' => ['extends' => 'studio'],
            'studio' => ['extends' => 'default'],
            'news' => ['path' => self::BASE . '/themes/news'],
        ], self::BASE);
        $loader = new SourceLoader($sources);
        $templates = new Templates($this->createStub(View::class), $loader, $this->createStub(Elements::class), false);
        $fields = new FieldRenderer($templates, 'Content', new FieldTypes());
        $renderer = new Renderer($templates, $fields, $sources, $this->createStub(Elements::class), 'default');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new WeaveExtension($renderer, $loader));
        return [$twig, $renderer];
    }

    public function testMacroAndNamedArgumentsUseOnlyTheDeclaringSource(): void
    {
        [$twig] = $this->environment();
        $helper = new class {
            public function sourceUrl(string $path): string
            {
                TestCase::assertSame(1, func_num_args());
                return $path;
            }
        };
        $expected = '/themes/forest/inside.css|https://static.example.test/base/other.css|own.css';
        self::assertSame($expected, trim($twig->render('@weave/forest/bindings.twig', compact('helper'))));
    }

    public function testAnUnrelatedLoaderCannotGiveAFileAnImplicitOriginByName(): void
    {
        [$twig] = $this->environment();
        $name = '@weave/forest/layout.twig';
        $twig->setLoader(new ArrayLoader([$name => '{{ weave.sourceUrl("spoof.css") }}']));
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('sourceUrl');
        $twig->render($name);
    }

    public function testSourceIdentityAndScopeSurviveParentBlocksIncludesAndTwigReuse(): void
    {
        [$twig, $renderer] = $this->environment();
        $forest = $renderer->theme('forest');
        $expected = 'https://static.example.test/base/base.css|/themes/forest/main.css'
            . '|/themes/news/news.css|/themes/studio/studio.css|/themes/forest/forest.css';
        for ($i = 0; $i < 2; $i++) {
            self::assertSame($expected, trim($twig->render($forest->template('layout'), ['weave' => $forest])));
            self::assertSame(
                'https://static.example.test/base/base.css|https://static.example.test/base/main.css',
                trim($twig->render($renderer->template('layout')))
            );
        }
        self::assertSame('/themes/news/logo.svg', $forest->sourceUrl('logo.svg', 'news'));
        $this->expectException(LogicException::class);
        $renderer->parentTemplate('@weave/news/layout.twig');
    }
}
