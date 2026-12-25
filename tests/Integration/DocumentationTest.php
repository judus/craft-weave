<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use Composer\InstalledVersions;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\PresentationName;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\Tests\Support\MarkdownTestCase;
use ReflectionClass;
use ReflectionMethod;

final class DocumentationTest extends MarkdownTestCase
{
    protected function setUp(): void
    {
        $path = InstalledVersions::getInstallPath('maduser/craft-weave');
        self::assertNotNull($path);
        $this->root = $path;
    }

    public function testPublishedPagesAndCodeExamples(): void
    {
        $pages = glob("$this->root/docs/*.md");
        self::assertNotFalse($pages);
        self::assertSame(
            ['configuration.md', 'extensions.md', 'index.md', 'rendering.md', 'templates.md', 'themes.md'],
            array_map('basename', $pages)
        );
        $pages[] = "$this->root/README.md";
        $this->checkPages('docs', $pages);
    }

    public function testReferenceCoversRendererSignatures(): void
    {
        $reference = $this->read('docs/rendering.md') . "\n" . $this->read('docs/themes.md');
        foreach ((new ReflectionClass(Renderer::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (!$method->isConstructor()) {
                $parameters = [];
                foreach ($method->getParameters() as $argument) {
                    // Twig supplies the origin of the declaring file.
                    if ($argument->name !== 'origin') {
                        $parameters[] = $argument->name;
                    }
                }
                $pattern = '/`weave\.' . $method->name . '\(([^)]*)\)`/';
                self::assertSame(1, preg_match($pattern, $reference, $signature), $method->name);
                preg_match_all('/(?:^|, )(\w+)/', $signature[1], $names);
                self::assertSame($parameters, $names[1], $method->name);
            }
        }
    }

    public function testReadmeTemplateResolution(): void
    {
        $view = Presentation::view('entries', 'entry', 'projects', PresentationName::variant('teaser'));
        $paths = array_map(static fn(string $name): string => "$name.twig", $view->candidates);
        self::assertSame(implode("\n", $paths), $this->snippets('README.md', 'text')[0]);
        self::assertStringContainsString('class="' . $view->className . '"', $this->snippets('README.md', 'html')[0]);
    }
}
