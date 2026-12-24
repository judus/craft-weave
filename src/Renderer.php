<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\base\FieldInterface;
use craft\elements\Asset;
use craft\elements\Entry;
use craft\services\Elements;
use InvalidArgumentException;
use LogicException;
use Twig\Markup;

/**
 * Explicit Twig surface. Native Craft partials never pass through this renderer automatically.
 *
 * Keep variants mixed at the Twig boundary. Weak callers otherwise convert true and 1
 * into the same name before PresentationName can validate the original value.
 *
 * @phpstan-import-type Data from Images
 */
final class Renderer
{
    /** @var non-empty-list<string> */
    public readonly array $order;

    private readonly ElementTypes $types;
    private readonly Images $images;

    public function __construct(
        private readonly Templates $templates,
        private readonly FieldRenderer $fields,
        private readonly Sources $sources,
        private readonly Elements $elements,
        string $theme,
        ?ElementTypes $types = null,
        ?Images $images = null
    ) {
        $this->images = $images ?? new Images(new ImagePresets($sources), $elements);
        $this->types = $types ?? new ElementTypes($elements);
        $this->order = $sources->order($theme);
    }

    public function theme(string $name): self
    {
        return new self(
            $this->templates,
            $this->fields,
            $this->sources,
            $this->elements,
            $name,
            $this->types,
            $this->images
        );
    }

    /** @return Data */
    public function image(Asset $asset, ?string $preset = null): array
    {
        return $this->images->prepare($asset, $preset, $this->order);
    }

    /**
     * A stable key for one saved subject. Craft owns the fragment and its dependencies.
     *
     * @param string|null $variant
     */
    public function cacheKey(ElementInterface $element, mixed $variant = null, string $scope = 'view'): string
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

    /**
     * @param ElementInterface|iterable<ElementInterface>|null $elements
     * @param string|null $variant
     */
    public function view(ElementInterface|iterable|null $elements, mixed $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        return $this->stream(
            self::sequence($elements),
            fn(ElementInterface $element) => $this->native($element, $variant)
        );
    }

    private function native(ElementInterface $element, ?PresentationName $variant): Markup
    {
        $type = $this->types->resolve($element);
        $this->elements->collectCacheInfoForElement($element);
        $request = RenderRequest::element($this, $type->presentation($element, $variant), $element);
        return $this->templates->render($request, ['item' => $element, $type->variable => $element]);
    }

    /** @param string|null $variant */
    public function block(Entry $entry, mixed $variant = null): Markup
    {
        return $this->renderBlock($entry, PresentationName::variant($variant));
    }

    /**
     * @param Entry|iterable<Entry>|null $entries
     * @param string|null $variant
     */
    public function blocks(Entry|iterable|null $entries, mixed $variant = null): Markup
    {
        $variant = PresentationName::variant($variant);
        return $this->stream(
            $entries instanceof Entry ? [$entries] : ($entries ?? []),
            fn(Entry $entry) => $this->renderBlock($entry, $variant)
        );
    }

    private function renderBlock(Entry $entry, ?PresentationName $variant): Markup
    {
        $presentation = Presentation::block((string)$entry->getType()->handle, $variant);
        $request = $this->elementRequest($presentation, $entry);
        return $this->templates->render($request, ['entry' => $entry, 'item' => $entry, 'field' => null]);
    }

    /**
     * @param ElementInterface|iterable<ElementInterface>|null $items
     * @param string|null $variant
     * @param mixed $view Use mixed at the Twig boundary so PHP cannot coerce integers to booleans.
     */
    public function items(
        ElementInterface|iterable|null $items,
        FieldInterface|string $field,
        mixed $variant = null,
        mixed $view = false
    ): Markup {
        $variant = PresentationName::variant($variant);
        $mode = MemberView::from($view, $variant);
        $wrapper = Presentation::collection(self::handle($field), $variant);
        $field = is_string($field) ? null : $field;

        return $this->templates->batch(function () use ($items, $field, $wrapper, $mode): Markup {
            $members = [];
            $rendered = [];
            foreach (self::sequence($items) as $item) {
                $members[] = RenderRequest::snapshot($item);
                $html = $mode->native
                    ? $this->native($item, $mode->variant)
                    : $this->renderItem($item, $wrapper->name, $field, $mode->variant);
                if (trim((string)$html) !== '') {
                    $rendered[] = $html;
                }
            }
            if ($rendered === []) {
                return new Markup('', 'UTF-8');
            }
            $request = RenderRequest::collection($this, $wrapper, $field, $members, $mode);
            return $this->templates->render($request, ['items' => $rendered, 'field' => $field]);
        });
    }

    /** @param string|null $variant */
    public function item(ElementInterface $item, FieldInterface|string $field, mixed $variant = null): Markup
    {
        return $this->renderItem(
            $item,
            self::handle($field),
            is_string($field) ? null : $field,
            PresentationName::variant($variant)
        );
    }

    private static function handle(FieldInterface|string $field): string
    {
        return is_string($field) ? $field : (string)$field->handle;
    }

    private function renderItem(
        ElementInterface $item,
        string $handle,
        ?FieldInterface $field,
        ?PresentationName $variant
    ): Markup {
        $type = $this->types->resolve($item);
        $presentation = Presentation::item($handle, $variant, $field !== null && $item instanceof Entry);
        $request = $this->elementRequest($presentation, $item, $field);
        return $this->templates->render($request, ['item' => $item, $type->variable => $item, 'field' => $field]);
    }

    /**
     * @param ElementInterface|iterable<ElementInterface>|null $elements
     * @return iterable<ElementInterface>
     */
    private static function sequence(ElementInterface|iterable|null $elements): iterable
    {
        return $elements instanceof ElementInterface ? [$elements] : ($elements ?? []);
    }

    /**
     * @template T of ElementInterface
     * @param iterable<T> $elements
     * @param callable(T): Markup $render
     */
    private function stream(iterable $elements, callable $render): Markup
    {
        return $this->templates->batch(function () use ($elements, $render): Markup {
            $html = '';
            foreach ($elements as $element) {
                $part = $render($element);
                if (trim((string)$part) !== '') {
                    $html .= $part;
                }
            }
            return new Markup($html, 'UTF-8');
        });
    }
}
