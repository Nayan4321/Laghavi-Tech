<?php
/**
 * Pro archive layout – Minimal: a quiet text list – date, title and a line of text.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * The featured image only shows (small, on the right) when the design's card elements include it.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i = MTBP_Layouts::start( $q, $args );
$mtbp_d = MTBP_Layouts::slot( $design, array( 'tags', 'share' ), array( '_heading' => 'h2', 'image_position' => in_array( 'image', (array) $design['elements'], true ) ? 'right' : 'none' ) );
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-min' );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '><div class="matam-posts__items mtbp-min__list" data-matam-items>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
while ( $q->have_posts() ) {
	$q->the_post();
	$mtbp_post = get_post();
	$mtbp_mod  = 'modified' === $design['date_type'];
	echo '<div class="mtbp-min__row"><time class="mtbp-min__date" datetime="' . esc_attr( $mtbp_mod ? get_the_modified_date( DATE_W3C, $mtbp_post ) : get_the_date( DATE_W3C, $mtbp_post ) ) . '">' . esc_html( $mtbp_mod ? get_the_modified_date( 'M j, Y', $mtbp_post ) : get_the_date( 'M j, Y', $mtbp_post ) ) . '</time>';
	echo Matam_Cards::card( $mtbp_post, $mtbp_d, $mtbp_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '</div>';
}
echo '</div></div>';
