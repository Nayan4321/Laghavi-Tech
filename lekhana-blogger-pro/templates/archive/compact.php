<?php
/**
 * Pro archive layout – Compact: small thumbnails and titles in tidy columns.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i = LKBP_Layouts::start( $q, $args );
$lkbp_d = LKBP_Layouts::slot( $design, array( 'excerpt', 'read_more', 'tags', 'share', 'custom_fields', 'author' ), array( 'image_position' => in_array( 'image', (array) $design['elements'], true ) ? 'left' : 'none', '_heading' => 'h3' ) );
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-cmp' );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $lkbp_attr . '><div class="lekhana-posts__items lkbp-cmp__list" data-lekhana-items>' . LKBP_Layouts::cards( $q, $lkbp_d, $lkbp_i ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open(); card HTML.
