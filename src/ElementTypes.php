<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use craft\base\ElementInterface;
use craft\elements\Address;
use craft\elements\Asset;
use craft\elements\Category;
use craft\elements\Entry;
use craft\elements\GlobalSet;
use craft\elements\Tag;
use craft\elements\User;
use craft\services\Elements;
use ReflectionClass;
use yii\base\Event;
use yii\base\InvalidConfigException;

final class ElementTypes
{
    public const EVENT_REGISTER_ELEMENT_TYPES = 'registerElementTypes';

    /** @var array<class-string<ElementInterface>, ElementType>|null */
    private ?array $types = null;

    /** @param array<array-key, mixed> $project */
    public function __construct(private readonly Elements $elements, private readonly array $project = [])
    {
    }

    public function resolve(ElementInterface $element): ElementType
    {
        $types = $this->all();
        $class = $element::class;
        do {
            if (isset($types[$class])) {
                return $types[$class];
            }
            $class = get_parent_class($class);
        } while ($class !== false);
        throw new InvalidConfigException('Unregistered Weave element type ' . $element::class . '.');
    }

    /** @return array<class-string<ElementInterface>, ElementType> */
    public function all(): array
    {
        // Wait for plugins to register their elements. Publish only the complete validated map.
        return $this->types ??= $this->discover();
    }

    /** @return array<class-string<ElementInterface>, ElementType> */
    private function discover(): array
    {
        $defaults = [
            Address::class => [],
            Asset::class => ['identity' => static fn(Asset $asset) => $asset->kind],
            Category::class => ['identity' => static fn(Category $category) => $category->getGroup()->handle],
            Entry::class => ['identity' => static fn(Entry $entry) =>
                $entry->getSection()->handle ?? $entry->getType()->handle],
            GlobalSet::class => ['identity' => static fn(GlobalSet $set) => $set->getHandle()],
            Tag::class => ['identity' => static fn(Tag $tag) => $tag->getGroup()->handle],
            User::class => [],
        ];
        $event = new RegisterElementTypesEvent();
        Event::trigger(self::class, self::EVENT_REGISTER_ELEMENT_TYPES, $event);
        $settings = $defaults + self::definitions(array_fill_keys($this->elements->getAllElementTypes(), []));
        foreach ([$event->registrations(), $this->project] as $layer) {
            foreach (self::definitions($layer) as $class => $changes) {
                $settings[$class] = $changes + ($settings[$class] ?? []);
            }
        }
        ksort($settings);
        $types = [];
        $families = [];
        foreach ($settings as $class => $options) {
            $type = new ElementType($class, $options);
            $other = $families[$type->family] ?? null;
            if (
                $other !== null && (
                    !isset($options['family'], $settings[$other]['family'])
                    || $types[$other]->folder !== $type->folder || $types[$other]->variable !== $type->variable
                    || ($types[$other]->identity === null) !== ($type->identity === null)
                )
            ) {
                throw new InvalidConfigException(
                    "Conflicting Weave family '$type->family' for $other and $class. Configure elementTypes."
                );
            }
            $families[$type->family] = $class;
            $types[$class] = $type;
        }
        return $types;
    }

    /**
     * @param iterable<array-key, mixed> $registrations
     * @return array<class-string<ElementInterface>, array<string, mixed>>
     */
    private static function definitions(iterable $registrations): array
    {
        $definitions = [];
        foreach ($registrations as $class => $options) {
            if (!is_string($class) || !is_a($class, ElementInterface::class, true) || !is_array($options)) {
                throw new InvalidConfigException("Expected Craft element settings at elementTypes.$class.");
            }
            $class = (new ReflectionClass($class))->getName();
            $definitions[$class] ??= [];
            foreach ($options as $key => $value) {
                if (
                    !in_array($key, ['family', 'folder', 'variable', 'identity'], true)
                    || ($key !== 'identity' && $value === null)
                ) {
                    throw new InvalidConfigException("Invalid Weave setting elementTypes.$class.$key.");
                }
                if (array_key_exists($key, $definitions[$class]) && $definitions[$class][$key] !== $value) {
                    throw new InvalidConfigException("Conflicting Weave registrations for $class.$key.");
                }
                $definitions[$class][$key] = $value;
            }
        }
        return $definitions;
    }
}
