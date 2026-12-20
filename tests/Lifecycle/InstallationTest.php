<?php

declare(strict_types=1);

namespace Maduser\Craft\Weave\Tests\Lifecycle;

use Maduser\Craft\Weave\Tests\Support\Host;
use PHPUnit\Framework\TestCase;

final class InstallationTest extends TestCase
{
    public function testInstallUninstallAndReinstall(): void
    {
        $plugins = Host::boot('blank')->getPlugins();
        self::assertFalse($plugins->isPluginInstalled('weave'));
        $plugins->installPlugin('weave');
        self::assertTrue($plugins->isPluginInstalled('weave'));
        $plugins->uninstallPlugin('weave');
        self::assertFalse($plugins->isPluginInstalled('weave'));
        $plugins->installPlugin('weave');
        self::assertTrue($plugins->isPluginInstalled('weave'));
    }
}
