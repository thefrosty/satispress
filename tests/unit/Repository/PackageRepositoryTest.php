<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Repository;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\Repository\CachedRepository;
use TheFrosty\SatisPress\Repository\ManagedPackages;
use TheFrosty\SatisPress\Repository\MultiRepository;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\Tests\SatisPress\TestCase;
use function array_map;

/**
 * Tests finding packages in repositories.
 * @package TheFrosty\Tests\SatisPress\Repository
 */
class PackageRepositoryTest extends TestCase
{
    private int $loaded = 0;

    public static function argsProvider(): array
    {
        return [
            'slug' => [['slug' => 'basic'], ['Basic Plugin', 'Basic Theme']],
            'slug and type' => [['slug' => 'basic', 'type' => Package::TYPE_THEME], ['Basic Theme']],
            'plugin file as the slug' => [['slug' => 'basic/basic.php', 'type' => Package::TYPE_PLUGIN], ['Basic Plugin']],
            'basename' => [['basename' => 'other.php'], ['Other Plugin']],
            'name' => [['name' => 'Other Plugin'], ['Other Plugin']],
            'no match' => [['slug' => 'missing'], []],
            'only part of it matches' => [['slug' => 'other', 'type' => Package::TYPE_THEME], []],
            'unknown argument' => [['slug' => 'basic', 'color' => 'red'], []],
        ];
    }

    #[DataProvider('argsProvider')]
    public function testFindsPackages(array $args, array $expected): void
    {
        $repository = $this->getRepository();
        $names = array_map(static fn(Package $package): string => $package->getName(), $repository->where($args));

        $this->assertSame($expected, $names);
        $this->assertSame($expected !== [], $repository->contains($args));
        $this->assertSame($expected[0] ?? null, $repository->firstWhere($args)?->getName());
    }

    public function testFilter(): void
    {
        $themes = $this->getRepository()->withFilter(static fn(Package $package): bool => $package instanceof Theme);

        $this->assertCount(1, $themes->all());
        $this->assertFalse($themes->contains(['slug' => 'other']));
    }

    public function testCachedRepositoryLoadsPackagesOnce(): void
    {
        $repository = new CachedRepository($this->getRepository());
        $this->assertSame(0, $this->loaded);

        $repository->all();
        $repository->firstWhere(['slug' => 'basic']);
        $this->assertSame(1, $this->loaded);
    }

    public function testMultiRepository(): void
    {
        $this->assertSame([], new MultiRepository([])->all());
        $this->assertCount(6, new MultiRepository([$this->getRepository(), $this->getRepository()])->all());
    }

    public function testManagedPackagesOnlyReadStorageForPackagesWhoseReleasesAreUsed(): void
    {
        $release_manager = $this->createMock(ReleaseManager::class);
        $release_manager
            ->expects($this->once())
            ->method('all')
            ->with($this->callback(static fn(Package $package): bool => $package->getSlug() === 'other'))
            ->willReturn([]);

        $package = new ManagedPackages($this->getRepository(), new PackageFactory($release_manager))
            ->firstWhere(['slug' => 'other']);

        $this->assertInstanceOf(Plugin::class, $package);
        $this->assertSame('other.php', $package->getBasename());
        $this->assertFalse($package->hasReleases());
    }

    private function getRepository(): PackageRepository
    {
        $load = function (): array {
            ++$this->loaded;

            return [
                new Plugin('basic/basic.php', name: 'Basic Plugin', slug: 'basic', type: Package::TYPE_PLUGIN),
                new Plugin('other.php', name: 'Other Plugin', slug: 'other', type: Package::TYPE_PLUGIN),
                new Theme(name: 'Basic Theme', slug: 'basic', type: Package::TYPE_THEME),
            ];
        };

        return new class ($load) extends AbstractRepository {
            public function __construct(private readonly Closure $load)
            {
            }

            #[Override]
            public function all(): array
            {
                return ($this->load)();
            }
        };
    }
}
