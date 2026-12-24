<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function apply_filters;
use function array_merge;
use function insert_with_markers;
use const ABSPATH;

/**
 * Manages the `.htaccess` file that keeps Apache from serving the archives.
 * @package TheFrosty\SatisPress
 */
class Htaccess
{
    /**
     * Filters the rules. Receives the lines to write.
     */
    public const string FILTER_RULES = 'satispress_htaccess_rules';

    private const string FILE = '.htaccess';

    private const string MARKER = 'SatisPress';

    /**
     * Lines to write.
     * @var string[]
     */
    private array $rules = [];

    /**
     * Htaccess constructor.
     * @param string $path Absolute path of the directory, with a trailing slash.
     */
    public function __construct(private readonly string $path)
    {
    }

    /**
     * Add rules.
     * @param string[] $rules Lines to write.
     */
    public function addRules(array $rules): void
    {
        $this->rules = array_merge($this->rules, $rules);
    }

    /**
     * Get the absolute path of the file.
     * @return string
     */
    public function getFile(): string
    {
        return $this->path . self::FILE;
    }

    /**
     * Get the rules.
     * @return string[]
     */
    public function getRules(): array
    {
        return (array)apply_filters(self::FILTER_RULES, $this->rules);
    }

    /**
     * Write the rules, and keep the rest of the file.
     * @return bool Whether the file was written.
     */
    public function save(): bool
    {
        // WordPress only loads this in the admin, and SatisPress can upgrade itself on any request.
        require_once ABSPATH . 'wp-admin/includes/misc.php';

        return insert_with_markers($this->getFile(), self::MARKER, $this->getRules());
    }
}
