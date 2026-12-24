<?php
/**
 * Views: Access tab content.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.8.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function esc_html__;
use function esc_html_e;
use function printf;

?>
<p>
    <?php esc_html_e('API keys are used to access your SatisPress repository and download packages. Your personal API keys appear below or you can create keys for other users by editing their accounts.', 'satispress'); ?>
</p>

<p>
    <?php
    /* translators: %s: <code>satispress</code> */
    printf(esc_html__('The password for all API keys is %s.', 'satispress'), '<code>satispress</code>');
    ?>
</p>

<div id="satispress-api-key-manager"></div>

<p>
    <a href="https://github.com/thefrosty/satispress/blob/develop/docs/security.md" target="_blank" rel="noopener noreferrer"><em><?php esc_html_e('Read more about securing your SatisPress repository.', 'satispress'); ?></em></a>
</p>
