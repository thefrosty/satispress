<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Transformer;

use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use function apply_filters;
use function preg_replace;
use function sprintf;
use function strtolower;

/**
 * Gives packages their Composer name and type.
 * @package TheFrosty\SatisPress\Transformer
 */
final readonly class ComposerPackageTransformer implements PackageTransformer
{
    /**
     * Vendor of the packages, unless the setting or filter changes it.
     */
    public const string DEFAULT_VENDOR = 'satispress';

    /**
     * Filters the vendor of the packages. Receives the vendor.
     */
    public const string FILTER_VENDOR = 'satispress_vendor';

    /**
     * Composer's package types, which decide where `composer/installers` puts a package.
     */
    public const array WORDPRESS_TYPES = [
        'dropin' => 'wordpress-dropin',
        'muplugin' => 'wordpress-muplugin',
        Package::TYPE_PLUGIN => 'wordpress-plugin',
        Package::TYPE_THEME => 'wordpress-theme',
    ];

    /**
     * ComposerPackageTransformer constructor.
     * @param PackageFactory $factory Package factory.
     */
    public function __construct(private PackageFactory $factory)
    {
    }

    #[Override]
    public function transform(Package $package): Package
    {
        $vendor = apply_filters(self::FILTER_VENDOR, self::DEFAULT_VENDOR);
        $name = preg_replace('/[^a-z0-9_\-.]+/', '', strtolower($package->getSlug()));

        return $this->factory
            ->create('composer')
            ->withPackage($package)
            ->setName(sprintf('%s/%s', $vendor, $name))
            ->setType(self::WORDPRESS_TYPES[$package->getType()] ?? $package->getType())
            ->build();
    }
}
