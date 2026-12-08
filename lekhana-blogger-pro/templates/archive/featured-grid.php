<?php
/**
 * Pro archive layout – Featured + grid: the newest article large with its title on the image, then a grid.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i     = LKBP_Layouts::start( $q, $args );
$lkbp_first = LKBP_Layouts::is_first( $q, $args ) && $q->post_count > 1;
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-fg' . ( $lkbp_first ? ' is-first' : '' ) );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $lkbp_first ) {
	$lkbp_hero = LKBP_Layouts::slot( $design, array( 'read_more', 'share', 'tags', 'custom_fields' ), array( 'image_position' => 'background', '_heading' => 'h2' ) );
	if ( ! in_array( 'image', $lkbp_hero['elements'], true ) ) {
		array_unshift( $lkbp_hero['elements'], 'image' );
	}
	echo '<div class="lkbp-fg__hero lkbp-ov">' . LKBP_Layouts::cards( $q, $lkbp_hero, $lkbp_i, 1 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
}
echo '<div class="lekhana-posts__items lkbp-fg__grid" data-lekhana-items>' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array(), array( '_heading' => 'h3' ) ), $lkbp_i ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div>';
