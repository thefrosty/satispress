<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Repository;

use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\Tests\SatisPress\TestCase;
use function TheFrosty\SatisPress\plugin;

class InstalledPluginsTest extends TestCase
{
    public function testGetPluginFromSource(): void
    {
        $repository = plugin()->get_container()['repository.plugins'];
        $package = $repository->firstWhere(['slug' => 'basic/basic.php']);

        $this->assertInstanceOf(Plugin::class, $package);
    }
}
