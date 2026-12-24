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

    public function testEmptyIconsDoNotRegisterTheFilter(): void
    {
        $provider = new AddPluginIcons([]);
        $provider->register_hooks();

        $this->assertFalse(has_filter('all_plugins', [$provider, 'filterAllPlugins']));
    }

    public function testIconsRegisterTheFilters(): void
    {
        $provider = new AddPluginIcons([AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg']);

        Filters\expectAdded('all_plugins')->once()->with([$provider, 'filterAllPlugins']);
        // After the update checker's own filters, so the icons aren't overwritten.
        Filters\expectAdded('plugins_api')->once()->with([$provider, 'filterPluginsApi'], 30, 3);
        Filters\expectAdded('site_transient_update_plugins')->once()->with([$provider, 'filterUpdatePlugins'], 20);

        $provider->register_hooks();
    }

    public function testOnlyUnknownIconsDoNotRegisterFilters(): void
    {
        $provider = new AddPluginIcons(['ignored' => 'https://example.com/nope.png']);
        $provider->register_hooks();

        $this->assertFalse(has_filter('all_plugins', [$provider, 'filterAllPlugins']));
    }

    public function testPluginsApiAddsIconsToSatispressInformation(): void
    {
        $result = (object)['slug' => self::SLUG];

        $result->{AddPluginIcons::PLUGIN_DATA_ICONS} = ['default' => 'https://example.com/default.png'];

        $result = $this->getProvider()->filterPluginsApi($result, AddPluginIcons::PLUGINS_API_ACTION, (object)['slug' => self::SLUG]);

        $this->assertSame(
            ['default' => 'https://example.com/default.png'] + self::ICONS,
            $result->{AddPluginIcons::PLUGIN_DATA_ICONS}
        );
    }

    public function testPluginsApiIgnoresOtherRequests(): void
    {
        $provider = $this->getProvider();
        $result = (object)['slug' => 'other'];

        $this->assertSame($result, $provider->filterPluginsApi($result, AddPluginIcons::PLUGINS_API_ACTION, (object)['slug' => 'other']));
        $this->assertObjectNotHasProperty(AddPluginIcons::PLUGIN_DATA_ICONS, $result);

        $result = (object)['slug' => self::SLUG];
        $provider->filterPluginsApi($result, 'query_plugins', (object)['slug' => self::SLUG]);
        $this->assertObjectNotHasProperty(AddPluginIcons::PLUGIN_DATA_ICONS, $result);

        $this->assertFalse($provider->filterPluginsApi(false, AddPluginIcons::PLUGINS_API_ACTION, (object)['slug' => self::SLUG]));
    }

    public function testUpdateTransientAddsIconsToSatispressRows(): void
    {
        $transient = (object)[
            'response' => [
                self::BASENAME => (object)[ 'new_version' => '4.1.0' ],
                'other/other.php' => (object)[ 'new_version' => '1.0.0' ],
            ],
            'no_update' => [],
        ];

        $transient = $this->getProvider()->filterUpdatePlugins($transient);

        $this->assertSame(self::ICONS, $transient->response[ self::BASENAME ]->{AddPluginIcons::PLUGIN_DATA_ICONS});
        $this->assertObjectNotHasProperty(AddPluginIcons::PLUGIN_DATA_ICONS, $transient->response['other/other.php']);

        $transient = (object)['no_update' => [self::BASENAME => (object)['new_version' => '4.0.1']]];
        $transient = $this->getProvider()->filterUpdatePlugins($transient);

        $this->assertSame(self::ICONS, $transient->no_update[ self::BASENAME ]->{AddPluginIcons::PLUGIN_DATA_ICONS});
    }

    public function testUpdateTransientIgnoresNonObjects(): void
    {
        $this->assertFalse($this->getProvider()->filterUpdatePlugins(false));
    }

    public function testFilterAddsKnownIconSizes(): void
    {
        $provider = new AddPluginIcons(
            [
                AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg',
                AddPluginIcons::ICON_1X => 'https://example.com/icon-128x128.png',
                'ignored' => 'https://example.com/nope.png',
            ]
        );
        $provider->set_plugin($this->getPlugin());

        $plugins = $provider->filterAllPlugins(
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

    public function testFilterIgnoresAMissingSatispress(): void
    {
        $provider = new AddPluginIcons([AddPluginIcons::ICON_SVG => 'https://example.com/icon.svg']);
        $provider->set_plugin($this->getPlugin());

        $plugins = ['other/other.php' => ['Name' => 'Other']];

        $this->assertSame($plugins, $provider->filterAllPlugins($plugins));
    }

    protected function getProvider(): AddPluginIcons
    {
        $provider = new AddPluginIcons(self::ICONS);
        $provider->set_plugin($this->getPlugin());

        return $provider;
    }

    protected function getPlugin(): PluginInterface
    {
        $plugin = $this->createMock(PluginInterface::class);
        $plugin->method('get_basename')->willReturn(self::BASENAME);
        $plugin->method('get_slug')->willReturn(self::SLUG);

        return $plugin;
    }
}
