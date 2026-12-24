<?php

/**
 * Checks where SatisPress gets its updates.
 *
 * Usage: wp eval-file tests/ci/check-updates.php <composer|zip>
 *   - composer: only from Composer, so WordPress doesn't update it.
 *   - zip: from the satispress.zip file of GitHub's latest release.
 */

use TheFrosty\SatisPress\Provider\UpdateChecker;

const BASENAME = 'satispress/satispress.php';

$is_composer_install = ($args[0] ?? '') === 'composer';

/**
 * Stop if something isn't right.
 */
$check = static function (bool $is_right, string $message): void {
    $is_right ? WP_CLI::log("OK: {$message}") : WP_CLI::error("Failed: {$message}");
};

$checkers = [];

foreach ($GLOBALS['wp_filter']['site_transient_update_plugins']->callbacks ?? [] as $callbacks) {
    foreach ($callbacks as $callback) {
        $checker = is_array($callback['function']) ? $callback['function'][0] : null;

        if (is_object($checker) && ($checker->pluginFile ?? null) === BASENAME) {
            $checkers[] = $checker;
        }
    }
}

$check(
    ($checkers !== []) !== $is_composer_install,
    $is_composer_install ? 'It does not check GitHub for updates.' : 'It checks GitHub for updates.'
);

if (!$is_composer_install) {
    $check($checkers[0]->metadataUrl === UpdateChecker::REPOSITORY_URL, 'It uses the right repository.');
}

$auto_update = apply_filters('auto_update_plugin', true, (object)['plugin' => BASENAME]);
$check($auto_update !== $is_composer_install, 'WordPress updates it automatically only if it is not a Composer install.');

require_once ABSPATH . 'wp-admin/includes/plugin.php';
$check(
    get_plugins()[BASENAME]['UpdateURI'] === 'https://github.com/thefrosty/satispress',
    'WordPress.org cannot offer an update for a plugin with the same slug.'
);
