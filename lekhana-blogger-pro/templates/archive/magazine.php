<?php
/**
 * Pro archive layout – Magazine: a big lead story with top stories beside it, then a grid.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * Later pages ("load more", page 2…) are a plain grid; their cards are appended to [data-lekhana-items].
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i     = LKBP_Layouts::start( $q, $args );
$lkbp_first = LKBP_Layouts::is_first( $q, $args ) && $q->post_count > 2;
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-mag' . ( $lkbp_first ? ' is-first' : '' ) );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $lkbp_first ) {
	$lkbp_side = min( 3, $q->post_count - 1 );
	echo '<div class="lkbp-mag__top">';
	echo '<div class="lkbp-mag__lead">' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array(), array( '_heading' => 'h2' ) ), $lkbp_i, 1 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '<div class="lkbp-mag__side">' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array( 'excerpt', 'read_more', 'tags', 'share', 'custom_fields', 'author' ), array( 'image_position' => 'left', '_heading' => 'h3' ) ), $lkbp_i, $lkbp_side ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '</div>';
	if ( $q->current_post + 1 < $q->post_count ) {
		echo '<h2 class="lkbp-sec"><span>' . esc_html( apply_filters( 'lekhana_string', __( 'More stories', 'lekhana-blogger-pro' ), 'lkbp_more_stories' ) ) . '</span></h2>';
	}
}
echo '<div class="lekhana-posts__items lkbp-mag__grid" data-lekhana-items>' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array(), array( '_heading' => 'h3' ) ), $lkbp_i ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div>';
