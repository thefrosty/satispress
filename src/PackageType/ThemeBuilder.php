<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Override;
use TheFrosty\SatisPress\Package;
use WP_Theme;
use function wp_get_theme;

/**
 * Builds a theme.
 * @package TheFrosty\SatisPress\PackageType
 */
final class ThemeBuilder extends PackageBuilder
{
    /**
     * Create the theme.
     * @return Theme
     */
    #[Override]
    public function build(): Theme
    {
        return new Theme(...$this->arguments, load_releases: $this->getReleaseLoader());
    }

    /**
     * Use the details of an installed theme.
     * @param string $slug Theme slug.
     * @param WP_Theme|null $theme Optional theme.
     * @return static
     */
    public function fromSource(string $slug, ?WP_Theme $theme = null): static
    {
        $theme ??= wp_get_theme($slug);

        return $this
            ->setAuthor((string)$theme->get('Author'))
            ->setAuthorUrl((string)$theme->get('AuthorURI'))
            ->setDescription((string)$theme->get('Description'))
            // Themes can be in directories other plugins register.
            ->setDirectory($theme->get_stylesheet_directory())
            ->setName((string)$theme->get('Name'))
            ->setHomepage((string)$theme->get('ThemeURI'))
            ->setInstalled(true)
            ->setInstalledVersion((string)$theme->get('Version'))
            ->setSlug($slug)
            ->setType(Package::TYPE_THEME)
            ->addInitialReleases();
    }
}
