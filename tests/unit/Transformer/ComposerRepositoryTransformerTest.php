<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Transformer;

use DateTimeImmutable;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use TheFrosty\SatisPress\Transformer\PackageTransformer;
use TheFrosty\SatisPress\VersionParser;
use TheFrosty\Tests\SatisPress\TestCase;
use function array_is_list;

class ComposerRepositoryTransformerTest extends TestCase
{
    const MODIFIED_TIME = 1735689600;

    protected ComposerRepositoryTransformer $transformer;

    public function setUp(): void
    {
        parent::setUp();

        $composer_transformer = $this->createMock(PackageTransformer::class);
        $composer_transformer->method('transform')->willReturnArgument(0);

        $release_manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
        $release_manager->method('checksum')->willReturn('abc123');
        $release_manager
            ->method('publishedTime')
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

    public function testPackageVersionsAreAListWithPublishedTime(): void
    {
        $versions = $this->transformer->transformPackage($this->getPackage('basic'));

        $this->assertTrue(array_is_list($versions));
        $this->assertSame('1.0', $versions[0]['version']);
        $this->assertSame('2025-01-01T00:00:00+00:00', $versions[0]['published-time']);
    }

    public function testPackageWithoutReleasesHasNoVersions(): void
    {
        $this->assertSame([], $this->transformer->transformPackage($this->getPackage('empty', false)));
    }

    public function testRootIndexIsComposerV2Only(): void
    {
        $this->set_permalink_structure('/%postname%/');

        $repository = $this->createMock(PackageRepository::class);
        $repository->method('all')->willReturn([
            'zeta' => $this->getPackage('zeta'),
            'empty' => $this->getPackage('empty', false),
            'alpha' => $this->getPackage('alpha'),
        ]);

        $data = $this->transformer->transform($repository);

        $this->assertSame([], $data['packages']);
        $this->assertSame('http://example.org/satispress/p2/%package%.json', $data['metadata-url']);
        $this->assertSame(['satispress/alpha', 'satispress/zeta'], $data['available-packages']);
        $this->assertSame(ComposerRepositoryTransformer::COMPOSER_V1_VERSIONS, $data['warning-versions']);
        $this->assertSame(ComposerRepositoryTransformer::COMPOSER_V1_WARNING, $data['warning']);
    }

    public function testMetadataUrlWithoutPrettyPermalinks(): void
    {
        $this->set_permalink_structure('');

        $repository = $this->createMock(PackageRepository::class);
        $repository->method('all')->willReturn([]);

        $data = $this->transformer->transform($repository);

        $this->assertSame('http://example.org/?satispress_route=metadata&satispress_params[package]=%package%', $data['metadata-url']);
    }

    protected function getPackage(string $slug, bool $has_releases = true): Package
    {
        $package = $this->createMock(Package::class);
        $package->method('getSlug')->willReturn($slug);
        $package->method('getName')->willReturn('satispress/' . $slug);
        $package->method('getType')->willReturn('wordpress-plugin');
        $package->method('hasReleases')->willReturn($has_releases);
        $package->method('isInstalled')->willReturn(false);
        $package->method('getReleases')->willReturn($has_releases ? [new Release($package, '1.0')] : []);

        return $package;
    }
}
