<?php
/**
 * Replaces the theme's comments.php (via the comments_template filter) with Lekhana's comment area.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

echo LKDP_Discussion::render_section( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the section templates.
