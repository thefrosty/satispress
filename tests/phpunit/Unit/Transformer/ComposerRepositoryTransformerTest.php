<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Transformer;

use Brain\Monkey\Functions;
use DateTimeImmutable;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use TheFrosty\SatisPress\Transformer\PackageTransformer;
use TheFrosty\SatisPress\VersionParser;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function array_is_list;

class ComposerRepositoryTransformerTest extends TestCase
{
    const MODIFIED_TIME = 1735689600;

    protected ComposerRepositoryTransformer $transformer;

    public function setUp(): void
    {
        parent::setUp();

        Functions\when('esc_url')->returnArg();
        Functions\when('network_home_url')->returnArg();
        Functions\when('home_url')->returnArg();

        $composer_transformer = $this->createMock(PackageTransformer::class);
        $composer_transformer->method('transform')->willReturnArgument(0);

        $release_manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
        $release_manager->method('checksum')->willReturn('abc123');
        $release_manager
            ->method('published_time')
            ->willReturn(new DateTimeImmutable('@' . self::MODIFIED_TIME));

        $version_parser = $this->createMock(VersionParser::class);
        $version_parser->method('normalize')->willReturn('1.0.0.0');

        $this->transformer = new ComposerRepositoryTransformer(
            $composer_transformer,
            $release_manager,
            $version_parser,
            new NullLogger()
        );
    }

    public function test_package_versions_are_a_list_with_published_time(): void
    {
        Functions\when('add_query_arg')->returnArg(2);

        $versions = $this->transformer->transform_package($this->get_package('basic'));

        $this->assertTrue(array_is_list($versions));
        $this->assertSame('1.0', $versions[0]['version']);
        $this->assertSame('2025-01-01T00:00:00+00:00', $versions[0]['published-time']);
    }

    public function test_package_without_releases_has_no_versions(): void
    {
        $this->assertSame([], $this->transformer->transform_package($this->get_package('empty', false)));
    }

    public function test_root_index_is_composer_v2_only(): void
    {
        Functions\when('get_option')->justReturn('/%postname%/');

        $repository = $this->createMock(PackageRepository::class);
        $repository->method('all')->willReturn([
            'zeta' => $this->get_package('zeta'),
            'empty' => $this->get_package('empty', false),
            'alpha' => $this->get_package('alpha'),
        ]);

        $data = $this->transformer->transform($repository);

        $this->assertSame([], $data['packages']);
        $this->assertSame('/satispress/p2/%package%.json', $data['metadata-url']);
        $this->assertSame(['satispress/alpha', 'satispress/zeta'], $data['available-packages']);
        $this->assertSame(ComposerRepositoryTransformer::COMPOSER_V1_VERSIONS, $data['warning-versions']);
        $this->assertSame(ComposerRepositoryTransformer::COMPOSER_V1_WARNING, $data['warning']);
    }

    public function test_metadata_url_without_pretty_permalinks(): void
    {
        Functions\when('get_option')->justReturn('');
        Functions\expect('add_query_arg')
            ->once()
            ->with(
                [
                    'satispress_route' => 'metadata',
                    'satispress_params[package]' => '%package%',
                ],
                '/'
            )
            ->andReturn('/?satispress_route=metadata&satispress_params[package]=%package%');

        $repository = $this->createMock(PackageRepository::class);
        $repository->method('all')->willReturn([]);

        $data = $this->transformer->transform($repository);

        $this->assertSame('/?satispress_route=metadata&satispress_params[package]=%package%', $data['metadata-url']);
    }

    protected function get_package(string $slug, bool $has_releases = true): Package
    {
        $package = $this->createMock(Package::class);
        $package->method('get_slug')->willReturn($slug);
        $package->method('get_name')->willReturn('satispress/' . $slug);
        $package->method('get_type')->willReturn('wordpress-plugin');
        $package->method('has_releases')->willReturn($has_releases);
        $package->method('is_installed')->willReturn(false);
        $package->method('get_releases')->willReturn($has_releases ? [new Release($package, '1.0')] : []);

        return $package;
    }
}
