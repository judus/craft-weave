<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Closure;
use craft\base\ElementInterface;
use craft\helpers\StringHelper;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use UnexpectedValueException;
use yii\base\InvalidConfigException;
use yii\helpers\Inflector;

/** A validated definition shared by native views, bespoke items and the inspector. */
final readonly class ElementType
{
    public string $family;
    public string $variable;
    public string $folder;
    public ?Closure $identity;

    /**
     * @param class-string<ElementInterface> $class
     * @param array<string, mixed> $options
     */
    public function __construct(string $class, array $options)
    {
        $short = (new ReflectionClass($class))->getShortName();
        $family = $options['family'] ?? StringHelper::toKebabCase($short);
        $this->family = self::segment($family, "$class.family");
        if (in_array($family, ['block', 'field', 'item', 'items'], true)) {
            throw new InvalidConfigException("Reserved Weave family '$family' for $class.");
        }
        $this->folder = self::segment($options['folder'] ?? Inflector::pluralize($family), "$class.folder");
        $variable = $options['variable'] ?? StringHelper::toCamelCase($family);
        if (
            !is_string($variable) || !preg_match('/^[a-z][A-Za-z0-9]*$/D', $variable)
            || in_array($variable, [
                'weave', 'attributes', 'className', 'name', 'variant', 'type', 'field', 'item', 'items', 'diagnostic',
                'craft', 'currentUser', 'currentSite', 'siteUrl', 'view', 'loop', 'true', 'false', 'null',
            ], true)
        ) {
            throw new InvalidConfigException("Invalid or reserved Weave variable for $class.");
        }
        $this->variable = $variable;
        $this->identity = self::resolver($class, $options['identity'] ?? null);
    }

    private static function segment(mixed $value, string $path): string
    {
        if (!is_string($value) || !preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $value)) {
            throw new InvalidConfigException("Expected a kebab-case name for $path.");
        }
        return $value;
    }

    private static function resolver(string $class, mixed $callback): ?Closure
    {
        if ($callback === null) {
            return null;
        }
        if (!is_callable($callback)) {
            throw new InvalidConfigException("Expected a callable or null for $class.identity.");
        }
        $closure = Closure::fromCallable($callback);
        $function = new ReflectionFunction($closure);
        $parameter = $function->getParameters()[0] ?? null;
        $input = $parameter?->getType();
        $output = $function->getReturnType();
        if (
            !$parameter || $parameter->isPassedByReference() || $function->getNumberOfRequiredParameters() > 1
            || ($input instanceof ReflectionNamedType && !in_array($input->getName(), ['mixed', 'object'], true)
                && !is_a($class, $input->getName(), true))
            || ($output instanceof ReflectionNamedType && !in_array($output->getName(), ['mixed', 'string'], true))
        ) {
            throw new InvalidConfigException("Expected $class.identity to accept one $class and return a string.");
        }
        return $closure;
    }

    public function presentation(ElementInterface $element, ?PresentationName $variant): Presentation
    {
        $handle = null;
        if ($this->identity !== null) {
            $handle = ($this->identity)($element);
            if (!is_string($handle) || $handle === '') {
                throw new UnexpectedValueException('Expected a nonempty Weave identity for ' . $element::class . '.');
            }
        }
        return Presentation::view($this->folder, $this->family, $handle, $variant);
    }
}
