<?php

declare(strict_types=1);

/**
 * The settings screen.
 * @package TheFrosty\SatisPress
 * @var \TheFrosty\WpUtilities\Utils\View $this
 * @var string $packages_url URL of `packages.json`.
 * @var string $repository_url URL of the repository.
 * @var array<string, string> $tabs Names of the tabs, by ID.
 */

$active_tab = array_key_first($tabs);

?>
<div class="wrap satispress-screen">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <?php
    // WordPress only does this for the site's settings screens.
    if (is_network_admin()) {
        settings_errors();
    }
    ?>

    <nav class="nav-tab-wrapper satispress-tabs" aria-label="<?php esc_attr_e('SatisPress', 'satispress'); ?>">
        <?php
        foreach ($tabs as $id => $name) {
            printf(
                '<a href="#satispress-%1$s" class="nav-tab%2$s">%3$s</a>',
                esc_attr($id),
                $id === $active_tab ? ' nav-tab-active' : '',
                esc_html($name)
            );
        }
        ?>
    </nav>

    <?php foreach (array_keys($tabs) as $id) : ?>
        <div
            id="satispress-<?php echo esc_attr($id); ?>"
            class="satispress-tab-panel<?php echo $id === $active_tab ? ' is-active' : ''; ?>"
        >
            <?php
            $this->render("tabs/{$id}", ['packages_url' => $packages_url, 'repository_url' => $repository_url]);
            ?>
        </div>
    <?php endforeach; ?>
</div>
