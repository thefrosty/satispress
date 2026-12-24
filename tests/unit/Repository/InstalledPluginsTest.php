<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Repository;

use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\Tests\SatisPress\TestCase;

class InstalledPluginsTest extends TestCase
{
    public function testGetPluginFromSource(): void
    {
        $repository = $this->getContainer()->get(ServiceProvider::REPOSITORY_PLUGINS);
        $package = $repository->firstWhere(['slug' => 'basic/basic.php']);

        $this->assertInstanceOf(Plugin::class, $package);
    }
}
