<?php
/**
 * Replaces the theme's comments.php (via the comments_template filter) with Matam's comment area.
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

echo MTDP_Discussion::render_section( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the section templates.
