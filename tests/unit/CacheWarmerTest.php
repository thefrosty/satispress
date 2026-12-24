<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use TheFrosty\SatisPress\CacheWarmer;
use TheFrosty\SatisPress\Exception\FileDownloadFailed;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;

/**
 * @package TheFrosty\Tests\SatisPress
 */
class CacheWarmerTest extends TestCase
{
    public function testArchivesTheInstalledReleaseAndTheUpdate(): void
    {
        $archived = [];
        $release_manager = $this->createStub(ReleaseManager::class);
        $release_manager->method('archive')->willReturnCallback(static function (Release $release) use (&$archived): Release {
            $archived[] = $release->getVersion();

            return $release->getVersion() === '1.1.0' ? throw new FileDownloadFailed('No access.') : $release;
        });

        $transformer = $this->createStub(ComposerRepositoryTransformer::class);
        $transformer->method('transformPackage')->willReturn([['version' => '1.0.0']]);

        $package = new PackageFactory($release_manager)->create(Package::TYPE_PLUGIN)
            ->setSlug('basic')
            ->setInstalled(true)
            ->setInstalledVersion('1.0.0')
            ->addRelease('0.9.0')
            ->addRelease('1.0.0')
            ->addRelease('1.1.0', 'https://example.org/basic.zip')
            ->build();

        $errors = [];

        $this->assertSame(1, new CacheWarmer($release_manager, $transformer)->warm($package, $errors));
        $this->assertSame(['1.1.0' => 'No access.'], $errors);
        $this->assertSame(['1.0.0', '1.1.0'], $archived);
    }
}
