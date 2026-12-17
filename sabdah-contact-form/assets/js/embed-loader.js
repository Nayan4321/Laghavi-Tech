/**
 * Sabdah Contact Form: HTML embed loader.
 *
 * <div class="sabdah-embed" data-sabdah-form="3" data-sabdah-site="https://example.com/"></div>
 * <script src="https://example.com/wp-content/plugins/sabdah-contact-form/assets/js/embed-loader.js" async></script>
 *
 * Replaces each such div with an iframe of the form and keeps the iframe as tall as the form.
 * Options on the div: data-title="false", data-description="false", data-height="500" (first height).
 * Safe to include more than once. No dependencies.
 */
( function () {
	'use strict';
	if ( window.SabdahEmbedLoader ) {
		window.SabdahEmbedLoader.scan();
		return;
	}
	var frames = [];
	var script = document.currentScript && document.currentScript.src ? document.currentScript.src : '';

	function attr( el, name ) {
		var v = el.getAttribute( 'data-sabdah-' + name );
		return null === v ? el.getAttribute( 'data-' + name ) : v;
	}

	function isOff( v ) {
		return null !== v && /^(0|false|no|off)$/i.test( String( v ).trim() );
	}

	function build( el ) {
		var id = parseInt( el.getAttribute( 'data-sabdah-form' ), 10 );
		if ( ! id || id < 1 ) {
			return;
		}
		var site = el.getAttribute( 'data-sabdah-site' ) || '';
		var url;
		try {
			url = site ? new window.URL( site ) : new window.URL( '/', script || window.location.href );
		} catch ( e ) {
			return;
		}
		if ( ! /^https?:$/.test( url.protocol ) ) {
			return;
		}
		url.searchParams.set( 'sabdah_embed', String( id ) );
		if ( isOff( attr( el, 'title' ) ) ) {
			url.searchParams.set( 'title', '0' );
		}
		if ( isOff( attr( el, 'description' ) ) ) {
			url.searchParams.set( 'description', '0' );
		}
		if ( window.location.origin && 'null' !== window.location.origin ) {
			url.searchParams.set( 'sabdah_parent', window.location.origin );
		}
		var start = parseInt( attr( el, 'height' ), 10 ) || 320;
		var frame = document.createElement( 'iframe' );
		frame.src = url.href;
		frame.title = el.getAttribute( 'aria-label' ) || el.getAttribute( 'title' ) || 'Form';
		frame.setAttribute( 'allow', 'clipboard-write' );
		frame.style.cssText = 'display:block;width:100%;max-width:100%;min-width:0;border:0;margin:0;padding:0;background:transparent;overflow:hidden;height:' + start + 'px;';
		el.setAttribute( 'data-sabdah-ready', '1' );
		while ( el.firstChild ) {
			el.removeChild( el.firstChild );
		}
		el.appendChild( frame );
		frames.push( { frame: frame, origin: url.origin, id: id } );
	}

	function scan() {
		var list = document.querySelectorAll( '.sabdah-embed[data-sabdah-form]:not([data-sabdah-ready])' );
		for ( var i = 0; i < list.length; i++ ) {
			build( list[ i ] );
		}
	}

	window.addEventListener( 'message', function ( e ) {
		var d = e.data;
		if ( ! d || 'object' !== typeof d || 'string' !== typeof d.sabdah ) {
			return;
		}
		for ( var i = 0; i < frames.length; i++ ) {
			var f = frames[ i ];
			if ( e.source !== f.frame.contentWindow || e.origin !== f.origin || d.id !== f.id ) {
				continue;
			}
			if ( 'height' === d.sabdah && 'number' === typeof d.height && isFinite( d.height ) && d.height > 0 && d.height < 100000 ) {
				f.frame.style.height = Math.ceil( d.height ) + 'px';
			} else if ( 'redirect' === d.sabdah && 'string' === typeof d.url ) {
				var u;
				try {
					u = new window.URL( d.url );
				} catch ( err ) {
					return;
				}
				if ( /^https?:$/.test( u.protocol ) ) {
					window.location.href = u.href;
				}
			}
			return;
		}
	} );

	window.SabdahEmbedLoader = { scan: scan };
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', scan );
	} else {
		scan();
	}
}() );
