<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use craft\elements\Asset;
use craft\elements\Entry;
use craft\elements\User;
use craft\services\Elements;
use Maduser\Craft\Weave\ElementTypes;
use Maduser\Craft\Weave\PresentationName;
use Maduser\Craft\Weave\RegisterElementTypesEvent;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;
use yii\base\Event;
use yii\base\InvalidConfigException;

final class ElementTypesTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/CalendarEvent.php';
    }

    public function testLazyDiscoveryAndPropertyPrecedence(): void
    {
        $elements = $this->createMock(Elements::class);
        $elements->expects(self::once())->method('getAllElementTypes')->willReturn([CalendarEvent::class]);
        $types = new ElementTypes($elements, [
            CalendarEvent::class => ['family' => 'event'],
            Asset::class => ['identity' => null],
        ]);
        $listener = static function (RegisterElementTypesEvent $event): void {
            $event->register(CalendarEvent::class, ['family' => 'event-date', 'folder' => 'dates']);
            $event->register(CalendarEvent::class, ['identity' => static fn(CalendarEvent $event) => 'liveShow']);
        };
        Event::on(ElementTypes::class, ElementTypes::EVENT_REGISTER_ELEMENT_TYPES, $listener);
        try {
            $event = (new \ReflectionClass(CalendarEvent::class))->newInstanceWithoutConstructor();
            $type = $types->resolve($event);
            self::assertSame('event', $type->variable);
            $view = $type->presentation($event, PresentationName::variant('small'));
            self::assertSame(
                ['dates/event--live-show--small', 'dates/event--live-show', 'dates/event'],
                $view->candidates
            );
            self::assertNull($types->all()[Asset::class]->identity);
            self::assertSame('entries', $types->all()[Entry::class]->folder);
        } finally {
            Event::off(ElementTypes::class, ElementTypes::EVENT_REGISTER_ELEMENT_TYPES, $listener);
        }
    }

    public function testDiscoveryWithoutConfiguration(): void
    {
        $elements = $this->createStub(Elements::class);
        $elements->method('getAllElementTypes')->willReturn([CalendarEvent::class]);
        $type = (new ElementTypes($elements))->all()[CalendarEvent::class];
        self::assertSame('calendar-event', $type->family);
        self::assertSame('calendar-events', $type->folder);
        self::assertSame('calendarEvent', $type->variable);
    }

    /** @param array<string, mixed> $options */
    #[TestWith([['family' => 'entry']])]
    #[TestWith([['family' => 'block']])]
    #[TestWith([['variable' => 'item']])]
    #[TestWith([['folder' => '../staff']])]
    #[TestWith([['identity' => false]])]
    #[TestWith([[' typo' => 1]])]
    public function testInvalidUnusedDefinitionFailsDiscovery(array $options): void
    {
        $types = new ElementTypes($this->createStub(Elements::class), [CalendarEvent::class => $options]);
        $this->expectException(InvalidConfigException::class);
        $types->resolve($this->createStub(User::class));
    }

    public function testIntentionalSharedFamilyRequiresMatchingContracts(): void
    {
        $contract = ['family' => 'actor'];
        $types = new ElementTypes($this->createStub(Elements::class), [
            CalendarEvent::class => $contract, User::class => $contract,
        ]);
        self::assertSame('actors', $types->all()[User::class]->folder);
        $this->expectException(InvalidConfigException::class);
        (new ElementTypes($this->createStub(Elements::class), [
            CalendarEvent::class => $contract, User::class => $contract + ['folder' => 'staff'],
        ]))->all();
    }

    public function testPackageConflictsAreIndependentOfProjectOverrides(): void
    {
        $listener = static function (RegisterElementTypesEvent $event): void {
            $event->register(User::class, ['folder' => 'authors']);
            $event->register(User::class, ['folder' => 'people']);
        };
        Event::on(ElementTypes::class, ElementTypes::EVENT_REGISTER_ELEMENT_TYPES, $listener);
        try {
            $this->expectException(InvalidConfigException::class);
            $this->expectExceptionMessage('Conflicting Weave registrations');
            (new ElementTypes($this->createStub(Elements::class), [User::class => ['folder' => 'staff']]))->all();
        } finally {
            Event::off(ElementTypes::class, ElementTypes::EVENT_REGISTER_ELEMENT_TYPES, $listener);
        }
    }

    public function testWrongParameterTypeIsRejectedBeforeRendering(): void
    {
        $this->expectException(InvalidConfigException::class);
        (new ElementTypes($this->createStub(Elements::class), [
            User::class => ['identity' => static fn(Entry $entry) => 'member'],
        ]))->all();
    }

    public function testResolverCannotSilentlyLoseAnIdentity(): void
    {
        $types = new ElementTypes($this->createStub(Elements::class), [
            User::class => ['identity' => static fn(User $user) => null],
        ]);
        $this->expectException(UnexpectedValueException::class);
        $types->all()[User::class]->presentation($this->createStub(User::class), null);
    }
}
