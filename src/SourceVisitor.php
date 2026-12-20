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
        $name = $node->getSourceContext()?->getName();
        if ($name === null || !preg_match('~^_([a-z][a-z0-9-]*)/~', $name, $match)) {
            return $node;
        }
        $methodName = $method->getAttribute('value');
        $arity = ['parentTemplate' => 0, 'sourceUrl' => 1][$methodName] ?? null;
        $args = $node->getNode('arguments');
        // Twig stores alternating key/value nodes. Set the numeric key to preserve existing arguments.
        if ($arity !== null && $args instanceof ArrayExpression && count($args) === 2 * $arity) {
            $args->addElement(
                new ConstantExpression($methodName === 'parentTemplate' ? $name : $match[1], $node->getTemplateLine()),
                new ConstantExpression($arity, $node->getTemplateLine())
            );
        }
        return $node;
    }

    public function getPriority(): int
    {
        return 0;
    }
}
