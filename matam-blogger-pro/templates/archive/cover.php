<?php
/**
 * Pro archive layout – Cover: image tiles with the title on the photo, the first one big.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i = MTBP_Layouts::start( $q, $args );
$mtbp_d = MTBP_Layouts::slot( $design, array( 'read_more', 'share', 'tags', 'custom_fields' ), array( 'image_position' => 'background', '_heading' => 'h3' ) );
if ( ! in_array( 'image', $mtbp_d['elements'], true ) ) {
	array_unshift( $mtbp_d['elements'], 'image' );
}
$mtbp_first = MTBP_Layouts::is_first( $q, $args ) && $q->post_count > 3;
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-cov mtbp-ov' . ( $mtbp_first ? ' is-first' : '' ) );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '><div class="matam-posts__items mtbp-cov__grid" data-matam-items>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $mtbp_first ) {
	echo MTBP_Layouts::cards( $q, array_merge( $mtbp_d, array( '_heading' => 'h2' ) ), $mtbp_i, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
}
echo MTBP_Layouts::cards( $q, array_merge( $mtbp_d, array( 'elements' => array_values( array_diff( $mtbp_d['elements'], array( 'excerpt' ) ) ) ) ), $mtbp_i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div></div>';
