<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Generator;
use yii\base\Event;

final class RegisterElementTypesEvent extends Event
{
    /** @var list<array{string, array<string, mixed>}> */
    private array $definitions = [];

    /** @param array<string, mixed> $options */
    public function register(string $class, array $options): void
    {
        $this->definitions[] = [$class, $options];
    }

    /** @return Generator<string, array<string, mixed>> */
    public function registrations(): Generator
    {
        foreach ($this->definitions as [$class, $options]) {
            yield $class => $options;
        }
    }
}
