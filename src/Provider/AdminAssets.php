<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function array_map;
use function filemtime;
use function wp_register_script;
use function wp_register_script_module;
use function wp_register_style;
use function wp_set_script_module_translations;

/**
 * Registers the scripts and styles of the admin screens.
 *
 * The scripts are script modules that WordPress maps to versioned URLs, so browsers don't mix cached files of the
 * previous version with new ones after an update.
 * @package TheFrosty\SatisPress\Provider
 */
class AdminAssets extends AbstractHookProvider
{
    /**
     * Module with the API key manager.
     */
    final public const string ACCESS_MODULE = '@satispress/access';

    /**
     * Handle of the WordPress packages the API key manager uses.
     */
    final public const string ACCESS_PACKAGES = 'satispress-access-packages';

    /**
     * Handle of the admin stylesheet.
     */
    final public const string ADMIN_STYLE = 'satispress-admin';

    /**
     * Script modules: their files, and the modules that they import.
     */
    final public const array MODULES = [
        self::ACCESS_MODULE => [
            'assets/js/access.js',
            [
                '@satispress/components/access-table',
                '@satispress/components/api-key-form',
                '@satispress/components/new-api-key',
                '@satispress/data/access',
                '@satispress/utils',
            ],
        ],
        '@satispress/components/access-table' => [
            'assets/js/components/access-table.js',
            ['@satispress/utils'],
        ],
        '@satispress/components/api-key-form' => [
            'assets/js/components/api-key-form.js',
            ['@satispress/components/user-search', '@satispress/utils'],
        ],
        '@satispress/components/copy-field' => [
            'assets/js/components/copy-field.js',
            ['@satispress/utils'],
        ],
        '@satispress/components/new-api-key' => [
            'assets/js/components/new-api-key.js',
            ['@satispress/components/copy-field', '@satispress/utils'],
        ],
        '@satispress/components/package' => [
            'assets/js/components/package.js',
            ['@satispress/components/release', '@satispress/utils'],
        ],
        '@satispress/components/package-manager' => [
            'assets/js/components/package-manager.js',
            ['@satispress/data/packages', '@satispress/utils'],
        ],
        '@satispress/components/release' => [
            'assets/js/components/release.js',
            ['@satispress/components/copy-field', '@satispress/utils'],
        ],
        '@satispress/components/user-search' => [
            'assets/js/components/user-search.js',
            ['@satispress/utils'],
        ],
        '@satispress/data/access' => [
            'assets/js/data/access.js',
            ['@satispress/utils'],
        ],
        '@satispress/data/packages' => [
            'assets/js/data/packages.js',
            ['@satispress/utils'],
        ],
        '@satispress/htm' => [
            'assets/js/vendor/htm.module.js',
            [],
        ],
        self::REPOSITORY_MODULE => [
            'assets/js/repository.js',
            [
                '@satispress/components/package',
                '@satispress/components/package-manager',
                '@satispress/data/packages',
                '@satispress/utils',
            ],
        ],
        self::SETTINGS_MODULE => [
            'assets/js/settings.js',
            ['@satispress/utils'],
        ],
        '@satispress/utils' => [
            'assets/js/utils/index.js',
            ['@satispress/htm'],
        ],
    ];

    /**
     * Module with the package manager.
     */
    final public const string REPOSITORY_MODULE = '@satispress/repository';

    /**
     * Handle of the WordPress packages the package manager uses.
     */
    final public const string REPOSITORY_PACKAGES = 'satispress-repository-packages';

    /**
     * Module with the settings screen's tabs and copy buttons.
     */
    final public const string SETTINGS_MODULE = '@satispress/settings';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'registerAssets'], 1);
    }

    /**
     * Register the scripts and styles.
     */
    protected function registerAssets(): void
    {
        $this->registerModules();

        // Script modules can't depend on WordPress' packages, so these handles only load the packages.
        wp_register_script(self::ACCESS_PACKAGES, false, [
            'wp-a11y',
            'wp-api-fetch',
            'wp-components',
            'wp-compose',
            'wp-core-data',
            'wp-data',
            'wp-element',
            'wp-i18n',
        ], null, true);

        wp_register_script(self::REPOSITORY_PACKAGES, false, [
            'wp-a11y',
            'wp-api-fetch',
            'wp-components',
            'wp-compose',
            'wp-data',
            'wp-element',
            'wp-i18n',
        ], null, true);

        wp_register_style(
            self::ADMIN_STYLE,
            $this->getPlugin()->getUrl('assets/css/admin.css'),
            ['wp-components'],
            $this->getVersion('assets/css/admin.css')
        );
    }

    /**
     * Register the script modules and their translations.
     */
    private function registerModules(): void
    {
        foreach (self::MODULES as $id => [$file, $imports]) {
            wp_register_script_module(
                $id,
                $this->getPlugin()->getUrl($file),
                array_map(static fn(string $import): array => ['id' => $import], $imports),
                $this->getVersion($file)
            );

            wp_set_script_module_translations($id, 'satispress', $this->getPlugin()->getPath('languages'));
        }
    }

    /**
     * Get a file's version for its URL, which changes when the file does.
     * @param string $file File path, relative to the plugin's directory.
     * @return string
     */
    private function getVersion(string $file): string
    {
        return (string)filemtime($this->getPlugin()->getPath($file));
    }
}
