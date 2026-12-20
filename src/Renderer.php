<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\base\FieldInterface;
use craft\elements\Asset;
use craft\elements\db\AssetQuery;
use craft\elements\Entry;
use craft\services\Elements;
use InvalidArgumentException;
use LogicException;
use Twig\Markup;

/** Explicit Twig surface. Native Craft partials never pass through this renderer automatically. */
final class Renderer
{
    /** @var non-empty-list<string> */
    public readonly array $order;

    public function __construct(
        private readonly Templates $templates,
        private readonly FieldRenderer $fields,
        private readonly Sources $sources,
        private readonly Elements $elements,
        string $theme
    ) {
        $this->order = $sources->order($theme);
    }

    public function theme(string $name): self
    {
        return new self($this->templates, $this->fields, $this->sources, $this->elements, $name);
    }

    /** A stable key for one saved subject. Craft owns the fragment and its dependencies. */
    public function cacheKey(ElementInterface $element, ?string $variant = null, string $scope = 'view'): string
    {
        if ($element->id === null) {
            throw new InvalidArgumentException('Weave cache keys require a saved element.');
        }
        if (trim($scope) === '') {
            throw new InvalidArgumentException('Weave cache key scope cannot be empty.');
        }

        return 'weave:' . hash('sha256', json_encode([
            $this->order[0],
            $element::class,
            $element->id,
            $element->siteId,
            PresentationName::variant($variant)?->value,
            $scope,
        ], JSON_THROW_ON_ERROR));
    }

    public function template(string $path): string
    {
        return $this->templates->exact($this->order, $path);
    }

    public function parentTemplate(string $origin = ''): string
    {
        return $this->templates->parent($this->order, $origin);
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

    private function elementRequest(
        Presentation $presentation,
        ElementInterface $element,
        ?FieldInterface $field = null
    ): RenderRequest {
        // Craft tracks Twig attribute reads, but a Weave template need not read any.
        $this->elements->collectCacheInfoForElement($element);
        return RenderRequest::element($this, $presentation, $element, $field);
    }

    public function field(ElementInterface $element, string $handle): Markup
    {
        return $this->fields($element, ['only' => [$handle]]);
    }

    /** @param array<string, mixed> $options */
    public function fields(ElementInterface $element, array $options = []): Markup
    {
        // An empty field can become visible on the next save, even if no template runs today.
        $this->elements->collectCacheInfoForElement($element);
        return $this->fields->fields($this, $element, $options);
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function view(Entry|iterable|null $entries, ?string $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        return $this->entries($entries, static function (Entry $entry) use ($variant): Presentation {
            $handle = $entry->getSection()->handle ?? $entry->getType()->handle;
            return Presentation::entry((string)$handle, $variant);
        });
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function blocks(Entry|iterable|null $entries, ?string $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        return $this->entries(
            $entries,
            static fn(Entry $entry): Presentation => Presentation::block((string)$entry->getType()->handle, $variant)
        );
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function items(Entry|iterable|null $entries, FieldInterface $field, ?string $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        return $this->templates->batch(function () use ($entries, $field, $variant): Markup {
            $handle = (string)$field->handle;
            $presentation = Presentation::item($handle, $variant);
            $members = [];
            $items = [];
            foreach (self::sequence($entries) as $entry) {
                $request = $this->elementRequest($presentation, $entry, $field);
                $members[] = $request->member();
                $html = $this->templates->render($request, compact('entry', 'field'));
                if (trim((string)$html) !== '') {
                    $items[] = $html;
                }
            }
            if ($items === []) {
                return new Markup('', 'UTF-8');
            }
            $wrapper = Presentation::collection($handle, $variant);
            $collection = RenderRequest::collection($this, $wrapper, $field, $members);
            return $this->templates->render($collection, compact('items', 'field'));
        });
    }

    public function item(Entry $entry, FieldInterface $field, ?string $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        $presentation = Presentation::item((string)$field->handle, $variant);
        $request = $this->elementRequest($presentation, $entry, $field);
        return $this->templates->render($request, compact('entry', 'field'));
    }

    /**
     * @param Entry|iterable<Entry>|null $entries
     * @return iterable<Entry>
     */
    private static function sequence(Entry|iterable|null $entries): iterable
    {
        return $entries instanceof Entry ? [$entries] : ($entries ?? []);
    }

    /**
     * @param Entry|iterable<Entry>|null $entries
     * @param callable(Entry): Presentation $presentation
     */
    private function entries(Entry|iterable|null $entries, callable $presentation): Markup
    {
        return $this->templates->batch(function () use ($entries, $presentation): Markup {
            $html = '';
            foreach (self::sequence($entries) as $entry) {
                $request = $this->elementRequest($presentation($entry), $entry);
                $part = $this->templates->render($request, ['entry' => $entry, 'field' => null]);
                if (trim((string)$part) !== '') {
                    $html .= $part;
                }
            }
            return new Markup($html, 'UTF-8');
        });
    }

    /** @param Asset|iterable<Asset>|null $asset */
    public function asset(Asset|iterable|null $asset, ?string $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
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

    private function renderAsset(Asset $asset, ?PresentationName $variant): Markup
    {
        $presentation = Presentation::asset((string)$asset->kind, $variant);
        return $this->templates->render($this->elementRequest($presentation, $asset), compact('asset'));
    }

    /** @param iterable<Asset>|null $assets */
    public function assets(?iterable $assets, ?string $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        return $this->templates->batch(function () use ($assets, $variant): Markup {
            $html = '';
            foreach ($assets ?? [] as $asset) {
                $html .= $this->renderAsset($asset, $variant);
            }
            return new Markup($html, 'UTF-8');
        });
    }
}
