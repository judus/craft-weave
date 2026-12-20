<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Twig\Environment;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\GetAttrExpression;
use Twig\Node\Expression\Variable\ContextVariable;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;

/** Bind the declaring Twig file at compile time, including inside overridden blocks. */
final class SourceVisitor implements NodeVisitorInterface
{
    public function __construct(private readonly SourceLoader $loader)
    {
    }

    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function leaveNode(Node $node, Environment $env): Node
    {
        if (!$node instanceof GetAttrExpression || $node->getAttribute('type') !== 'method') {
            return $node;
        }
        $target = $node->getNode('node');
        $method = $node->getNode('attribute');
        if (
            !$target instanceof ContextVariable || $target->getAttribute('name') !== 'weave'
            || !$method instanceof ConstantExpression
        ) {
            return $node;
        }
        $context = $node->getSourceContext();
        if ($context === null || ($name = $this->loader->declaration($context)) === null) {
            return $node;
        }
        $args = $node->getNode('arguments');
        if (!$args instanceof ArrayExpression) {
            return $node;
        }
        // Append a named argument so positional and named paths both keep their original keys.
        $count = count($args->getKeyValuePairs());
        $binding = match ($method->getAttribute('value')) {
            'parentTemplate' => $count === 0 ? ['origin', (string)$name] : null,
            'sourceUrl' => $count === 1 ? ['source', $name->source] : null,
            default => null,
        };
        if ($binding !== null) {
            [$key, $value] = $binding;
            $args->addElement(
                new ConstantExpression($value, $node->getTemplateLine()),
                new ConstantExpression($key, $node->getTemplateLine())
            );
        }
        return $node;
    }

    public function getPriority(): int
    {
        return 0;
    }
}
