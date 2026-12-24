<?php
/**
 * Plugin icons provider.
 *
 * A copy of TheFrosty\WpUtilities\WpAdmin\AddPluginIcons, to use until
 * SatisPress moves from cedaro/wp-plugin to thefrosty/wp-utilities.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 4.1.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use function add_filter;
use function array_flip;
use function array_intersect_key;
use function array_key_exists;
use function array_merge;
use function is_object;

/**
 * Adds SatisPress' icons wherever WordPress shows plugin icons: plugin data,
 * the plugin information API and update rows.
 *
 * @link https://github.com/thefrosty/wp-utilities/blob/develop/src/WpAdmin/AddPluginIcons.php
 *
 * @since 4.1.0
 */
class AddPluginIcons extends AbstractHookProvider
{
    /**
     * Icon key for the 128x128 image.
     */
    final public const string ICON_1X = '1x';

    /**
     * Icon key for the 256x256 image.
     */
    final public const string ICON_2X = '2x';

    /**
     * Icon key for the SVG image.
     */
    final public const string ICON_SVG = 'svg';

    /**
     * The `plugins_api` action that requests a plugin's details.
     */
    final public const string PLUGINS_API_ACTION = 'plugin_information';

    /**
     * Plugin data key that holds the icons.
     */
    final public const string PLUGIN_DATA_ICONS = 'icons';

    /**
     * Update transient groups that can hold SatisPress' row.
     */
    final public const array UPDATE_GROUPS = ['response', 'no_update'];

    /**
     * Constructor method.
     *
     * @since 4.1.0
     *
     * @param array<string, string> $icons Icon URLs keyed by size. Example: [
     *     'svg' => '<url>/icon.svg',
     *     '1x' => '<url>/icon-128x128.png',
     *     '2x' => '<url>/icon-256x256.png',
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
    public function register_hooks(): void
    {
        if (empty($this->get_icons())) {
            return;
        }

        add_filter('all_plugins', [$this, 'filter_all_plugins']);
        // After the update checker builds its plugin information (priority 20).
        add_filter('plugins_api', [$this, 'filter_plugins_api'], 30, 3);
        // After the update checker injects its update (priority 10).
        add_filter('site_transient_update_plugins', [$this, 'filter_update_plugins'], 20);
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
    public function filter_all_plugins(array $plugins): array
    {
        $basename = $this->plugin->get_basename();

        if (!array_key_exists($basename, $plugins)) {
            return $plugins;
        }

        $plugins[ $basename ][ self::PLUGIN_DATA_ICONS ] = $this->merge_icons($plugins[ $basename ][ self::PLUGIN_DATA_ICONS ] ?? []);

        return $plugins;
    }

    /**
     * Add the icons to SatisPress' plugin information.
     *
     * @since 4.1.0
     *
     * @param false|object|array $result The result object, array or false.
     * @param string $action The type of information being requested.
     * @param object $args Plugin API arguments.
     * @return mixed
     */
    public function filter_plugins_api($result, $action, $args): mixed
    {
        if (
            $action !== self::PLUGINS_API_ACTION
            || !is_object($result)
            || ( $args->slug ?? '' ) !== $this->plugin->get_slug()
        ) {
            return $result;
        }

        $result->{self::PLUGIN_DATA_ICONS} = $this->merge_icons($result->{self::PLUGIN_DATA_ICONS} ?? []);

        return $result;
    }

    /**
     * Add the icons to SatisPress' row in the plugin update transient.
     *
     * @since 4.1.0
     *
     * @param mixed $transient Value of the `update_plugins` site transient.
     * @return mixed
     */
    public function filter_update_plugins($transient): mixed
    {
        if (!is_object($transient)) {
            return $transient;
        }

        $basename = $this->plugin->get_basename();

        foreach (self::UPDATE_GROUPS as $group) {
            $item = $transient->{$group}[ $basename ] ?? null;

            if (is_object($item)) {
                $item->{self::PLUGIN_DATA_ICONS} = $this->merge_icons($item->{self::PLUGIN_DATA_ICONS} ?? []);
            }
        }

        return $transient;
    }

    /**
     * The configured icons, limited to the sizes WordPress supports.
     *
     * @since 4.1.0
     *
     * @return array<string, string>
     */
    protected function get_icons(): array
    {
        return array_intersect_key($this->icons, array_flip([self::ICON_SVG, self::ICON_1X, self::ICON_2X]));
    }

    /**
     * Merge the icons into an existing icons array; SatisPress' icons win.
     *
     * @since 4.1.0
     *
     * @param mixed $icons Existing icons.
     * @return array<string, string>
     */
    protected function merge_icons($icons): array
    {
        return array_merge((array)$icons, $this->get_icons());
    }
}
