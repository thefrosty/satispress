<?php
declare ( strict_types = 1 );

namespace SatisPress\Test\Unit;

use Brain\Monkey\Filters;
use PHPUnit\Framework\Attributes\DataProvider;

use function SatisPress\sanitize_version;

class SanitizeVersionTest extends TestCase {
	public static function version_provider(): array {
		return [
			'semver'                    => [ '1.2.3', '1.2.3' ],
			'v prefix'                  => [ 'v1.2', 'v1.2' ],
			'surrounding whitespace'    => [ ' 1.0 ', '1.0' ],
			'pre-release'               => [ '1.0.0-beta.2', '1.0.0-beta.2' ],
			'four parts'                => [ '12.6.2.1', '12.6.2.1' ],
			'build text (issue #202)'   => [ '2.7 | built on 11.12.2020 11:47', '2.7' ],
			'parenthesized build'       => [ '3.1 (build 5)', '3.1' ],
			'trailing label'            => [ '4.0.1 - premium', '4.0.1' ],
			'pre-release with build'    => [ '2.0-RC1 build 7', '2.0-RC1' ],
			'no version is unchanged'   => [ 'garbage', 'garbage' ],
			'empty'                     => [ '', '' ],
		];
	}

	#[DataProvider( 'version_provider' )]
	public function test_sanitize_version( string $version, string $expected ): void {
		$this->assertSame( $expected, sanitize_version( $version ) );
	}

	public function test_sanitized_version_is_filterable(): void {
		Filters\expectApplied( 'satispress_sanitize_version' )
			->once()
			->with( '2.7', '2.7 | built on 11.12.2020 11:47' )
			->andReturn( '2.7.1' );

		$this->assertSame( '2.7.1', sanitize_version( '2.7 | built on 11.12.2020 11:47' ) );
	}
}
