<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\base\FieldInterface;
use craft\elements\Asset;
use craft\elements\db\AssetQuery;
use craft\elements\Entry;
use LogicException;
use Twig\Markup;

/** Explicit Twig surface. Native Craft partials never pass through this renderer automatically. */
final class Renderer
{
    /** @var list<string> */
    public readonly array $order;

    public function __construct(
        private readonly Templates $templates,
        private readonly FieldRenderer $fields,
        private readonly Sources $sources,
        string $theme
    ) {
        $this->order = $sources->order($theme);
    }

    public function theme(string $name): self
    {
        return new self($this->templates, $this->fields, $this->sources, $name);
    }

    public function template(string $path): string
    {
        return $this->templates->exact($this->order, $path);
    }

    public function parentTemplate(string $origin = ''): string
    {
        [$source, $path] = $this->origin($origin);
        $index = array_search($source, $this->order, true);
        if ($index === false || !isset($this->order[$index + 1])) {
            throw new LogicException("No parent source for $origin in theme {$this->order[0]}.");
        }
        return $this->templates->exact(array_slice($this->order, $index + 1), $path);
    }

    public function themeUrl(string $path): string
    {
        return $this->sources->url($this->order[0], $path);
    }

    public function sourceUrl(string $path, ?string $source = null): string
    {
        if ($source === null) {
            throw new LogicException('Use weave.sourceUrl() in a source template or provide an explicit source.');
        }
        return $this->sources->url($source, $path);
    }

    /** @return array{string, string} */
    private function origin(string $origin): array
    {
        if (str_starts_with($origin, '_') && str_contains($origin, '/')) {
            [$source, $path] = explode('/', substr($origin, 1), 2);
            if (isset($this->sources->directories[$source])) {
                return [$source, $path];
            }
        }
        throw new LogicException('Use weave.parentTemplate() in a Weave source template.');
    }

    public function field(ElementInterface $element, string $handle): Markup
    {
        return $this->fields($element, ['only' => [$handle]]);
    }

    /** @param array<string, mixed> $options */
    public function fields(ElementInterface $element, array $options = []): Markup
    {
        return $this->fields->fields($this, $element, $options);
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function view(Entry|iterable|null $entries, ?string $variant = null): Markup
    {
        return $this->entries($entries, static function (Entry $entry) use ($variant): Presentation {
            $handle = $entry->getSection()->handle ?? $entry->getType()->handle;
            return Presentation::entry((string)$handle, $variant);
        });
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function blocks(Entry|iterable|null $entries, ?string $variant = null): Markup
    {
        return $this->entries(
            $entries,
            static fn(Entry $entry): Presentation => Presentation::block((string)$entry->getType()->handle, $variant)
        );
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function items(Entry|iterable|null $entries, FieldInterface $field, ?string $variant = null): Markup
    {
        $handle = (string)$field->handle;
        $request = Presentation::item($handle, $variant);
        return $this->entries(
            $entries,
            static fn(Entry $entry): Presentation => $request,
            $field,
            Presentation::collection($handle, $variant)
        );
    }

    public function item(Entry $entry, FieldInterface $field, ?string $variant = null): Markup
    {
        return $this->renderEntry($entry, Presentation::item((string)$field->handle, $variant), $field);
    }

    /**
     * @param Entry|iterable<Entry>|null $entries
     * @param callable(Entry): Presentation $presentation
     */
    private function entries(
        Entry|iterable|null $entries,
        callable $presentation,
        ?FieldInterface $field = null,
        ?Presentation $collection = null
    ): Markup {
        $items = [];
        foreach ($entries instanceof Entry ? [$entries] : ($entries ?? []) as $entry) {
            $html = $this->renderEntry($entry, $presentation($entry), $field);
            if (trim((string)$html) !== '') {
                $items[] = $html;
            }
        }
        if ($collection !== null && $items !== []) {
            return $this->templates->render($this, $collection, compact('items', 'field'));
        }

        return new Markup(implode('', $items), 'UTF-8');
    }

    private function renderEntry(Entry $entry, Presentation $request, ?FieldInterface $field = null): Markup
    {
        return $this->templates->render($this, $request, compact('entry', 'field'));
    }

    /** @param Asset|iterable<Asset>|null $asset */
    public function asset(Asset|iterable|null $asset, ?string $variant = null): Markup
    {
        if ($asset instanceof AssetQuery) {
            $asset = $asset->one();
        }
        if ($asset instanceof Asset) {
            return $this->renderAsset($asset, $variant);
        }
        foreach ($asset ?? [] as $first) {
            return $this->renderAsset($first, $variant);
        }
        return new Markup('', 'UTF-8');
    }

    private function renderAsset(Asset $asset, ?string $variant): Markup
    {
        $request = Presentation::asset((string)$asset->kind, $variant);
        return $this->templates->render($this, $request, ['asset' => $asset]);
    }

    /** @param iterable<Asset> $assets */
    public function assets(iterable $assets, ?string $variant = null): Markup
    {
        $html = '';
        foreach ($assets as $asset) {
            $html .= $this->renderAsset($asset, $variant);
        }
        return new Markup($html, 'UTF-8');
    }
}
