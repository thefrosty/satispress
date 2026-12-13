<?php
declare ( strict_types = 1 );

namespace SatisPress\Test\Unit\Provider;

use Cedaro\WP\Plugin\PluginInterface;
use SatisPress\Provider\AddPluginIcons;
use SatisPress\Test\Unit\TestCase;

class AddPluginIconsTest extends TestCase {
	const BASENAME = 'satispress/satispress.php';

	public function test_empty_icons_do_not_register_the_filter(): void {
		$provider = new AddPluginIcons( [] );
		$provider->register_hooks();

		$this->assertFalse( has_filter( 'all_plugins', [ $provider, 'filter_all_plugins' ] ) );
	}

	public function test_icons_register_the_filter(): void {
		$provider = new AddPluginIcons( [ AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg' ] );
		$provider->register_hooks();

		$this->assertNotFalse( has_filter( 'all_plugins', [ $provider, 'filter_all_plugins' ] ) );
	}

	public function test_filter_adds_known_icon_sizes(): void {
		$provider = new AddPluginIcons(
			[
				AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg',
				AddPluginIcons::ICON_1X  => 'https://example.com/icon-128x128.png',
				'ignored'                => 'https://example.com/nope.png',
			]
		);
		$provider->set_plugin( $this->get_plugin() );

		$plugins = $provider->filter_all_plugins(
			[
				self::BASENAME    => [ 'Name' => 'SatisPress' ],
				'other/other.php' => [ 'Name' => 'Other' ],
			]
		);

		$icons = $plugins[ self::BASENAME ][ AddPluginIcons::PLUGIN_DATA_ICONS ];
		$this->assertSame( 'https://example.com/icon.svg', $icons[ AddPluginIcons::ICON_SVG ] );
		$this->assertSame( 'https://example.com/icon-128x128.png', $icons[ AddPluginIcons::ICON_1X ] );
		$this->assertArrayNotHasKey( AddPluginIcons::ICON_2X, $icons );
		$this->assertArrayNotHasKey( 'ignored', $icons );
		$this->assertArrayNotHasKey( AddPluginIcons::PLUGIN_DATA_ICONS, $plugins['other/other.php'] );
	}

	public function test_filter_ignores_a_missing_satispress(): void {
		$provider = new AddPluginIcons( [ AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg' ] );
		$provider->set_plugin( $this->get_plugin() );

		$plugins = [ 'other/other.php' => [ 'Name' => 'Other' ] ];

		$this->assertSame( $plugins, $provider->filter_all_plugins( $plugins ) );
	}

	protected function get_plugin(): PluginInterface {
		$plugin = $this->createMock( PluginInterface::class );
		$plugin->method( 'get_basename' )->willReturn( self::BASENAME );

		return $plugin;
	}
}
