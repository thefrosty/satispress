<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Filters;
use Cedaro\WP\Plugin\PluginInterface;
use TheFrosty\SatisPress\Provider\AddPluginIcons;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function has_filter;

class AddPluginIconsTest extends TestCase
{
    const BASENAME = 'satispress/satispress.php';

    const SLUG = 'satispress';

    const ICONS = [
        AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg',
        AddPluginIcons::ICON_1X => 'https://example.com/icon-128x128.png',
        AddPluginIcons::ICON_2X => 'https://example.com/icon-256x256.png',
    ];

    public function test_empty_icons_do_not_register_the_filter(): void
    {
        $provider = new AddPluginIcons([]);
        $provider->register_hooks();

        $this->assertFalse(has_filter('all_plugins', [$provider, 'filter_all_plugins']));
    }

    public function test_icons_register_the_filters(): void
    {
        $provider = new AddPluginIcons([AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg']);

        Filters\expectAdded('all_plugins')->once()->with([$provider, 'filter_all_plugins']);
        // After the update checker's own filters, so the icons aren't overwritten.
        Filters\expectAdded('plugins_api')->once()->with([$provider, 'filter_plugins_api'], 30, 3);
        Filters\expectAdded('site_transient_update_plugins')->once()->with([$provider, 'filter_update_plugins'], 20);

        $provider->register_hooks();
    }

    public function test_only_unknown_icons_do_not_register_filters(): void
    {
        $provider = new AddPluginIcons(['ignored' => 'https://example.com/nope.png']);
        $provider->register_hooks();

        $this->assertFalse(has_filter('all_plugins', [$provider, 'filter_all_plugins']));
    }

    public function test_plugins_api_adds_icons_to_satispress_information(): void
    {
        $result = (object)['slug' => self::SLUG];

        $result->{AddPluginIcons::PLUGIN_DATA_ICONS} = ['default' => 'https://example.com/default.png'];

        $result = $this->get_provider()->filter_plugins_api($result, AddPluginIcons::PLUGINS_API_ACTION, (object)['slug' => self::SLUG]);

        $this->assertSame(
            ['default' => 'https://example.com/default.png'] + self::ICONS,
            $result->{AddPluginIcons::PLUGIN_DATA_ICONS}
        );
    }

    public function test_plugins_api_ignores_other_requests(): void
    {
        $provider = $this->get_provider();
        $result = (object)['slug' => 'other'];

        $this->assertSame($result, $provider->filter_plugins_api($result, AddPluginIcons::PLUGINS_API_ACTION, (object)['slug' => 'other']));
        $this->assertObjectNotHasProperty(AddPluginIcons::PLUGIN_DATA_ICONS, $result);

        $result = (object)['slug' => self::SLUG];
        $provider->filter_plugins_api($result, 'query_plugins', (object)['slug' => self::SLUG]);
        $this->assertObjectNotHasProperty(AddPluginIcons::PLUGIN_DATA_ICONS, $result);

        $this->assertFalse($provider->filter_plugins_api(false, AddPluginIcons::PLUGINS_API_ACTION, (object)['slug' => self::SLUG]));
    }

    public function test_update_transient_adds_icons_to_satispress_rows(): void
    {
        $transient = (object)[
            'response' => [
                self::BASENAME => (object)[ 'new_version' => '4.1.0' ],
                'other/other.php' => (object)[ 'new_version' => '1.0.0' ],
            ],
            'no_update' => [],
        ];

        $transient = $this->get_provider()->filter_update_plugins($transient);

        $this->assertSame(self::ICONS, $transient->response[ self::BASENAME ]->{AddPluginIcons::PLUGIN_DATA_ICONS});
        $this->assertObjectNotHasProperty(AddPluginIcons::PLUGIN_DATA_ICONS, $transient->response['other/other.php']);

        $transient = (object)['no_update' => [self::BASENAME => (object)['new_version' => '4.0.1']]];
        $transient = $this->get_provider()->filter_update_plugins($transient);

        $this->assertSame(self::ICONS, $transient->no_update[ self::BASENAME ]->{AddPluginIcons::PLUGIN_DATA_ICONS});
    }

    public function test_update_transient_ignores_non_objects(): void
    {
        $this->assertFalse($this->get_provider()->filter_update_plugins(false));
    }

    public function test_filter_adds_known_icon_sizes(): void
    {
        $provider = new AddPluginIcons(
            [
                AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg',
                AddPluginIcons::ICON_1X => 'https://example.com/icon-128x128.png',
                'ignored' => 'https://example.com/nope.png',
            ]
        );
        $provider->set_plugin($this->get_plugin());

        $plugins = $provider->filter_all_plugins(
            [
                self::BASENAME => [ 'Name' => 'SatisPress' ],
                'other/other.php' => [ 'Name' => 'Other' ],
            ]
        );

        $icons = $plugins[ self::BASENAME ][ AddPluginIcons::PLUGIN_DATA_ICONS ];
        $this->assertSame('https://example.com/icon.svg', $icons[ AddPluginIcons::ICON_SVG ]);
        $this->assertSame('https://example.com/icon-128x128.png', $icons[ AddPluginIcons::ICON_1X ]);
        $this->assertArrayNotHasKey(AddPluginIcons::ICON_2X, $icons);
        $this->assertArrayNotHasKey('ignored', $icons);
        $this->assertArrayNotHasKey(AddPluginIcons::PLUGIN_DATA_ICONS, $plugins['other/other.php']);
    }

    public function test_filter_ignores_a_missing_satispress(): void
    {
        $provider = new AddPluginIcons([AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg']);
        $provider->set_plugin($this->get_plugin());

        $plugins = ['other/other.php' => ['Name' => 'Other']];

        $this->assertSame($plugins, $provider->filter_all_plugins($plugins));
    }

    protected function get_provider(): AddPluginIcons
    {
        $provider = new AddPluginIcons(self::ICONS);
        $provider->set_plugin($this->get_plugin());

        return $provider;
    }

    protected function get_plugin(): PluginInterface
    {
        $plugin = $this->createMock(PluginInterface::class);
        $plugin->method('get_basename')->willReturn(self::BASENAME);
        $plugin->method('get_slug')->willReturn(self::SLUG);

        return $plugin;
    }
}
