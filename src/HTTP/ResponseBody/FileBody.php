<?php
/**
 * File body handler.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

use TheFrosty\SatisPress\Exception\InvalidFileName;
use function apache_setenv;
use function fclose;
use function feof;
use function flush;
use function fopen;
use function fread;
use function function_exists;
use function ini_get;
use function ini_set;
use function ob_end_clean;
use function ob_get_level;
use function session_write_close;
use function set_time_limit;
use function str_contains;
use function validate_file;
use const MB_IN_BYTES;

/**
 * File body handler class.
 *
 * @since 0.3.0
 */
class FileBody implements ResponseBody
{
    /**
     * Absolute path to the file to stream.
     *
     * @var string
     */
    protected string $filename;

    /**
     * Create a file response body.
     *
     * @since 0.3.0
     *
     * @param string $filename Absolute path to the file to stream.
     * @throws InvalidFileName If the file name fails validation.
     */
    public function __construct(string $filename)
    {
        $result = validate_file($filename);
        if ($result !== 0) {
            throw InvalidFileName::withValidationCode($filename, $result);
        }

        $this->filename = $filename;
    }

    /**
     * Stream the file.
     *
     * @since 0.3.0
     */
    public function emit(): void
    {
        $this->configure_environment();
        $this->clean_buffers();
        $this->readfile_chunked($this->filename);
    }

    /**
     * Configure the environment before sending a file.
     *
     * @since 0.3.0
     */
    protected function configure_environment(): void
    {
        session_write_close();

        if ($this->function_exists('apache_setenv')) {
            apache_setenv('no-gzip', '1');
        }

        if ($this->function_exists('ini_set')) {
            ini_set('zlib.output_compression', 'Off');
        }

        if ($this->function_exists('set_time_limit')) {
            set_time_limit(0);
        }
    }

    /**
     * Clean output buffers.
     *
     * @since 0.3.0
     */
    protected function clean_buffers(): void
    {
        $levels = ob_get_level();
        for ($i = 0; $i < $levels; $i++) {
            ob_end_clean();
        }
    }

    /**
     * Output a file.
     *
     * Reads file in chunks so big downloads are possible without changing `php.ini`.
     *
     * @link https://github.com/bcit-ci/CodeIgniter/wiki/Download-helper-for-large-files
     *
     * @since 0.3.0
     *
     * @param string $filename Absolute path to a file.
     */
    protected function readfile_chunked(string $filename): void
    {
        $handle = fopen($filename, 'rb');
        if ($handle === false) {
            return;
        }

        while (!feof($handle)) {
            $buffer = fread($handle, MB_IN_BYTES);
            echo $buffer;
            flush();
        }

        fclose($handle);
    }

    /**
     * Whether a function exists and is enabled.
     *
     * @since 0.3.0
     *
     * @param string $name Function name.
     * @return bool
     */
    protected function function_exists(string $name): bool
    {
        return function_exists($name) && !str_contains(ini_get('disable_functions'), $name);
    }
}
