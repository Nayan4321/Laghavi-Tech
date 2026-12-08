<?php
/**
 * Article layout made with the layout builder. Included by Lekhana_Render::article() with $post and $design
 * (and $layout) in scope.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_post   = isset( $post ) ? get_post( $post ) : get_post();
$lkbp_layout = isset( $layout ) ? (string) $layout : '';
if ( ! LKBP_Builder::id_from_key( $lkbp_layout ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview key, checked by the free plugin.
	$lkbp_layout = isset( $_GET['lekhana_preview_layout'] ) ? sanitize_key( wp_unslash( $_GET['lekhana_preview_layout'] ) ) : Lekhana_Layouts::for_post( $lkbp_post );
}
$lkbp_id = LKBP_Builder::id_from_key( $lkbp_layout );
if ( $lkbp_id && $lkbp_post ) {
	echo LKBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
		$lkbp_id,
		array(
			'post'   => $lkbp_post,
			'design' => isset( $design ) && is_array( $design ) ? $design : null,
		)
	);
}
