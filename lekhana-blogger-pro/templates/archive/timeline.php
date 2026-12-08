<?php
/**
 * Pro archive layout – Timeline: articles along a line by date, grouped by month.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i = LKBP_Layouts::start( $q, $args );
$lkbp_d = LKBP_Layouts::slot( $design, array( 'date' ), array( '_heading' => 'h3' ) );
$lkbp_m = '';
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-tl' );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '><ol class="lekhana-posts__items lkbp-tl__list" data-lekhana-items>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
while ( $q->have_posts() ) {
	$q->the_post();
	$lkbp_post  = get_post();
	$lkbp_mod   = 'modified' === $design['date_type'];
	$lkbp_month = $lkbp_mod ? get_the_modified_date( 'Y-m', $lkbp_post ) : get_the_date( 'Y-m', $lkbp_post );
	if ( $lkbp_month !== $lkbp_m ) {
		$lkbp_m = $lkbp_month;
		echo '<li class="lkbp-tl__month" data-month="' . esc_attr( $lkbp_month ) . '"><span>' . esc_html( $lkbp_mod ? get_the_modified_date( 'F Y', $lkbp_post ) : get_the_date( 'F Y', $lkbp_post ) ) . '</span></li>';
	}
	echo '<li class="lkbp-tl__item"><span class="lkbp-tl__dot" aria-hidden="true"></span><time class="lkbp-tl__date" datetime="' . esc_attr( $lkbp_mod ? get_the_modified_date( DATE_W3C, $lkbp_post ) : get_the_date( DATE_W3C, $lkbp_post ) ) . '"><span class="lkbp-tl__day">' . esc_html( $lkbp_mod ? get_the_modified_date( 'j', $lkbp_post ) : get_the_date( 'j', $lkbp_post ) ) . '</span><span class="lkbp-tl__mon">' . esc_html( $lkbp_mod ? get_the_modified_date( 'M', $lkbp_post ) : get_the_date( 'M', $lkbp_post ) ) . '</span></time>';
	echo Lekhana_Cards::card( $lkbp_post, $lkbp_d, $lkbp_i++ ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '</li>';
}
echo '</ol></div>';
