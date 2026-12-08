<?php
/**
 * Pro archive layout – Compact: small thumbnails and titles in tidy columns.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i = MTBP_Layouts::start( $q, $args );
$mtbp_d = MTBP_Layouts::slot( $design, array( 'excerpt', 'read_more', 'tags', 'share', 'custom_fields', 'author' ), array( 'image_position' => in_array( 'image', (array) $design['elements'], true ) ? 'left' : 'none', '_heading' => 'h3' ) );
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-cmp' );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
echo '<div' . $mtbp_attr . '><div class="matam-posts__items mtbp-cmp__list" data-matam-items>' . MTBP_Layouts::cards( $q, $mtbp_d, $mtbp_i ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open(); card HTML.
