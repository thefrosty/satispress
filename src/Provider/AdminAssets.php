<?php
/**
 * Assets provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function filemtime;
use function in_array;
use function str_replace;
use function wp_register_script;
use function wp_register_style;
use function wp_set_script_translations;

/**
 * Assets provider class.
 *
 * @since 0.3.0
 */
class AdminAssets extends AbstractHookProvider
{
    /**
     * Register hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'registerAssets'], 1);
        $this->addFilter('script_loader_tag', [$this, 'filterScriptType'], 10, 3);
    }

    /**
     * Register scripts and styles.
     *
     * @since 0.3.0
     */
    protected function registerAssets(): void
    {
        wp_register_script(
            'satispress-admin',
            $this->getPlugin()->getUrl('assets/js/admin.js'),
            ['jquery'],
            '20210215',
            true
        );

        wp_register_script(
            'satispress-access',
            $this->getPlugin()->getUrl('assets/js/access.js'),
            ['wp-components', 'wp-data', 'wp-data-controls', 'wp-element', 'wp-i18n'],
            filemtime($this->getPlugin()->getPath('assets/js/access.js')),
            true
        );

        wp_set_script_translations(
            'satispress-access',
            'satispress',
            $this->getPlugin()->getPath('languages')
        );

        wp_register_script(
            'satispress-repository',
            $this->getPlugin()->getUrl('assets/js/repository.js'),
            ['wp-components', 'wp-data', 'wp-data-controls', 'wp-element', 'wp-i18n'],
            filemtime($this->getPlugin()->getPath('assets/js/repository.js')),
            true
        );

        wp_set_script_translations(
            'satispress-repository',
            'satispress',
            $this->getPlugin()->getPath('languages')
        );

        wp_register_style(
            'satispress-admin',
            $this->getPlugin()->getUrl('assets/css/admin.css'),
            ['wp-components'],
            '20180816'
        );
    }

    /**
     * Filter script tag type attributes.
     *
     * @since 1.0.0
     *
     * @param string $tag Script tag HTML.
     * @param string $handle Script identifier.
     * @return string
     */
    protected function filterScriptType(string $tag, string $handle): string
    {
        $modules = [
            'satispress-access',
            'satispress-repository',
        ];

        if (in_array($handle, $modules, true)) {
            $tag = str_replace('<script', '<script type="module"', $tag);
        }

        return $tag;
    }
}
