<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Screen;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Provider\AdminAssets;
use TheFrosty\SatisPress\Provider\CustomVendor;
use TheFrosty\SatisPress\Provider\HealthCheck;
use TheFrosty\SatisPress\Route\Composer;
use TheFrosty\SatisPress\Transformer\ComposerPackageTransformer;
use TheFrosty\WpUtilities\Utils\View;
use function __;
use function add_settings_field;
use function add_settings_section;
use function add_submenu_page;
use function apply_filters;
use function array_filter;
use function current_user_can;
use function esc_attr__;
use function esc_html__;
use function esc_url;
use function get_current_user_id;
use function is_array;
use function is_multisite;
use function menu_page_url;
use function preg_replace;
use function register_setting;
use function sprintf;
use function wp_enqueue_script;
use function wp_enqueue_script_module;
use function wp_enqueue_style;
use const ARRAY_FILTER_USE_KEY;

/**
 * The settings screen: the repository's packages, API keys, how to use it with Composer, and the settings.
 * @package TheFrosty\SatisPress\Screen
 */
class Settings extends AbstractScreen
{
    /**
     * Filter for the settings before they're saved.
     */
    final public const string FILTER_SANITIZE = 'satispress_sanitize_settings';

    /**
     * Slug of the screen, which is also the name of its settings group.
     */
    final public const string PAGE = 'satispress';

    private const string FIELD_VENDOR = 'satispress-vendor';

    private const string SECTION = 'default';

    private const string TAB_ACCESS = 'access';

    private const string TAB_COMPOSER = 'composer';

    private const string TAB_REPOSITORY = 'repository';

    private const string TAB_SETTINGS = 'settings';

    /**
     * Capabilities people need to see the tabs.
     */
    private const array TABS = [
        self::TAB_REPOSITORY => Capabilities::VIEW_PACKAGES,
        self::TAB_ACCESS => Capabilities::MANAGE_OPTIONS,
        self::TAB_COMPOSER => Capabilities::VIEW_PACKAGES,
        self::TAB_SETTINGS => Capabilities::MANAGE_OPTIONS,
    ];

