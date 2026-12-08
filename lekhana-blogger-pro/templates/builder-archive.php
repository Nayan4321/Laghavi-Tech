<?php
/**
 * Archive layout made with the layout builder. Included by Lekhana_Render::posts() with $q, $design and $args
 * (and $layout) in scope.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_layout = isset( $layout ) ? (string) $layout : '';
if ( ! LKBP_Builder::id_from_key( $lkbp_layout ) && isset( $args['layout'] ) ) {
	$lkbp_layout = (string) $args['layout'];
}
if ( ! LKBP_Builder::id_from_key( $lkbp_layout ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview key, checked by the free plugin.
	$lkbp_layout = isset( $_GET['lekhana_preview_layout'] ) ? sanitize_key( wp_unslash( $_GET['lekhana_preview_layout'] ) ) : Lekhana_Layouts::for_archive();
}
$lkbp_id = LKBP_Builder::id_from_key( $lkbp_layout );
if ( $lkbp_id ) {
	echo LKBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
		$lkbp_id,
		array(
			'query'  => isset( $q ) && $q instanceof WP_Query ? $q : null,
			'design' => isset( $design ) && is_array( $design ) ? $design : null,
		)
	);
}
