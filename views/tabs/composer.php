<?php

declare(strict_types=1);

/**
 * The settings screen's Composer tab.
 * @package TheFrosty\SatisPress
 * @var string $packages_url URL of `packages.json`.
 * @var string $repository_url URL of the repository.
 */

$repositories = [
    'repositories' => [
        'satispress' => [
            'type' => 'composer',
            'url' => $repository_url,
        ],
    ],
];

?>
<p>
    <?php esc_html_e('Your SatisPress repository is available at:', 'satispress'); ?>
    <a href="<?php echo esc_url($packages_url); ?>" target="_blank">
        <?php echo esc_html($packages_url); ?>
        <span aria-hidden="true">↗</span>
        <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'satispress'); ?></span>
    </a>
</p>

<p>
    <label for="satispress-composer-command">
        <?php esc_html_e('Add it to a project with this command:', 'satispress'); ?>
    </label>
</p>

<div class="satispress-copy">
    <input
        type="text"
        id="satispress-composer-command"
        class="large-text code"
        value="<?php echo esc_attr("composer config repositories.satispress composer {$repository_url}"); ?>"
        readonly
    >
    <button
        type="button"
        class="button satispress-copy-button"
        data-copy="satispress-composer-command"
        aria-label="<?php esc_attr_e('Copy the command', 'satispress'); ?>"
        hidden
    >
        <?php esc_html_e('Copy', 'satispress'); ?>
    </button>
</div>

<p id="satispress-composer-json-label">
    <?php
    printf(
        /* translators: 1: <code>repositories</code>, 2: <code>composer.json</code> */
        esc_html__('Or add it to %1$s in your %2$s:', 'satispress'),
        '<code>repositories</code>',
        '<code>composer.json</code>'
    );
    ?>
</p>

<div class="satispress-copy">
    <pre
        id="satispress-composer-json"
        class="satispress-code"
        role="region"
        aria-labelledby="satispress-composer-json-label"
        tabindex="0"
    ><?php echo esc_html((string)wp_json_encode($repositories, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
    <button
        type="button"
        class="button satispress-copy-button"
        data-copy="satispress-composer-json"
        aria-label="<?php esc_attr_e('Copy the JSON', 'satispress'); ?>"
        hidden
    >
        <?php esc_html_e('Copy', 'satispress'); ?>
    </button>
</div>

<p>
    <a href="https://github.com/thefrosty/satispress/blob/develop/docs/composer.md">
        <?php esc_html_e('Read more about using SatisPress with Composer', 'satispress'); ?>
    </a>
</p>
