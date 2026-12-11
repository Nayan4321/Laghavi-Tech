/* Laghavi Addons Pro – Custom CSS: live preview of element CSS in the Elementor editor. */
( function () {
	'use strict';
	function clean( css ) {
		return String( css || '' )
			.replace( /<\s*\/?\s*(style|script)\b[^>]*>?/gi, '' )
			.replace( /<\/style|<script|<!--|-->/gi, '' );
	}
	function add() {
		if ( ! window.elementor || ! window.elementor.hooks ) {
			return;
		}
		window.elementor.hooks.addFilter( 'editor/style/styleText', function ( css, view ) {
			if ( ! view || ! view.model || ! view.model.get ) {
				return css;
			}
			var settings = view.model.get( 'settings' );
			var own = settings && settings.get ? settings.get( 'lgaep_custom_css' ) : '';
			if ( ! own ) {
				return css;
			}
			var sel = '.elementor-element.elementor-element-' + view.model.get( 'id' );
			own = clean( own ).replace( /\{\{WRAPPER\}\}/g, sel ).replace( /(^|[^\w-])selector(?![\w-])/g, '$1' + sel );
			return css + own;
		} );
	}
	if ( window.elementor && window.elementor.hooks ) {
		add();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor:init', add );
	}
} )();
