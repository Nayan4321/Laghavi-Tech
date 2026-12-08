<?php
/**
 * Archive layout – Masonry: columns of cards that keep their own heights.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * Print the cards inside an element with the data-matam-items attribute: "load more" appends
 * the cards of the next page to it.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

// Masonry is about cards of different heights: the default wide shape becomes each image's own shape.
if ( '16/9' === $design['image_ratio'] && (bool) apply_filters( 'matam_masonry_natural_images', true, $design ) ) {
	$design['image_ratio'] = 'auto';
	if ( ! empty( $args['id'] ) ) {
		echo '<style>#' . esc_attr( $args['id'] ) . '{--matam-ratio:auto!important}</style>';
	}
}
$matam_i = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
echo '<div class="matam-posts__items" data-matam-items>';
while ( $q->have_posts() ) {
	$q->the_post();
	echo Matam_Cards::card( get_post(), $design, $matam_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML is built from escaped parts.
}
echo '</div>';
