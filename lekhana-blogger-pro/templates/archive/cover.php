<?php
/**
 * Pro archive layout – Cover: image tiles with the title on the photo, the first one big.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i = LKBP_Layouts::start( $q, $args );
$lkbp_d = LKBP_Layouts::slot( $design, array( 'read_more', 'share', 'tags', 'custom_fields' ), array( 'image_position' => 'background', '_heading' => 'h3' ) );
if ( ! in_array( 'image', $lkbp_d['elements'], true ) ) {
	array_unshift( $lkbp_d['elements'], 'image' );
}
$lkbp_first = LKBP_Layouts::is_first( $q, $args ) && $q->post_count > 3;
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-cov lkbp-ov' . ( $lkbp_first ? ' is-first' : '' ) );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '><div class="lekhana-posts__items lkbp-cov__grid" data-lekhana-items>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $lkbp_first ) {
	echo LKBP_Layouts::cards( $q, array_merge( $lkbp_d, array( '_heading' => 'h2' ) ), $lkbp_i, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
}
echo LKBP_Layouts::cards( $q, array_merge( $lkbp_d, array( 'elements' => array_values( array_diff( $lkbp_d['elements'], array( 'excerpt' ) ) ) ) ), $lkbp_i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div></div>';
