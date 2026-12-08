<?php
/**
 * Pro archive layout – Featured + grid: the newest article large with its title on the image, then a grid.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i     = MTBP_Layouts::start( $q, $args );
$mtbp_first = MTBP_Layouts::is_first( $q, $args ) && $q->post_count > 1;
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-fg' . ( $mtbp_first ? ' is-first' : '' ) );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $mtbp_first ) {
	$mtbp_hero = MTBP_Layouts::slot( $design, array( 'read_more', 'share', 'tags', 'custom_fields' ), array( 'image_position' => 'background', '_heading' => 'h2' ) );
	if ( ! in_array( 'image', $mtbp_hero['elements'], true ) ) {
		array_unshift( $mtbp_hero['elements'], 'image' );
	}
	echo '<div class="mtbp-fg__hero mtbp-ov">' . MTBP_Layouts::cards( $q, $mtbp_hero, $mtbp_i, 1 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
}
echo '<div class="matam-posts__items mtbp-fg__grid" data-matam-items>' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array(), array( '_heading' => 'h3' ) ), $mtbp_i ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div>';
