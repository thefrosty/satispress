<?php

declare(strict_types=1);

/**
 * The settings screen's Settings tab.
 * @package TheFrosty\SatisPress
 */

use TheFrosty\SatisPress\Screen\Settings;

?>
<form action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
    <?php settings_fields(Settings::PAGE); ?>
    <?php // Come back to this tab. This replaces the field that settings_fields() added. ?>
    <input
        type="hidden"
        name="_wp_http_referer"
        value="<?php echo esc_attr(menu_page_url(Settings::PAGE, false) . '#satispress-settings'); ?>"
    >
    <?php
    do_settings_sections(Settings::PAGE);
    submit_button();
    ?>
</form>
