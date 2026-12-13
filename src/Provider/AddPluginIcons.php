<?php
/**
 * Plugin icons provider.
 *
 * A copy of TheFrosty\WpUtilities\WpAdmin\AddPluginIcons, to use until
 * SatisPress moves from cedaro/wp-plugin to thefrosty/wp-utilities.
 *
 * @package SatisPress
 * @license GPL-2.0-or-later
 * @since 4.1.0
 */

declare ( strict_types = 1 );

namespace SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;

/**
 * Adds SatisPress' icons to its plugin data in the admin.
 *
 * @link https://github.com/thefrosty/wp-utilities/blob/develop/src/WpAdmin/AddPluginIcons.php
 *
 * @since 4.1.0
 */
class AddPluginIcons extends AbstractHookProvider {
	/**
	 * Icon key for the 128x128 image.
	 *
	 * @var string
	 */
	final public const string ICON_1X = '1x';

	/**
	 * Icon key for the 256x256 image.
	 *
	 * @var string
	 */
	final public const string ICON_2X = '2x';

	/**
	 * Icon key for the SVG image.
	 *
	 * @var string
	 */
	final public const string ICON_SVG = 'svg';

	/**
	 * Plugin data key that holds the icons.
	 *
	 * @var string
	 */
	final public const string PLUGIN_DATA_ICONS = 'icons';

	/**
	 * Constructor method.
	 *
	 * @since 4.1.0
	 *
	 * @param array<string, string> $icons Icon URLs keyed by size. Example: [
	 *     'svg' => '<url>/icon.svg',
	 *     '1x'  => '<url>/icon-128x128.png',
	 *     '2x'  => '<url>/icon-256x256.png',
	 * ].
	 * @link https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/
	 */
	public function __construct(
		private readonly array $icons
	) {
	}

	/**
	 * Register hooks.
	 *
	 * @since 4.1.0
	 */
	public function register_hooks() {
		if ( ! empty( $this->icons ) ) {
			add_filter( 'all_plugins', [ $this, 'filter_all_plugins' ] );
		}
	}

	/**
	 * Add the icons to SatisPress' plugin data.
	 *
	 * @since 4.1.0
	 *
	 * @link https://gist.github.com/robincornett/1fe6045b1acc64a329460e5c6023853e
	 *
	 * @param array<string, array<string, mixed>> $plugins Plugin data keyed by basename.
	 * @return array<string, array<string, mixed>>
	 */
	public function filter_all_plugins( array $plugins ): array {
		$basename = $this->plugin->get_basename();

		if ( ! \array_key_exists( $basename, $plugins ) ) {
			return $plugins;
		}

		foreach ( [ self::ICON_SVG, self::ICON_1X, self::ICON_2X ] as $key ) {
			if ( \array_key_exists( $key, $this->icons ) ) {
				$plugins[ $basename ][ self::PLUGIN_DATA_ICONS ][ $key ] = $this->icons[ $key ];
			}
		}

		return $plugins;
	}
}
