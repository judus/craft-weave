<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Support;

use craft\console\Application;
use craft\elements\Entry;
use craft\web\View;
use PHPUnit\Framework\TestCase;
use Twig\Error\Error as TwigError;
use Twig\Error\RuntimeError;
use yii\db\Transaction;

abstract class CraftTestCase extends TestCase
{
    protected Application $app;
    protected View $view;
    private ?Transaction $transaction = null;

    protected function setUp(): void
    {
        $this->app = Host::boot();
        $this->transaction = $this->app->getDb()->beginTransaction();
        $this->view = $this->app->getView();
        $this->view->setTemplateMode(View::TEMPLATE_MODE_SITE);
    }

    protected function tearDown(): void
    {
        $this->transaction?->rollBack();
    }

    /** @param array<string, mixed> $variables */
    protected function assertCycle(string $template, array $variables, string $identity): void
    {
        // Bound even a broken recursion guard without masking the expected exception.
        $attempts = 0;
        $this->view->on(View::EVENT_BEFORE_RENDER_TEMPLATE, static function () use (&$attempts): void {
            self::assertLessThan(30, ++$attempts, 'Unbounded render recursion.');
        });
        for ($i = 0; $i < 2; ++$i) {
            $previous = $attempts;
            try {
                $this->view->renderString($template, $variables);
                self::fail('Cycle was accepted.');
            } catch (TwigError $error) {
                self::assertInstanceOf(RuntimeError::class, $error);
                self::assertStringContainsString('Circular Weave render', $error->getMessage());
                self::assertStringContainsString($identity, $error->getMessage());
            }
            self::assertGreaterThan($previous, $attempts, 'Failed render left a stale guard.');
        }
    }

    protected function entry(string $type, ?string $section = null): Entry
    {
        $entries = $this->app->getEntries();
        $entryType = $entries->getEntryTypeByHandle($type);
        self::assertNotNull($entryType);
        $entry = new Entry([
            'typeId' => $entryType->id,
            'siteId' => $this->app->getSites()->getPrimarySite()->id,
        ]);
        if ($section !== null) {
            $model = $entries->getSectionByHandle($section);
            self::assertNotNull($model);
            $entry->sectionId = $model->id;
        }
        return $entry;
    }
}
