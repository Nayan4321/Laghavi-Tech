<?php
/**
 * Pro archive layout – Timeline: articles along a line by date, grouped by month.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i = MTBP_Layouts::start( $q, $args );
$mtbp_d = MTBP_Layouts::slot( $design, array( 'date' ), array( '_heading' => 'h3' ) );
$mtbp_m = '';
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-tl' );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '><ol class="matam-posts__items mtbp-tl__list" data-matam-items>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
while ( $q->have_posts() ) {
	$q->the_post();
	$mtbp_post  = get_post();
	$mtbp_mod   = 'modified' === $design['date_type'];
	$mtbp_month = $mtbp_mod ? get_the_modified_date( 'Y-m', $mtbp_post ) : get_the_date( 'Y-m', $mtbp_post );
	if ( $mtbp_month !== $mtbp_m ) {
		$mtbp_m = $mtbp_month;
		echo '<li class="mtbp-tl__month" data-month="' . esc_attr( $mtbp_month ) . '"><span>' . esc_html( $mtbp_mod ? get_the_modified_date( 'F Y', $mtbp_post ) : get_the_date( 'F Y', $mtbp_post ) ) . '</span></li>';
	}
	echo '<li class="mtbp-tl__item"><span class="mtbp-tl__dot" aria-hidden="true"></span><time class="mtbp-tl__date" datetime="' . esc_attr( $mtbp_mod ? get_the_modified_date( DATE_W3C, $mtbp_post ) : get_the_date( DATE_W3C, $mtbp_post ) ) . '"><span class="mtbp-tl__day">' . esc_html( $mtbp_mod ? get_the_modified_date( 'j', $mtbp_post ) : get_the_date( 'j', $mtbp_post ) ) . '</span><span class="mtbp-tl__mon">' . esc_html( $mtbp_mod ? get_the_modified_date( 'M', $mtbp_post ) : get_the_date( 'M', $mtbp_post ) ) . '</span></time>';
	echo Matam_Cards::card( $mtbp_post, $mtbp_d, $mtbp_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '</li>';
}
echo '</ol></div>';
