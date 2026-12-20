<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave;

use Generator;
use yii\base\Event;

final class RegisterFieldTypesEvent extends Event
{
    /** @var list<array{string, string}> Preserve every registration until conflicts have been checked. */
    private array $registrations = [];

    public function register(string $fieldClass, string $identity): void
    {
        $this->registrations[] = [$fieldClass, $identity];
    }

    /** @return Generator<string, string> */
    public function registrations(): Generator
    {
        foreach ($this->registrations as [$class, $identity]) {
            yield $class => $identity;
        }
    }
}
