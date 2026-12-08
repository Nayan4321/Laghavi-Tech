<?php
/**
 * Archive layout – List: image beside the title and excerpt, one article per row.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * Print the cards inside an element with the data-matam-items attribute: "load more" appends
 * the cards of the next page to it.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

$matam_i = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
echo '<div class="matam-posts__items" data-matam-items>';
while ( $q->have_posts() ) {
	$q->the_post();
	echo Matam_Cards::card( get_post(), $design, $matam_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML is built from escaped parts.
}
echo '</div>';
