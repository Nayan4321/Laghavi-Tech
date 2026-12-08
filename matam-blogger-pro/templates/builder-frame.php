<?php
/**
 * The editor's canvas: the real page of the site with an empty area the editor fills live.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

MTBP_Builder::page(
	static function () {
		$mtbp_id   = MTBP_Builder::frame_id();
		$mtbp_kind = MTBP_Builder::kind( $mtbp_id );
		printf(
			'<div class="mtbb-frame-root mtbb-frame-root--%1$s"><div id="mtbb-canvas" class="mtbb-canvas mtbb-canvas--%1$s" data-kind="%1$s" data-template="%2$d"><div class="mtbb-frame-loading">%3$s</div></div><style id="mtbb-live-css"></style><style id="mtbb-extra-css"></style></div>',
			esc_attr( $mtbp_kind ),
			(int) $mtbp_id,
			esc_html__( 'Loading the preview…', 'matam-blogger-pro' )
		);
	}
);
