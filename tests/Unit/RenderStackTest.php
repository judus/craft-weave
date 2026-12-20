<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Unit;

use craft\elements\Entry;
use craft\fieldlayoutelements\CustomField;
use craft\fields\PlainText;
use craft\services\Elements;
use craft\web\View;
use LogicException;
use Maduser\Craft\Weave\FieldRenderer;
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\MemberView;
use Maduser\Craft\Weave\Presentation;
use Maduser\Craft\Weave\PresentationName;
use Maduser\Craft\Weave\Renderer;
use Maduser\Craft\Weave\RenderRequest;
use Maduser\Craft\Weave\RenderStack;
use Maduser\Craft\Weave\SourceLoader;
use Maduser\Craft\Weave\Sources;
use Maduser\Craft\Weave\Templates;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RenderStackTest extends TestCase
{
    private Renderer $renderer;

    protected function setUp(): void
    {
        $sources = new Sources(['default' => [], 'forest' => ['extends' => 'default']], __DIR__ . '/../fixtures');
        $templates = new Templates(
            $this->createStub(View::class),
            new SourceLoader($sources),
            $this->createStub(Elements::class),
            false
        );
        $fields = new FieldRenderer($templates, 'Content', new FieldTypes());
        $this->renderer = new Renderer($templates, $fields, $sources, $this->createStub(Elements::class), 'default');
    }

    private function entry(?int $id, int $site = 1): Entry
    {
        $entry = $this->createStub(Entry::class);
        $entry->id = $id;
        $entry->siteId = $site;
        return $entry;
    }

    public function testCrossThemeCycleReportsTheChainAndUnwinds(): void
    {
        $stack = new RenderStack();
        $view = Presentation::view('entries', 'entry', 'home', null);
        $first = RenderRequest::element($this->renderer, $view, $this->entry(23));
        $child = RenderRequest::element($this->renderer->theme('forest'), $view, $this->entry(23));
        $again = RenderRequest::element($this->renderer->theme('default'), $view, $this->entry(23));
        $render = static fn(): string => 'ok';
        try {
            $stack->render($first, fn(): string =>
                $stack->render($child, fn(): string =>
                    $stack->render($again, $render)));
            self::fail('Cycle was accepted.');
        } catch (LogicException $error) {
            self::assertStringContainsString(
                'default/entry--home(23@1) -> forest/entry--home(23@1) -> default/entry--home(23@1)',
                $error->getMessage()
            );
        }
        self::assertSame('ok', $stack->render($first, $render));
    }

    public function testUnrelatedTemplateExceptionAlsoUnwinds(): void
    {
        $stack = new RenderStack();
        $request = RenderRequest::element($this->renderer, Presentation::block('story', null), $this->entry(null));
        $failure = new RuntimeException('Template failed');
        try {
            $stack->render($request, static fn(): string => throw $failure);
            self::fail('Missing template exception');
        } catch (RuntimeException $error) {
            self::assertSame($failure, $error);
        }
        self::assertSame('retry', $stack->render($request, static fn(): string => 'retry'));
    }

    public function testNormalizedPresentationAndSiteRemainPartOfIdentity(): void
    {
        $request = fn(Presentation $view, int $site = 1): RenderRequest =>
            RenderRequest::element($this->renderer, $view, $this->entry(5, $site));
        $short = PresentationName::variant('shortView');
        $view = Presentation::view('entries', 'entry', 'story', $short);
        $equivalent = Presentation::view('entries', 'entry', 'story', PresentationName::variant('short-view'));
        $other = Presentation::view('entries', 'entry', 'story', PresentationName::variant('longView'));
        $first = $request($view);
        self::assertTrue($first->matches($request($equivalent)));
        self::assertFalse($first->matches($request($view, 2)));
        self::assertFalse($first->matches($request(Presentation::block('story', $short))));
        self::assertFalse($first->matches($request($other)));
    }

    public function testUnsavedElementsAreComparedByInstanceAndSite(): void
    {
        $entry = $this->entry(null);
        $view = Presentation::view('entries', 'entry', 'home', null);
        $first = RenderRequest::element($this->renderer, $view, $entry);
        self::assertTrue($first->matches(RenderRequest::element($this->renderer, $view, $entry)));
        self::assertFalse($first->matches(RenderRequest::element($this->renderer, $view, $this->entry(null))));
        $entry->siteId = 2;
        self::assertFalse($first->matches(RenderRequest::element($this->renderer, $view, $entry)));
    }

    public function testCollectionIdentityIncludesStrategyAndOrderedMembers(): void
    {
        $members = [RenderRequest::snapshot($this->entry(1)), RenderRequest::snapshot($this->entry(2))];
        $request = fn(bool|string $view, bool $reverse = false): RenderRequest => RenderRequest::collection(
            $this->renderer,
            Presentation::collection('cards'),
            null,
            $reverse ? array_reverse($members) : $members,
            MemberView::from($view, null)
        );
        self::assertFalse($request(false)->matches($request(true)));
        self::assertFalse($request(true)->matches($request('teaser')));
        self::assertFalse($request('teaser')->matches($request('teaser', true)));
        self::assertTrue($request('smallView')->matches($request('small-view')));
        self::assertStringContainsString('view--small-view', $request('smallView')->describe());
    }

    public function testSameCssClassDoesNotCollapseLayoutInstancesOrFieldTypes(): void
    {
        $owner = $this->entry(5);
        $request = function (string $uid, string $type = 'plain-text') use ($owner): RenderRequest {
            $field = $this->createStub(PlainText::class);
            $field->layoutElement = $this->createStub(CustomField::class);
            $field->layoutElement->uid = $uid;
            return RenderRequest::element($this->renderer, Presentation::field($type, 'heading'), $owner, $field);
        };
        $first = $request('primary');
        self::assertTrue($first->matches($request('primary')));
        self::assertFalse($first->matches($request('secondary')));
        self::assertFalse($first->matches($request('primary', 'link')));
    }
}
