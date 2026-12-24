<?php
/**
 * Settings screen provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.2.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Screen;

use TheFrosty\SatisPress\Authentication\ApiKey\ApiKeyRepository;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Provider\HealthCheck;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function add_settings_field;
use function add_settings_section;
use function add_submenu_page;
use function apply_filters;
use function array_merge;
use function array_unshift;
use function current_user_can;
use function esc_attr;
use function esc_attr__;
use function esc_html__;
use function esc_url;
use function get_current_user_id;
use function get_option;
use function is_array;
use function is_multisite;
use function is_network_admin;
use function menu_page_url;
use function preg_replace;
use function register_setting;
use function sprintf;
use function TheFrosty\SatisPress\get_packages_permalink;
use function TheFrosty\SatisPress\preload_rest_data;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_localize_script;

/**
 * Settings screen provider class.
 *
 * @since 0.2.0
 */
class Settings extends AbstractHookProvider
{
    /**
     * API Key repository.
     *
     * @var ApiKeyRepository
     */
    protected ApiKeyRepository $api_keys;

    /**
     * Create the setting screen.
     *
     * @param ApiKeyRepository $api_keys API Key repository.
     */
    public function __construct(ApiKeyRepository $api_keys)
    {
        $this->api_keys = $api_keys;
    }

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function addHooks(): void
    {
        if (is_multisite()) {
            $this->addAction('network_admin_menu', [$this, 'addMenuItem']);
        } else {
            $this->addAction('admin_menu', [$this, 'addMenuItem']);
        }

        $this->addFilter('plugin_action_links_' . $this->getPlugin()->getBasename(), [$this, 'addSettingsLink']);
        $this->addAction('admin_init', [$this, 'registerSettings']);
        $this->addAction('admin_init', [$this, 'addSections']);
        $this->addAction('admin_init', [$this, 'addSettings']);
    }

    /**
     * Sanitize settings.
     *
     * @since 0.2.0
     *
     * @param mixed $value Settings values.
     * @return array Sanitized and filtered settings values.
     */
    public function sanitizeSettings(mixed $value): array
    {
        // WordPress can pass a non-array, e.g. null when the option is deleted.
        $value = is_array($value) ? $value : [];

        if (!empty($value['vendor'])) {
            $value['vendor'] = preg_replace('/[^a-z0-9_\-.]+/i', '', (string)$value['vendor']);
        }

        return (array)apply_filters('satispress_sanitize_settings', $value);
    }

    /**
     * Display the screen.
     *
     * @since 0.2.0
     */
    public function renderScreen(): void
    {
        // The view uses these variables.
		// phpcs:disable SlevomatCodingStandard.Variables.UnusedVariable.UnusedVariable
        $permalink = esc_url(get_packages_permalink());

        $tabs = [
            'repository' => [
                'name' => esc_html__('Repository', 'satispress'),
                'capability' => Capabilities::VIEW_PACKAGES,
            ],
            'access' => [
                'name' => esc_html__('Access', 'satispress'),
                'capability' => Capabilities::MANAGE_OPTIONS,
                'is_active' => false,
            ],
            'composer' => [
                'name' => esc_html__('Composer', 'satispress'),
                'capability' => Capabilities::VIEW_PACKAGES,
            ],
            'settings' => [
                'name' => esc_html__('Settings', 'satispress'),
                'capability' => Capabilities::MANAGE_OPTIONS,
            ],
        ];

        $active_tab = 'repository';
		// phpcs:enable

        include $this->getPlugin()->getPath('views/screen-settings.php');
    }

    /**
     * Display a field for defining the vendor.
     *
     * @since 0.2.0
     */
    public function renderFieldVendor(): void
    {
        $value = $this->getSetting('vendor', '');
        ?>
        <p>
            <input type="text" name="satispress[vendor]" id="satispress-vendor" value="<?php echo esc_attr($value); ?>"><br />
            <span class="description">Default is <code>satispress</code></span>
        </p>
        <?php
    }

    /**
     * Add the settings menu item.
     *
     * @since 0.2.0
     */
    protected function addMenuItem(): void
    {
        $parent_slug = 'options-general.php';
        if (is_network_admin()) {
            $parent_slug = 'settings.php';
        }

        $page_hook = add_submenu_page(
            $parent_slug,
            esc_html__('SatisPress', 'satispress'),
            esc_html__('SatisPress', 'satispress'),
            Capabilities::MANAGE_OPTIONS,
            'satispress',
            [$this, 'renderScreen']
        );

        $this->addAction('load-' . $page_hook, [$this, 'loadScreen']);
    }

    /**
     * Set up the screen.
     *
     * @since 0.3.0
     */
    protected function loadScreen(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->addAction('admin_notices', [HealthCheck::class, 'displayAuthorizationNotice']);
        $this->addAction('admin_notices', [HealthCheck::class, 'displayPermalinkNotice']);
    }

    /**
     * Enqueue scripts and styles.
     *
     * @since 0.2.0
     */
    protected function enqueueAssets(): void
    {
        wp_enqueue_script('satispress-admin');
        wp_enqueue_style('satispress-admin');
        wp_enqueue_script('satispress-access');
        wp_enqueue_script('satispress-repository');

        wp_localize_script(
            'satispress-access',
            '_satispressAccessData',
            [
                'capabilities' => Capabilities::DOWNLOAD_PACKAGES,
                'editedUserId' => get_current_user_id(),
            ]
        );

        $preload_paths = [
            '/satispress/v1/packages',
        ];

        if (current_user_can(Capabilities::MANAGE_OPTIONS)) {
            $preload_paths = array_merge(
                $preload_paths,
                [
                    '/satispress/v1/apikeys?user=' . get_current_user_id(),
                    '/satispress/v1/plugins?_fields=slug,name,type',
                    '/satispress/v1/themes?_fields=slug,name,type',
                ]
            );
        }

        preload_rest_data($preload_paths);
    }

    /**
     * Add settings page link to the plugins page.
     *
     * @param array $actions An array of plugin action links.
     * @return array
     */
    protected function addSettingsLink(array $actions): array
    {
        array_unshift(
            $actions,
            sprintf(
                '<a href="%s" aria-label="%s">%s</a>',
                menu_page_url('satispress', false),
                esc_attr__('Settings for SatisPress', 'satispress'),
                esc_html__('Settings', 'satispress')
            ),
        );

        return $actions;
    }

    /**
     * Register settings.
     *
     * @since 0.2.0
     */
    protected function registerSettings(): void
    {
        register_setting('satispress', 'satispress', [$this, 'sanitizeSettings']);
    }

    /**
     * Add settings sections.
     *
     * @since 0.2.0
     */
    protected function addSections(): void
    {
        add_settings_section(
            'default',
            esc_html__('General', 'satispress'),
            '__return_null',
            'satispress'
        );
    }

    /**
     * Register individual settings.
     *
     * @since 0.2.0
     */
    protected function addSettings(): void
    {
        add_settings_field(
            'vendor',
            '<label for="satispress-vendor">' . esc_html__('Vendor', 'satispress') . '</label>',
            [$this, 'renderFieldVendor'],
            'satispress',
            'default'
        );
    }

    /**
     * Retrieve a setting.
     *
     * @since 0.2.0
     *
     * @param string $key Setting name.
     * @param mixed $default Optional. Default setting value.
     * @return mixed
     */
    protected function getSetting(string $key, mixed $default = null): mixed
    {
        $option = get_option('satispress');

        return $option[ $key ] ?? $default;
    }
}
