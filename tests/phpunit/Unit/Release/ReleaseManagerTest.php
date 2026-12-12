<?php
declare ( strict_types = 1 );

namespace SatisPress\Test\Unit\Release;

use DateTimeInterface;
use SatisPress\Archiver;
use SatisPress\Package;
use SatisPress\Release;
use SatisPress\ReleaseManager;
use SatisPress\Storage\Storage;
use SatisPress\Test\Unit\TestCase;

class ReleaseManagerTest extends TestCase {
	const MODIFIED_TIME = 1735689600;

	public function test_published_time_is_artifact_modified_time_in_utc() {
		$package = $this->createMock( Package::class );
		$package->method( 'get_slug' )->willReturn( 'basic' );

		$storage = $this->createMock( Storage::class );
		$storage
			->expects( $this->once() )
			->method( 'modified_time' )
			->with( 'basic/basic-1.0.zip' )
			->willReturn( self::MODIFIED_TIME );

		$archiver = $this->getMockBuilder( Archiver::class )
			->disableOriginalConstructor()
			->getMock();

		$manager = new ReleaseManager( $storage, $archiver );
		$time    = $manager->published_time( new Release( $package, '1.0' ) );

		$this->assertSame( self::MODIFIED_TIME, $time->getTimestamp() );
		$this->assertSame( '2025-01-01T00:00:00+00:00', $time->format( DateTimeInterface::RFC3339 ) );
	}
}
