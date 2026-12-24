<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\Validator;

use TheFrosty\SatisPress\Exception\InvalidPackageArtifact;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\Validator\HiddenDirectoryValidator;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use const SATISPRESS_TESTS_DIR;

class HiddenDirectoryValidatorTest extends TestCase
{
    protected string $directory;

    protected Release $release;

    protected HiddenDirectoryValidator $validator;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = SATISPRESS_TESTS_DIR . '/Fixture/wp-content/uploads/satispress/packages/validate';

        $this->release = $this->getMockBuilder(Release::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->validator = new HiddenDirectoryValidator();
    }

    public function test_artifact_is_valid_zip(): void
    {
        $filename = $this->directory . '/valid-zip.zip';
        $result = $this->validator->validate($filename, $this->release);
        $this->assertTrue($result);
    }

    public function test_validator_throws_exception_for_invalid_artifact(): void
    {
        $this->expectException(InvalidPackageArtifact::class);
        $filename = $this->directory . '/invalid-osx-zip.zip';
        $this->validator->validate($filename, $this->release);
    }

    public function test_validator_throws_exception_for_unreadable_artifact(): void
    {
        $this->expectException(InvalidPackageArtifact::class);
        $filename = $this->directory . '/invalid-zip.zip';
        $this->validator->validate($filename, $this->release);
    }
}
