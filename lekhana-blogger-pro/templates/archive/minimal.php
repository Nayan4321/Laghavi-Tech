<?php
/**
 * Pro archive layout – Minimal: a quiet text list – date, title and a line of text.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * The featured image only shows (small, on the right) when the design's card elements include it.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i = LKBP_Layouts::start( $q, $args );
$lkbp_d = LKBP_Layouts::slot( $design, array( 'tags', 'share' ), array( '_heading' => 'h2', 'image_position' => in_array( 'image', (array) $design['elements'], true ) ? 'right' : 'none' ) );
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-min' );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '><div class="lekhana-posts__items lkbp-min__list" data-lekhana-items>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
while ( $q->have_posts() ) {
	$q->the_post();
	$lkbp_post = get_post();
	$lkbp_mod  = 'modified' === $design['date_type'];
	echo '<div class="lkbp-min__row"><time class="lkbp-min__date" datetime="' . esc_attr( $lkbp_mod ? get_the_modified_date( DATE_W3C, $lkbp_post ) : get_the_date( DATE_W3C, $lkbp_post ) ) . '">' . esc_html( $lkbp_mod ? get_the_modified_date( 'M j, Y', $lkbp_post ) : get_the_date( 'M j, Y', $lkbp_post ) ) . '</time>';
	echo Lekhana_Cards::card( $lkbp_post, $lkbp_d, $lkbp_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '</div>';
}
echo '</div></div>';
