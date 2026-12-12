<?php
declare ( strict_types = 1 );

namespace SatisPress\Test\Unit\Provider;

use Brain\Monkey\Filters;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use SatisPress\Package;
use SatisPress\Provider\PackageArchiver;
use SatisPress\Release;
use SatisPress\ReleaseManager;
use SatisPress\Repository\PackageRepository;
use SatisPress\Test\Unit\TestCase;

class PackageArchiverTest extends TestCase {
	const HOOK = 'pre_set_site_transient_update_themes';

	const PACKAGE_URL = 'https://example.org/basic-2.0.zip';

	public static function invalid_row_provider(): array {
		return [
			'null new_version'    => [ [ 'new_version' => null, 'package' => self::PACKAGE_URL ] ],
			'missing new_version' => [ [ 'package' => self::PACKAGE_URL ] ],
			'empty package'       => [ [ 'new_version' => '2.0', 'package' => '' ] ],
			'non-scalar package'  => [ [ 'new_version' => '2.0', 'package' => [] ] ],
		];
	}

	#[DataProvider( 'invalid_row_provider' )]
	public function test_incomplete_update_rows_are_skipped( array $row ): void {
		$release_manager = $this->get_release_manager();
		$release_manager->expects( $this->never() )->method( 'archive' );

		$transient = $this->run_archive_updates( $this->get_archiver( $release_manager ), $row );

		$this->assertSame( $row, $transient->response['basic'] );
	}

	public function test_update_version_is_sanitized(): void {
		$release_manager = $this->get_release_manager();
		$release_manager
			->expects( $this->once() )
			->method( 'archive' )
			->with(
				$this->callback(
					fn( Release $release ) => '2.0' === $release->get_version()
						&& self::PACKAGE_URL === $release->get_source_url()
				)
			)
			->willReturnArgument( 0 );

		$this->run_archive_updates(
			$this->get_archiver( $release_manager ),
			[
				'new_version' => '2.0 | built on 01.02.2021 10:00',
				'package'     => self::PACKAGE_URL,
			]
		);
	}

	public function test_unmanaged_updates_are_skipped(): void {
		$release_manager = $this->get_release_manager();
		$release_manager->expects( $this->never() )->method( 'archive' );

		$this->run_archive_updates(
			$this->get_archiver( $release_manager, false ),
			[
				'new_version' => '2.0',
				'package'     => self::PACKAGE_URL,
			]
		);
	}

	public function test_missing_package_is_skipped_when_option_changes(): void {
		$packages = $this->createMock( PackageRepository::class );
		$packages->method( 'first_where' )->willReturn( null );

		$release_manager = $this->get_release_manager();
		$release_manager->expects( $this->never() )->method( 'archive' );

		$archiver = new PackageArchiver( $packages, $this->createMock( PackageRepository::class ), $release_manager, new NullLogger() );
		$archiver->archive_on_option_update( [], [ 'removed-theme' ], 'satispress_themes' );
	}

	protected function run_archive_updates( PackageArchiver $archiver, array $row ): object {
		Filters\expectApplied( self::HOOK )
			->once()
			->andReturnUsing( fn( $value ) => $archiver->archive_updates( $value ) );

		return apply_filters( self::HOOK, (object) [ 'response' => [ 'basic' => $row ] ] );
	}

	protected function get_archiver( ReleaseManager $release_manager, bool $is_managed = true ): PackageArchiver {
		$package = $this->createMock( Package::class );
		$package->method( 'get_name' )->willReturn( 'satispress/basic' );
		$package->method( 'get_slug' )->willReturn( 'basic' );

		$packages = $this->createMock( PackageRepository::class );
		$packages->method( 'first_where' )->willReturn( $package );

		$managed = $this->createMock( PackageRepository::class );
		$managed->method( 'contains' )->willReturn( $is_managed );

		return new PackageArchiver( $packages, $managed, $release_manager, new NullLogger() );
	}

	protected function get_release_manager(): ReleaseManager {
		return $this->getMockBuilder( ReleaseManager::class )
			->disableOriginalConstructor()
			->getMock();
	}
}
