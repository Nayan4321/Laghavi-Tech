<?php
/**
 * Archive layout – List: image beside the title and excerpt, one article per row.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 * Print the cards inside an element with the data-lekhana-items attribute: "load more" appends
 * the cards of the next page to it.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

$lekhana_i = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
echo '<div class="lekhana-posts__items" data-lekhana-items>';
while ( $q->have_posts() ) {
	$q->the_post();
	echo Lekhana_Cards::card( get_post(), $design, $lekhana_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML is built from escaped parts.
}
echo '</div>';
