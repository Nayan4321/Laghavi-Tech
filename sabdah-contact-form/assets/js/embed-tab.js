/**
 * Sabdah form settings > Embed: the "Show title", "Show description" and "Use AJAX"
 * options rebuild every code on the screen (same rules as Sabdah_Embed::snippets()).
 * Copy buttons are handled by admin.js.
 */
( function () {
	'use strict';
	var root = document.getElementById( 'sabdah-embedtab' );
	if ( ! root ) {
		return;
	}
	var id = parseInt( root.getAttribute( 'data-id' ), 10 ) || 0;
	var site = root.getAttribute( 'data-site' ) || '';
	var loader = root.getAttribute( 'data-loader' ) || '';
	var name = root.getAttribute( 'data-name' ) || '';
	var height = root.getAttribute( 'data-height' ) || '600';
	var defAjax = '1' === root.getAttribute( 'data-ajax' );
	var boxes = {
		title: document.getElementById( 'sabdah-embed-opt-title' ),
		desc: document.getElementById( 'sabdah-embed-opt-desc' ),
		ajax: document.getElementById( 'sabdah-embed-opt-ajax' )
	};

	function attr( v ) {
		return String( v ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /'/g, '&#039;' );
	}

	function link( title, desc ) {
		return site + ( site.indexOf( '?' ) === -1 ? '?' : '&' ) + 'sabdah_embed=' + id + ( title ? '' : '&title=0' ) + ( desc ? '' : '&description=0' );
	}

	function build() {
		var title = ! boxes.title || boxes.title.checked;
		var desc = ! boxes.desc || boxes.desc.checked;
		var ajax = boxes.ajax ? boxes.ajax.checked : defAjax;
		var sc = '[sabdah_form id="' + id + '"' + ( title ? '' : ' title="false"' ) + ( desc ? '' : ' description="false"' ) + ( ajax === defAjax ? '' : ' ajax="' + ( ajax ? 'true' : 'false' ) + '"' ) + ']';
		var args = [];
		if ( ! title ) {
			args.push( "'title' => false" );
		}
		if ( ! desc ) {
			args.push( "'description' => false" );
		}
		if ( ajax !== defAjax ) {
			args.push( "'ajax' => " + ( ajax ? 'true' : 'false' ) );
		}
		var url = link( title, desc );
		return {
			shortcode: sc,
			php: "<?php echo do_shortcode( '" + sc + "' ); ?>",
			tag: "<?php if ( function_exists( 'sabdah_form' ) ) { sabdah_form( " + id + ( args.length ? ', array( ' + args.join( ', ' ) + ' )' : '' ) + ' ); } ?>',
			html: '<div class="sabdah-embed" data-sabdah-form="' + id + '" data-sabdah-site="' + attr( site ) + '"' + ( title ? '' : ' data-title="false"' ) + ( desc ? '' : ' data-description="false"' ) + '></div>\n<script src="' + attr( loader ) + '" async></script>',
			iframe: '<iframe src="' + attr( url ) + '" title="' + attr( name ) + '" width="100%" height="' + height + '" style="border:0;width:100%;max-width:100%;" loading="lazy"></iframe>',
			link: url
		};
	}

	function update() {
		var code = build();
		root.querySelectorAll( '[data-sabdah-snippet]' ).forEach( function ( el ) {
			var key = el.getAttribute( 'data-sabdah-snippet' );
			if ( Object.prototype.hasOwnProperty.call( code, key ) ) {
				el.textContent = code[ key ];
			}
		} );
		var open = document.getElementById( 'sabdah-embed-open' );
		if ( open ) {
			open.href = code.link;
		}
	}

	Object.keys( boxes ).forEach( function ( k ) {
		if ( boxes[ k ] ) {
			boxes[ k ].addEventListener( 'change', update );
		}
	} );
	// Browsers may keep ticks after "back": rebuild from the boxes as they are.
	update();
}() );
