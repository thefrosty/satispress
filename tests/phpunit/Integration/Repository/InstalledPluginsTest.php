<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\Repository;

use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\Tests\SatisPress\Integration\TestCase;
use function TheFrosty\SatisPress\plugin;

class InstalledPluginsTest extends TestCase
{
    public function test_get_plugin_from_source(): void
    {
        $repository = plugin()->get_container()['repository.plugins'];
        $package = $repository->first_where(['slug' => 'basic/basic.php']);

        $this->assertInstanceOf(Plugin::class, $package);
    }
}