    /**
     * Settings constructor.
     * @param HealthCheck $health_check Checks what Composer needs to connect.
     * @param View $view Renders the templates in the `views` directory.
     */
    public function __construct(private readonly HealthCheck $health_check, private readonly View $view)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction(is_multisite() ? 'network_admin_menu' : 'admin_menu', [$this, 'addMenuItem']);
        $this->addAction('admin_init', [$this, 'registerSettings']);
        $this->addFilter(
            (is_multisite() ? 'network_admin_' : '') . 'plugin_action_links_' . $this->getPlugin()->getBasename(),
            [$this, 'addSettingsLink']
        );
    }

    /**
     * Sanitize the settings.
     * @param mixed $value Settings. WordPress can pass something else than an array.
     * @return array
     */
    public function sanitizeSettings(mixed $value): array
    {
        $value = is_array($value) ? $value : [];

        if (!empty($value[CustomVendor::SETTING_VENDOR])) {
            $value[CustomVendor::SETTING_VENDOR] = preg_replace(
                '/[^a-z0-9_\-.]+/i',
                '',
                (string)$value[CustomVendor::SETTING_VENDOR]
            );
        }

        return (array)apply_filters(self::FILTER_SANITIZE, $value);
    }

    /**
     * Render the screen.
     */
    public function renderScreen(): void
    {
        $names = [
            self::TAB_REPOSITORY => __('Repository', 'satispress'),
            self::TAB_ACCESS => __('Access', 'satispress'),
            self::TAB_COMPOSER => __('Composer', 'satispress'),
            self::TAB_SETTINGS => __('Settings', 'satispress'),
        ];

        $this->view->render('screen-settings', [
            'packages_url' => Composer::getUrl(),
            'repository_url' => Composer::getRepositoryUrl(),
            'tabs' => array_filter(
                $names,
                static fn(string $tab): bool => current_user_can(self::TABS[$tab]),
                ARRAY_FILTER_USE_KEY
            ),
        ]);
    }

    /**
     * Render the field for the vendor.
     */
    public function renderVendorField(): void
    {
        $this->view->render('fields/vendor', [
            'default' => ComposerPackageTransformer::DEFAULT_VENDOR,
            'id' => self::FIELD_VENDOR,
            'name' => sprintf('%s[%s]', CustomVendor::OPTION_NAME, CustomVendor::SETTING_VENDOR),
            'value' => CustomVendor::getVendor(),
        ]);
    }

    /**
     * Add the screen to the Settings menu.
     */
    protected function addMenuItem(): void
    {
        $hook = add_submenu_page(
            is_multisite() ? 'settings.php' : 'options-general.php',
            __('SatisPress', 'satispress'),
            __('SatisPress', 'satispress'),
            Capabilities::MANAGE_OPTIONS,
            self::PAGE,
            [$this, 'renderScreen']
        );

        if ($hook !== false) {
            $this->addAction("load-{$hook}", [$this, 'loadScreen']);
        }
    }

    /**
     * Prepare the screen.
     */
    protected function loadScreen(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->addAction('admin_notices', [$this->health_check, 'displayNotices']);
        $this->addAction('network_admin_notices', [$this->health_check, 'displayNotices']);
    }

    /**
     * Enqueue the scripts and styles.
     */
    protected function enqueueAssets(): void
    {
        $user_id = get_current_user_id();
        $can_manage_packages = current_user_can(Capabilities::MANAGE_OPTIONS);

        wp_enqueue_style(AdminAssets::ADMIN_STYLE);
        wp_enqueue_script(AdminAssets::REPOSITORY_PACKAGES);
        wp_enqueue_script_module(AdminAssets::REPOSITORY_MODULE);
        wp_enqueue_script_module(AdminAssets::SETTINGS_MODULE);

        $this->addFilter(
            'script_module_data_' . AdminAssets::REPOSITORY_MODULE,
            static fn(): array => ['canManagePackages' => $can_manage_packages]
        );

        if (!$can_manage_packages) {
            $this->preloadRestData(['/satispress/v1/packages']);

            return;
        }

        $this->enqueueApiKeyManager($user_id, true);
        $this->preloadRestData([
            '/satispress/v1/packages',
            '/satispress/v1/apikeys?user=' . $user_id,
            '/satispress/v1/plugins?_fields=slug,name,type,author',
            '/satispress/v1/themes?_fields=slug,name,type,author',
        ]);
    }

    /**
     * Add a link to the screen on the Plugins screen.
     * @param mixed $actions Links.
     * @return mixed
     */
    protected function addSettingsLink(mixed $actions): mixed
    {
        if (!is_array($actions) || !current_user_can(Capabilities::MANAGE_OPTIONS)) {
            return $actions;
        }

        $link = sprintf(
            '<a href="%s" aria-label="%s">%s</a>',
            esc_url(menu_page_url(self::PAGE, false)),
            esc_attr__('Settings for SatisPress', 'satispress'),
            esc_html__('Settings', 'satispress')
        );

        return [self::PAGE => $link, ...$actions];
    }

    /**
     * Register the settings.
     */
    protected function registerSettings(): void
    {
        register_setting(self::PAGE, CustomVendor::OPTION_NAME, [
            'type' => 'object',
            'sanitize_callback' => [$this, 'sanitizeSettings'],
        ]);

        add_settings_section(self::SECTION, esc_html__('General', 'satispress'), '__return_null', self::PAGE);

        add_settings_field(
            self::FIELD_VENDOR,
            esc_html__('Vendor', 'satispress'),
            [$this, 'renderVendorField'],
            self::PAGE,
            self::SECTION,
            ['label_for' => self::FIELD_VENDOR]
        );
    }
}
