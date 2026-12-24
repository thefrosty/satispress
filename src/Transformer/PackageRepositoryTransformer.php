<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Transformer;

use TheFrosty\SatisPress\Repository\PackageRepository;

/**
 * Turns a repository into another format.
 * @package TheFrosty\SatisPress\Transformer
 */
interface PackageRepositoryTransformer
{
    /**
     * Transform a repository.
     * @param PackageRepository $repository Repository.
     * @return array
     */
    public function transform(PackageRepository $repository): array;
}
