<?php

declare(strict_types=1);

/**
 * Settings screen: the Access tab.
 * @package TheFrosty\SatisPress
 */


?>
<p>
    <?php
    esc_html_e(
        'API keys give Composer access to your SatisPress repository. A key has the same access as the user it belongs to.',
        'satispress'
    );
    ?>
</p>

<p>
    <?php
    printf(
        /* translators: %s: <code>satispress</code> */
        esc_html__('Use the API key as the username, and %s as the password.', 'satispress'),
        '<code>satispress</code>'
    );
    ?>
</p>

<div id="satispress-api-key-manager"></div>

<p>
    <a href="https://github.com/thefrosty/satispress/blob/develop/docs/security.md">
        <?php esc_html_e('Read more about securing your SatisPress repository', 'satispress'); ?>
    </a>
</p>
