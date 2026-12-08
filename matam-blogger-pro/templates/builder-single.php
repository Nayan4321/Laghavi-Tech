<?php
/**
 * Article layout made with the layout builder. Included by Matam_Render::article() with $post and $design
 * (and $layout) in scope.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_post   = isset( $post ) ? get_post( $post ) : get_post();
$mtbp_layout = isset( $layout ) ? (string) $layout : '';
if ( ! MTBP_Builder::id_from_key( $mtbp_layout ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview key, checked by the free plugin.
	$mtbp_layout = isset( $_GET['matam_preview_layout'] ) ? sanitize_key( wp_unslash( $_GET['matam_preview_layout'] ) ) : Matam_Layouts::for_post( $mtbp_post );
}
$mtbp_id = MTBP_Builder::id_from_key( $mtbp_layout );
if ( $mtbp_id && $mtbp_post ) {
	echo MTBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
		$mtbp_id,
		array(
			'post'   => $mtbp_post,
			'design' => isset( $design ) && is_array( $design ) ? $design : null,
		)
	);
}
