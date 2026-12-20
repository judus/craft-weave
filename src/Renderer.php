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
    /** @var array<string, true> */
    private array $active = [];

    public function __construct(private readonly Templates $templates, private readonly FieldRenderer $fields)
    {
    }

    public function field(ElementInterface $element, string $handle): Markup
    {
        return $this->fields($element, ['only' => [$handle]]);
    }

    /** @param array<string, mixed> $options */
    public function fields(ElementInterface $element, array $options = []): Markup
    {
        return $this->fields->fields($element, $options);
    }

    /** @param Entry|iterable<Entry>|null $entries */
    public function view(Entry|iterable|null $entries, ?string $mode = null): Markup
    {
        return $this->entries($entries, static function (Entry $entry) use ($mode): Presentation {
            $handle = $entry->getSection()->handle ?? $entry->getType()->handle;
            return Presentation::entry((string)$handle, $mode);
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
    public function items(Entry|iterable|null $entries, FieldInterface $field): Markup
    {
        $item = Presentation::item((string)$field->handle);
        return $this->entries($entries, static fn(Entry $entry): Presentation => $item, $field);
    }

    /**
     * @param Entry|iterable<Entry>|null $entries
     * @param callable(Entry): Presentation $presentation
     */
    private function entries(
        Entry|iterable|null $entries,
        callable $presentation,
        ?FieldInterface $field = null
    ): Markup {
        $items = [];
        foreach ($entries instanceof Entry ? [$entries] : ($entries ?? []) as $entry) {
            $request = $presentation($entry);
            $key = ($entry->id ?? 'new-' . spl_object_id($entry)) . ":$entry->siteId:$request->className";
            if (isset($this->active[$key])) {
                throw new LogicException("Circular Weave render: $key.");
            }
            $this->active[$key] = true;
            try {
                $html = $this->templates->render($request, compact('entry', 'field'));
                if (trim((string)$html) !== '') {
                    $items[] = $html;
                }
            } finally {
                unset($this->active[$key]);
            }
        }
        if ($field !== null && $items !== []) {
            return $this->templates->collection($items);
        }

        return new Markup(implode('', $items), 'UTF-8');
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
        return $this->templates->render(Presentation::asset((string)$asset->kind, $variant), ['asset' => $asset]);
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
