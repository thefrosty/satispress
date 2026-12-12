<?php
declare ( strict_types = 1 );

namespace SatisPress\Test\Unit\Transformer;

use Brain\Monkey\Functions;
use DateTimeImmutable;
use Psr\Log\NullLogger;
use SatisPress\Package;
use SatisPress\Release;
use SatisPress\ReleaseManager;
use SatisPress\Repository\PackageRepository;
use SatisPress\Test\Unit\TestCase;
use SatisPress\Transformer\ComposerRepositoryTransformer;
use SatisPress\Transformer\PackageTransformer;
use SatisPress\VersionParser;

class ComposerRepositoryTransformerTest extends TestCase {
	const MODIFIED_TIME = 1735689600;

	public function test_releases_include_published_time() {
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'network_home_url' )->returnArg();
		Functions\when( 'add_query_arg' )->returnArg( 2 );

		$package = $this->createMock( Package::class );
		$package->method( 'get_slug' )->willReturn( 'basic' );
		$package->method( 'get_name' )->willReturn( 'satispress/basic' );
		$package->method( 'get_type' )->willReturn( 'wordpress-plugin' );
		$package->method( 'has_releases' )->willReturn( true );
		$package->method( 'is_installed' )->willReturn( false );
		$package->method( 'get_releases' )->willReturn( [ new Release( $package, '1.0' ) ] );

		$repository = $this->createMock( PackageRepository::class );
		$repository->method( 'all' )->willReturn( [ 'basic' => $package ] );

		$composer_transformer = $this->createMock( PackageTransformer::class );
		$composer_transformer->method( 'transform' )->willReturnArgument( 0 );

		$release_manager = $this->getMockBuilder( ReleaseManager::class )
			->disableOriginalConstructor()
			->getMock();
		$release_manager->method( 'checksum' )->willReturn( 'abc123' );
		$release_manager
			->method( 'published_time' )
			->willReturn( new DateTimeImmutable( '@' . self::MODIFIED_TIME ) );

		$version_parser = $this->createMock( VersionParser::class );
		$version_parser->method( 'normalize' )->willReturn( '1.0.0.0' );

		$transformer = new ComposerRepositoryTransformer(
			$composer_transformer,
			$release_manager,
			$version_parser,
			new NullLogger()
		);

		$data = $transformer->transform( $repository );

		$this->assertSame(
			'2025-01-01T00:00:00+00:00',
			$data['packages']['satispress/basic']['1.0']['published-time']
		);
	}
}
