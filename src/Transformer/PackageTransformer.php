<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Transformer;

use TheFrosty\SatisPress\Package;

/**
 * Turns a package into another format.
 * @package TheFrosty\SatisPress\Transformer
 */
interface PackageTransformer
{
    /**
     * Transform a package.
     * @param Package $package Package.
     * @return Package
     */
    public function transform(Package $package): Package;
}
