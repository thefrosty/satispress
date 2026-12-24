<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use function array_diff;
use function dirname;
use function file_get_contents;
use function preg_match;
use function preg_match_all;
use function preg_quote;
use function realpath;
use function str_replace;

/**
 * Guards against fatal errors while SatisPress upgrades itself.
 *
 * During an upgrade, WordPress replaces SatisPress' files while the request
 * is still running the previous version's code. src/functions.php was already
 * loaded from the old version, but classes that haven't been loaded yet are
 * autoloaded from the new files. A class that calls a function added to
 * src/functions.php after the previous release therefore fatals with "Call to
 * undefined function" (see the 3.0.0 → 4.0.0 upgrade). Put new helpers in a
 * class instead; functions.php can keep a wrapper for backward compatibility.
 */
class UpgradeSafetyTest extends TestCase
{
    /**
     * Functions src/functions.php defined in the oldest release SatisPress
     * supports upgrading from. Classes may call these.
     */
    const LEGACY_FUNCTIONS = [
        'autoloader_classmap',
        'display_missing_dependencies_notice',
        'generate_random_string',
        'get_authorization_header',
        'get_edited_user_id',
        'get_packages_permalink',
        'is_plugin_file',
        'plugin',
        'preload_rest_data',
    ];

    public function test_classes_only_call_legacy_global_functions(): void
    {
        $src = dirname(__DIR__, 3) . '/src';
        $functions = $this->get_defined_functions($src . '/functions.php');
        $newer = array_diff($functions, self::LEGACY_FUNCTIONS);

        $this->assertNotEmpty($functions, 'Expected to find functions in src/functions.php.');

        $violations = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src)) as $file) {
            if ($file->getExtension() !== 'php' || $file->getRealPath() === realpath($src . '/functions.php')) {
                continue;
            }

            foreach ($newer as $function) {
                if ($this->calls_function((string)file_get_contents($file->getPathname()), $function)) {
                    $violations[] = str_replace($src . '/', 'src/', $file->getPathname()) . " calls {$function}()";
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            'Classes must not call functions added to src/functions.php after the previous release; move the logic into a class.'
        );
    }

    protected function get_defined_functions(string $file): array
    {
        preg_match_all('/^function\s+(\w+)\s*\(/m', (string)file_get_contents($file), $matches);

        return $matches[1];
    }

    protected function calls_function(string $code, string $function): bool
    {
        $name = preg_quote($function, '/');

        // `use function TheFrosty\SatisPress\name;` or a call that isn't a method,
        // static method or function declaration.
        return (bool)preg_match('/use\s+function\s+TheFrosty\\\\SatisPress\\\\' . $name . '\s*;/', $code)
            || (bool)preg_match('/(?<![\w>:$\\\\])(?<!function\s)(?:\\\\?TheFrosty\\\\SatisPress\\\\)?' . $name . '\s*\(/', $code);
    }
}
