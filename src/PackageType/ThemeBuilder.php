<?php
/**
 * Theme builder.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use WP_Theme;
use function get_theme_root;
use function wp_get_theme;

/**
 * Theme builder class.
 *
 * @since 0.3.0
 */
final class ThemeBuilder extends PackageBuilder
{
    /**
     * Create a theme from source.
     *
     * @since 0.3.0
     *
     * @param string $slug Theme slug.
     * @param WP_Theme $theme Optional. Theme instance.
     * @return ThemeBuilder
     */
    public function fromSource(string $slug, ?WP_Theme $theme = null): self
    {
        if ($theme === null) {
            $theme = wp_get_theme($slug);
        }

        return $this
            ->setAuthor($theme->get('Author'))
            ->setAuthorUrl($theme->get('AuthorURI'))
            ->setDescription($theme->get('Description'))
            ->setDirectory(get_theme_root() . '/' . $slug)
            ->setName($theme->get('Name'))
            ->setHomepage($theme->get('ThemeURI'))
            ->setInstalled(true)
            ->setInstalledVersion($theme->get('Version'))
            ->setSlug($slug)
            ->setType('theme')
            ->addInitialReleases();
    }
}
