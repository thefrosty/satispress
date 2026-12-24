<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Transformer;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Transformer\ComposerPackageTransformer;
use TheFrosty\Tests\SatisPress\Unit\TestCase;

class ComposerPackageTransformerTest extends TestCase
{
    protected Package $package;

    protected ComposerPackageTransformer $transformer;

    public function setUp(): void
    {
        parent::setUp();

        $manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();

        $factory = new PackageFactory($manager);

        $this->package = $factory->create('plugin')
            ->setSlug('AcmeCode')
            ->build();

        $this->transformer = new ComposerPackageTransformer($factory);
    }

    public function testPackageNameIsLowercased(): void
    {
        $package = $this->transformer->transform($this->package);
        $this->assertSame('satispress/acmecode', $package->getName());
    }
}
