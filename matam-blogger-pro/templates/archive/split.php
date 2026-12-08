<?php
/**
 * Pro archive layout – Split: a big image on one side and the text on the other, alternating.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i = MTBP_Layouts::start( $q, $args );
$mtbp_d = MTBP_Layouts::slot( $design, array(), array( 'image_position' => 'left', '_heading' => 'h2' ) );
if ( ! in_array( 'image', $mtbp_d['elements'], true ) ) {
	array_unshift( $mtbp_d['elements'], 'image' );
}
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-split' );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '><div class="matam-posts__items mtbp-split__list" data-matam-items>' . MTBP_Layouts::cards( $q, $mtbp_d, $mtbp_i ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open(); card HTML.
