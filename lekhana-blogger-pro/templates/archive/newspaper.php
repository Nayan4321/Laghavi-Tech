<?php
/**
 * Pro archive layout – Newspaper: dense columns with rules, headlines first – like a front page.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i     = LKBP_Layouts::start( $q, $args );
$lkbp_first = LKBP_Layouts::is_first( $q, $args ) && $q->post_count > 3;
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-news' . ( $lkbp_first ? ' is-first' : '' ) );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $lkbp_first ) {
	$lkbp_n      = $q->post_count;
	$lkbp_col    = min( 3, $lkbp_n - 1 );
	$lkbp_latest = $lkbp_n >= 9 ? 4 : 0;
	echo '<div class="lkbp-news__top' . ( $lkbp_latest ? ' has-latest' : '' ) . '">';
	echo '<div class="lkbp-news__lead">' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array( 'read_more', 'share' ), array( '_heading' => 'h2', 'excerpt_length' => max( 30, (int) $design['excerpt_length'] * 2 ), 'image_position' => 'top' ) ), $lkbp_i, 1 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '<div class="lkbp-news__col">' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array( 'image', 'read_more', 'tags', 'share', 'author' ), array( '_heading' => 'h3', 'image_position' => 'none' ) ), $lkbp_i, $lkbp_col ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	if ( $lkbp_latest ) {
		echo '<div class="lkbp-news__latest"><h2 class="lkbp-news__label">' . esc_html( apply_filters( 'lekhana_string', __( 'Latest', 'lekhana-blogger-pro' ), 'lkbp_latest' ) ) . '</h2>';
		echo LKBP_Layouts::cards( $q, array_merge( $design, array( 'elements' => array( 'number', 'title', 'meta' ), 'meta_items' => array( 'date' ), 'image_position' => 'none', '_heading' => 'h3' ) ), $lkbp_i, $lkbp_latest ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
		echo '</div>';
	}
	echo '</div>';
}
echo '<div class="lekhana-posts__items lkbp-news__grid" data-lekhana-items>' . LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array( 'read_more', 'share' ), array( '_heading' => 'h3' ) ), $lkbp_i ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div>';
