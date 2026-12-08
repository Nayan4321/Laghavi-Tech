<?php
/**
 * Archive layout made with the layout builder. Included by Matam_Render::posts() with $q, $design and $args
 * (and $layout) in scope.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_layout = isset( $layout ) ? (string) $layout : '';
if ( ! MTBP_Builder::id_from_key( $mtbp_layout ) && isset( $args['layout'] ) ) {
	$mtbp_layout = (string) $args['layout'];
}
if ( ! MTBP_Builder::id_from_key( $mtbp_layout ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview key, checked by the free plugin.
	$mtbp_layout = isset( $_GET['matam_preview_layout'] ) ? sanitize_key( wp_unslash( $_GET['matam_preview_layout'] ) ) : Matam_Layouts::for_archive();
}
$mtbp_id = MTBP_Builder::id_from_key( $mtbp_layout );
if ( $mtbp_id ) {
	echo MTBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
		$mtbp_id,
		array(
			'query'  => isset( $q ) && $q instanceof WP_Query ? $q : null,
			'design' => isset( $design ) && is_array( $design ) ? $design : null,
		)
	);
}
