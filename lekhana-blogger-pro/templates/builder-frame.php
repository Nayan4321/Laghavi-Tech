<?php
/**
 * The editor's canvas: the real page of the site with an empty area the editor fills live.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

LKBP_Builder::page(
	static function () {
		$lkbp_id   = LKBP_Builder::frame_id();
		$lkbp_kind = LKBP_Builder::kind( $lkbp_id );
		printf(
			'<div class="lkbb-frame-root lkbb-frame-root--%1$s"><div id="lkbb-canvas" class="lkbb-canvas lkbb-canvas--%1$s" data-kind="%1$s" data-template="%2$d"><div class="lkbb-frame-loading">%3$s</div></div><style id="lkbb-live-css"></style><style id="lkbb-extra-css"></style></div>',
			esc_attr( $lkbp_kind ),
			(int) $lkbp_id,
			esc_html__( 'Loading the preview…', 'lekhana-blogger-pro' )
		);
	}
);
