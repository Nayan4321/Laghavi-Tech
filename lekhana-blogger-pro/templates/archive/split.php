<?php
/**
 * Pro archive layout – Split: a big image on one side and the text on the other, alternating.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i = LKBP_Layouts::start( $q, $args );
$lkbp_d = LKBP_Layouts::slot( $design, array(), array( 'image_position' => 'left', '_heading' => 'h2' ) );
if ( ! in_array( 'image', $lkbp_d['elements'], true ) ) {
	array_unshift( $lkbp_d['elements'], 'image' );
}
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-split' );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '><div class="lekhana-posts__items lkbp-split__list" data-lekhana-items>' . LKBP_Layouts::cards( $q, $lkbp_d, $lkbp_i ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open(); card HTML.
