<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Support;

use craft\web\View;
use Maduser\Craft\Weave\Renderer;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

abstract class MarkdownTestCase extends TestCase
{
    protected string $root;

    protected function read(string $path): string
    {
        $text = file_get_contents("$this->root/$path");
        self::assertNotFalse($text, $path);
        return $text;
    }

    /** @return list<string> */
    protected function snippets(string $path, string $language = 'twig'): array
    {
        preg_match_all('/^```' . $language . '\R(.*?)^```$/ms', $this->read($path), $matches);
        return array_map('trim', $matches[1]);
    }

    /** @param list<string> $pages */
    protected function checkPages(string $directory, array $pages): void
    {
        $view = Host::boot()->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
        $index = $this->read("$directory/index.md");
        foreach ($pages as $file) {
            $path = substr($file, strlen($this->root) + 1);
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
}
