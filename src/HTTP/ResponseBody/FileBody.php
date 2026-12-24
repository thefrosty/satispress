<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

use Override;
use TheFrosty\SatisPress\Exception\InvalidFileName;
use function apache_setenv;
use function function_exists;
use function ini_set;
use function ob_end_clean;
use function ob_get_level;
use function readfile;
use function session_write_close;
use function set_time_limit;
use function validate_file;

/**
 * The contents of a file.
 * @package TheFrosty\SatisPress\HTTP\ResponseBody
 */
final readonly class FileBody implements ResponseBody
{
    /**
     * FileBody constructor.
     * @param string $filename Absolute path.
     * @throws InvalidFileName If the path isn't safe.
     */
    public function __construct(private string $filename)
    {
        $result = validate_file($filename);

        if ($result !== 0) {
            throw InvalidFileName::withValidationCode($filename, $result);
        }
    }

    #[Override]
    public function emit(): void
    {
        $this->prepareDownload();

        // Without output buffers, PHP reads and sends the file in small parts.
        readfile($this->filename);
    }

    /**
     * Turn off what would change, buffer or stop a large download.
     *
     * Hosts can disable any of these functions, and PHP reports those as not existing.
     */
    private function prepareDownload(): void
    {
        session_write_close();

        if (function_exists('apache_setenv')) {
            apache_setenv('no-gzip', '1');
        }

        if (function_exists('ini_set')) {
            ini_set('zlib.output_compression', 'Off');
        }

        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        for ($level = ob_get_level(); $level > 0; $level--) {
            ob_end_clean();
        }
    }
}
