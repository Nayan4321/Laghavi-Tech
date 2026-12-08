<?php
/**
 * Pro archive layout – Magazine: a big lead story with top stories beside it, then a grid.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * Later pages ("load more", page 2…) are a plain grid; their cards are appended to [data-matam-items].
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i     = MTBP_Layouts::start( $q, $args );
$mtbp_first = MTBP_Layouts::is_first( $q, $args ) && $q->post_count > 2;
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-mag' . ( $mtbp_first ? ' is-first' : '' ) );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $mtbp_first ) {
	$mtbp_side = min( 3, $q->post_count - 1 );
	echo '<div class="mtbp-mag__top">';
	echo '<div class="mtbp-mag__lead">' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array(), array( '_heading' => 'h2' ) ), $mtbp_i, 1 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '<div class="mtbp-mag__side">' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array( 'excerpt', 'read_more', 'tags', 'share', 'custom_fields', 'author' ), array( 'image_position' => 'left', '_heading' => 'h3' ) ), $mtbp_i, $mtbp_side ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '</div>';
	if ( $q->current_post + 1 < $q->post_count ) {
		echo '<h2 class="mtbp-sec"><span>' . esc_html( apply_filters( 'matam_string', __( 'More stories', 'matam-blogger-pro' ), 'mtbp_more_stories' ) ) . '</span></h2>';
	}
}
echo '<div class="matam-posts__items mtbp-mag__grid" data-matam-items>' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array(), array( '_heading' => 'h3' ) ), $mtbp_i ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div>';
