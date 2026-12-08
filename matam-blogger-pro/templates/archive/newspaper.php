<?php
/**
 * Pro archive layout – Newspaper: dense columns with rules, headlines first – like a front page.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i     = MTBP_Layouts::start( $q, $args );
$mtbp_first = MTBP_Layouts::is_first( $q, $args ) && $q->post_count > 3;
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-news' . ( $mtbp_first ? ' is-first' : '' ) );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open().
if ( $mtbp_first ) {
	$mtbp_n      = $q->post_count;
	$mtbp_col    = min( 3, $mtbp_n - 1 );
	$mtbp_latest = $mtbp_n >= 9 ? 4 : 0;
	echo '<div class="mtbp-news__top' . ( $mtbp_latest ? ' has-latest' : '' ) . '">';
	echo '<div class="mtbp-news__lead">' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array( 'read_more', 'share' ), array( '_heading' => 'h2', 'excerpt_length' => max( 30, (int) $design['excerpt_length'] * 2 ), 'image_position' => 'top' ) ), $mtbp_i, 1 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	echo '<div class="mtbp-news__col">' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array( 'image', 'read_more', 'tags', 'share', 'author' ), array( '_heading' => 'h3', 'image_position' => 'none' ) ), $mtbp_i, $mtbp_col ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
	if ( $mtbp_latest ) {
		echo '<div class="mtbp-news__latest"><h2 class="mtbp-news__label">' . esc_html( apply_filters( 'matam_string', __( 'Latest', 'matam-blogger-pro' ), 'mtbp_latest' ) ) . '</h2>';
		echo MTBP_Layouts::cards( $q, array_merge( $design, array( 'elements' => array( 'number', 'title', 'meta' ), 'meta_items' => array( 'date' ), 'image_position' => 'none', '_heading' => 'h3' ) ), $mtbp_i, $mtbp_latest ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
		echo '</div>';
	}
	echo '</div>';
}
echo '<div class="matam-posts__items mtbp-news__grid" data-matam-items>' . MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array( 'read_more', 'share' ), array( '_heading' => 'h3' ) ), $mtbp_i ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML.
echo '</div>';
