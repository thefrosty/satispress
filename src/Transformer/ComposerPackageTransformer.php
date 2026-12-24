<?php
/**
 * Composer package transformer.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Transformer;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use function apply_filters;
use function preg_replace;
use function strtolower;

/**
 * Composer package transformer class.
 *
 * @since 0.3.0
 */
class ComposerPackageTransformer implements PackageTransformer
{
    /**
     * Composer package type map.
     */
    final public const array WORDPRESS_TYPES = [
        'dropin' => 'wordpress-dropin',
        'muplugin' => 'wordpress-muplugin',
        'plugin' => 'wordpress-plugin',
        'theme' => 'wordpress-theme',
    ];

    /**
     * Package factory.
     *
     * @var PackageFactory
     */
    protected PackageFactory $factory;

    /**
     * Create a Composer package transformer.
     *
     * @since 0.3.0
     *
     * @param PackageFactory $factory Package factory.
     */
    public function __construct(PackageFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Transform a package into a Composer package.
     *
     * @since 0.3.0
     *
     * @param Package $package Package.
     * @return Package
     */
    public function transform(Package $package): Package
    {
        $builder = $this->factory->create('composer')->with_package($package);

        $vendor = apply_filters('satispress_vendor', 'satispress');
        $name = $this->normalize_package_name($package->get_slug());
        $builder->set_name($vendor . '/' . $name);

        if (isset(self::WORDPRESS_TYPES[ $package->get_type() ])) {
            $builder->set_type(self::WORDPRESS_TYPES[ $package->get_type() ]);
        }

        return $builder->build();
    }

    /**
     * Normalize a package name for packages.json.
     *
     * @since 0.4.0
     *
     * @link https://github.com/composer/composer/blob/79af9d45afb6bcaac8b73ae6a8ae24414ddf8b4b/src/Composer/Package/Loader/ValidatingArrayLoader.php#L339-L369
     *
     * @param string $name Package name.
     * @return string
     */
    protected function normalize_package_name($name): string
    {
        $name = strtolower($name);
        return preg_replace('/[^a-z0-9_\-\.]+/i', '', $name);
    }
}
