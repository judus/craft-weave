<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Integration;

use Composer\InstalledVersions;
use Craft;
use craft\elements\Entry;
use craft\web\View;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\PresentationName;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\Tests\Support\Host;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

final class DocumentationTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $path = InstalledVersions::getInstallPath('maduser/craft-weave');
        self::assertNotNull($path);
        $this->root = $path;
    }

    private function read(string $path): string
    {
        $root = str_starts_with($path, 'website/') ? dirname(__DIR__, 2) : $this->root;
        $text = file_get_contents("$root/$path");
        self::assertNotFalse($text, $path);
        return $text;
    }

    /** @return list<string> */
    private function snippets(string $path, string $language = 'twig'): array
    {
        preg_match_all('/^```' . $language . '\R(.*?)^```$/ms', $this->read($path), $matches);
        return array_map('trim', $matches[1]);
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
        $this->checkPages($this->root, 'docs', $pages);
    }

    public function testWebsitePagesAndCodeExamples(): void
    {
        $root = dirname(__DIR__, 2);
        $pages = glob("$root/website/{,*/}*.md", GLOB_BRACE);
        self::assertNotFalse($pages);
        self::assertNotEmpty($pages);
        $this->checkPages($root, 'website', $pages);
    }

    /** @param list<string> $pages */
    private function checkPages(string $root, string $directory, array $pages): void
    {
        $view = Host::boot()->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $index = $this->read("$directory/index.md");
        foreach ($pages as $file) {
            $path = substr($file, strlen($root) + 1);
            if ($path !== "$directory/index.md") {
                $relative = $path === 'README.md' ? '../README.md' : substr($path, strlen($directory) + 1);
                self::assertStringContainsString("($relative)", $index);
            }
            $text = $this->read($path);
            preg_match_all('~\]\((?!https://)([^)]+)\)~', $text, $links);
            foreach ($links[1] as $link) {
                self::assertFileExists(dirname($file) . '/' . $link, "$path → $link");
            }
            foreach ($this->snippets($path) as $i => $twig) {
                $view->getTwig()->createTemplate($twig, "$path snippet $i");
            }
            foreach ($this->snippets($path, 'php') as $php) {
                self::assertStringStartsWith('<?php', $php, $path);
                self::assertNotEmpty(token_get_all($php, TOKEN_PARSE));
            }
            preg_match_all('/\bweave\.(\w+)\(/', $text, $calls);
            foreach (array_unique($calls[1]) as $method) {
                self::assertTrue((new ReflectionMethod(Renderer::class, $method))->isPublic(), "$path uses $method");
            }
        }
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

    public function testFirstPageAndHeadingOverride(): void
    {
        $_SERVER['CRAFT_DEV_MODE'] = $_ENV['CRAFT_DEV_MODE'] = 'true';
        putenv('CRAFT_DEV_MODE=true');
        $guide = 'website/getting-started.md';
        $app = Host::boot(config: $this->snippets($guide, 'php')[0]);
        $view = $app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $entry = Entry::find()->section('home')->status(null)->one();
        self::assertInstanceOf(Entry::class, $entry);
        $entry->setFieldValues([
            'heading' => 'Forest walks',
            'introText' => 'Meet at the gate.',
            'editorNote' => 'Check opening hours.',
        ]);
        [$page, $heading] = $this->snippets($guide);
        $html = $view->renderString($page, compact('entry'));
        self::assertStringContainsString('[x] @weave/weave/fields/types/plain-text.twig', $html);
        $normalize = static fn(string $s) => preg_replace(['/<!--.*?-->/s', '/>\s+</'], ['', '><'], $s);
        self::assertSame($normalize($this->snippets($guide, 'html')[0]), $normalize(trim($html)));
        $path = Craft::getAlias('@root') . '/themes/default/twig/fields/field--heading.twig';
        self::assertFileDoesNotExist($path);
        try {
            file_put_contents($path, $heading);
            $result = $view->renderString($page, compact('entry'));
            self::assertStringContainsString($this->snippets('website/guides/debugging.md', 'html')[0], $result);
            self::assertStringContainsString('<h1 class="field--heading">Forest walks</h1>', $result);
            $entry->setFieldValue('heading', 'A & B');
            self::assertStringContainsString('A &amp; B', $view->renderString($page, compact('entry')));
        } finally {
            unlink($path);
        }
    }
}
