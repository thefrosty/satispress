<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Release;

use PclZip;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\Exception\FileDownloadFailed;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\InvalidPackageArtifact;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\Validator\ZipValidator;
use TheFrosty\Tests\SatisPress\TestCase;
use WP_Error;
use function add_filter;
use function array_column;
use function array_filter;
use function array_map;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function sort;
use function wp_delete_file;
use const SATISPRESS_TESTS_DIR;

/**
 * Tests creating archives from installed packages and downloads.
 * @package TheFrosty\Tests\SatisPress\Release
 */
class ArchiverTest extends TestCase
{
    private const string URL = 'https://example.org/basic-2.0.zip?license=secret';

    private const string VALID_ZIP = SATISPRESS_TESTS_DIR
        . '/fixtures/wp-content/uploads/satispress/packages/validate/valid-zip.zip';

    private string $plugins;

    /**
     * Archives to delete after the test.
     * @var string[]
     */
    private array $archives = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->plugins = $this->createDirectory();
        mkdir($this->plugins . '/basic/tests', recursive: true);
        mkdir($this->plugins . '/basic/.git');

        foreach (['basic/basic.php', 'basic/tests/test.php', 'basic/.git/config', 'basic/notes.txt', 'single.php'] as $file) {
            file_put_contents("{$this->plugins}/{$file}", $file);
        }
    }

    public function tearDown(): void
    {
        array_map(wp_delete_file(...), $this->archives);
        parent::tearDown();
    }

    public function testArchivesAnInstalledPlugin(): void
    {
        $this->assertSame(
            ['basic/basic.php', 'basic/notes.txt', 'basic/tests/test.php'],
            $this->archive($this->getPlugin())
        );
    }

    public function testDistignoreReplacesTheDefaultExcludes(): void
    {
        file_put_contents(
            $this->plugins . '/basic/.distignore',
            "# Development files\r\n/tests/\r\n\r\n.git\r\n.distignore\r\n"
        );

        $this->assertSame(['basic/basic.php', 'basic/notes.txt'], $this->archive($this->getPlugin()));
    }

    public function testExcludesCanBeFiltered(): void
    {
        add_filter(
            Archiver::FILTER_EXCLUDES,
            static fn(array $excludes, Release $release): array => [...$excludes, 'notes.txt', $release->getVersion()],
            10,
            2
        );

        $this->assertSame(['basic/basic.php', 'basic/tests/test.php'], $this->archive($this->getPlugin()));
    }

    public function testSingleFilePluginOnlyHasItsFile(): void
    {
        $plugin = $this->getPlugin('single.php', 'single', $this->plugins . '/');

        $this->assertSame(['single.php'], $this->archive($plugin));
    }

    public function testArchivingTwiceUsesDifferentFiles(): void
    {
        $archiver = new Archiver(new NullLogger());
        $this->archives[] = $archiver->archiveFromSource($this->getPlugin(), '1.0');
        $this->archives[] = $archiver->archiveFromSource($this->getPlugin(), '1.0');

        $this->assertNotSame($this->archives[0], $this->archives[1]);
    }

    public function testPackageHasToBeInstalled(): void
    {
        $this->expectException(PackageNotInstalled::class);
        new Archiver(new NullLogger())->archiveFromSource(new Plugin('basic/basic.php', slug: 'basic'), '1.0');
    }

    public function testDownloadsARelease(): void
    {
        $this->mockDownload((string)file_get_contents(self::VALID_ZIP));

        $filename = $this->download();

        $this->assertFileEquals(self::VALID_ZIP, $filename);
    }

    public function testDownloadUrlCanBeFiltered(): void
    {
        $this->mockDownload((string)file_get_contents(self::VALID_ZIP), 'https://cdn.example.org/basic.zip');
        add_filter(Archiver::FILTER_DOWNLOAD_URL, static fn(): string => 'https://cdn.example.org/basic.zip');

        $this->assertFileExists($this->download());
    }

    public function testRejectedDownloadIsDeleted(): void
    {
        $filename = null;
        $this->mockDownload('<html>License expired</html>', filename: $filename);

        try {
            $this->download();
            $this->fail('Expected the archive to be rejected.');
        } catch (InvalidPackageArtifact) {
            $this->assertNotNull($filename);
            $this->assertFileDoesNotExist($filename);
        }
    }

    public function testFailedDownloadThrowsException(): void
    {
        add_filter('pre_http_request', static fn(): WP_Error => new WP_Error('http_request_failed', 'Timeout'));

        $this->expectException(FileDownloadFailed::class);
        $this->download();
    }

    public function testCopiesAFile(): void
    {
        $filename = new Archiver(new NullLogger())
            ->registerValidators([new ZipValidator()])
            ->archiveFromFile(new Release($this->getPlugin(), '2.0'), self::VALID_ZIP);
        $this->archives[] = $filename;

        $this->assertNotSame(self::VALID_ZIP, $filename);
        $this->assertFileEquals(self::VALID_ZIP, $filename);
    }

    public function testRejectsAFileThatIsNotAnArchive(): void
    {
        $source = $this->plugins . '/single.php';

        try {
            new Archiver(new NullLogger())
                ->registerValidators([new ZipValidator()])
                ->archiveFromFile(new Release($this->getPlugin(), '2.0'), $source);
            $this->fail('Expected the file to be rejected.');
        } catch (InvalidPackageArtifact) {
            $this->assertFileExists($source);
        }
    }

    public function testMissingFileThrowsException(): void
    {
        $this->expectException(FileNotFound::class);
        new Archiver(new NullLogger())
            ->archiveFromFile(new Release($this->getPlugin(), '2.0'), $this->plugins . '/missing.zip');
    }

    private function getPlugin(
        string $basename = 'basic/basic.php',
        string $slug = 'basic',
        ?string $directory = null
    ): Plugin {
        return new Plugin(
            $basename,
            name: 'Basic',
            slug: $slug,
            type: Package::TYPE_PLUGIN,
            directory: $directory ?? $this->plugins . '/basic/',
            is_installed: true,
            installed_version: '1.0',
            load_releases: static fn(): array => ['1.0' => '']
        );
    }

    /**
     * Archive an installed plugin.
     * @param Plugin $plugin Plugin.
     * @return string[] Sorted names of the files in the archive.
     */
    private function archive(Plugin $plugin): array
    {
        $filename = new Archiver(new NullLogger())->archiveFromSource($plugin, '1.0');
        $this->archives[] = $filename;

        $files = array_filter(new PclZip($filename)->listContent(), static fn(array $file): bool => !$file['folder']);
        $names = array_column($files, 'filename');
        sort($names);

        return $names;
    }

    private function download(): string
    {
        $filename = new Archiver(new NullLogger())
            ->registerValidators([new ZipValidator()])
            ->archiveFromUrl(new Release($this->getPlugin(), '2.0', self::URL));
        $this->archives[] = $filename;

        return $filename;
    }

    private function mockDownload(string $contents, string $expected_url = self::URL, ?string &$filename = null): void
    {
        add_filter(
            'pre_http_request',
            function (mixed $response, array $args, string $url) use ($contents, $expected_url, &$filename): array {
                $this->assertSame($expected_url, $url);
                $filename = $args['filename'];
                file_put_contents($filename, $contents);

                return ['headers' => [], 'body' => '', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
            },
            10,
            3
        );
    }
}
