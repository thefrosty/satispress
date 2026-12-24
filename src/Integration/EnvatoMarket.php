<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Integration;

use TheFrosty\SatisPress\Archiver;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function array_find;
use function envato_market;
use function is_string;
use function parse_str;
use function str_contains;
use function wp_parse_url;
use const PHP_URL_QUERY;

/**
 * Gets download URLs from the Envato Market plugin.
 *
 * Update transients only have a placeholder for them. Envato Market swaps it for a URL from Envato's API right before
 * WordPress downloads an update.
 * @package TheFrosty\SatisPress\Integration
 * @link https://github.com/envato/wp-envato-market
 */
class EnvatoMarket extends AbstractHookProvider
{
    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter(Archiver::FILTER_DOWNLOAD_URL, [$this, 'filterDownloadUrl']);
    }

    /**
     * Replace Envato Market's placeholder with a download URL.
     * @param mixed $download_url Download URL.
     * @return mixed Empty if Envato has no download, because the item is gone for example.
     */
    protected function filterDownloadUrl(mixed $download_url): mixed
    {
        if (
            !is_string($download_url) ||
            !str_contains($download_url, 'envato-market') ||
            !str_contains($download_url, 'deferred_download')
        ) {
            return $download_url;
        }

        parse_str((string)wp_parse_url($download_url, PHP_URL_QUERY), $parameters);
        $item_id = $parameters['item_id'] ?? '';

        if (!is_string($item_id) || $item_id === '') {
            return '';
        }

        return envato_market()->api()->download($item_id, $this->getBearerArguments($item_id)) ?: '';
    }

    /**
     * Get the request arguments for an item that has its own token.
     * @param string $item_id Item ID.
     * @return array
     */
    private function getBearerArguments(string $item_id): array
    {
        $item = array_find(
            (array)envato_market()->get_option('items', []),
            static fn(array $item): bool => (string)($item['id'] ?? '') === $item_id
        );

        return empty($item['token']) ? [] : ['headers' => ['Authorization' => "Bearer {$item['token']}"]];
    }
}
