<?php

declare(strict_types=1);

/**
 * The settings field for the vendor.
 * @package TheFrosty\SatisPress
 * @var string $default Default vendor.
 * @var string $id ID.
 * @var string $name Name.
 * @var string $value Value.
 */

?>
<input
    type="text"
    id="<?php echo esc_attr($id); ?>"
    class="regular-text code"
    name="<?php echo esc_attr($name); ?>"
    value="<?php echo esc_attr($value); ?>"
    placeholder="<?php echo esc_attr($default); ?>"
    autocapitalize="off"
    autocomplete="off"
    spellcheck="false"
    aria-describedby="<?php echo esc_attr($id); ?>-description"
>
<p id="<?php echo esc_attr($id); ?>-description" class="description">
    <?php
    printf(
        /* translators: 1: default vendor, 2: example of a package name */
        esc_html__('The first part of the packages’ names, such as %2$s. The default is %1$s.', 'satispress'),
        '<code>' . esc_html($default) . '</code>',
        '<code>' . esc_html(($value ?: $default) . '/my-plugin') . '</code>'
    );
    ?>
</p>
