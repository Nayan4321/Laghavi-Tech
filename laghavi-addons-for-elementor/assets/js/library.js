/* Laghavi Addons – template library in the Elementor editor. */
( function ( $ ) {
	'use strict';
	var L = window.LGAE_LIBRARY;
	if ( ! L || ! window.elementor ) {
		return;
	}
	var t = L.i18n;
	var ICON = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6 3h3.2v14.6H18V21H6z"/><circle fill="currentColor" cx="17.5" cy="6.5" r="2.6"/></svg>';

	// 1. Add our button to Elementor's "add section" area (next to + and the folder).
	var $tpl = $( '#tmpl-elementor-add-section' );
	if ( $tpl.length && -1 === $tpl.text().indexOf( 'lgae-library-open' ) ) {
		$tpl.text(
			$tpl.text().replace(
				'<div class="elementor-add-section-drag-title',
				'<button type="button" class="elementor-add-section-area-button lgae-library-open" data-tooltip="' + esc( t.button ) + '" aria-label="' + esc( t.button ) + '">' + ICON + '</button><div class="elementor-add-section-drag-title'
			)
		);
	}

	var state = { at: undefined, $inline: null, cat: '', q: '', opener: null };
	var $lib;

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	// 2. The library window (built once, in the editor window).
	function build() {
		var cats = '<button type="button" class="lgae-lib__cat is-active" data-cat="">' + esc( t.all ) + '</button>';
		L.categories.forEach( function ( c ) {
			cats += '<button type="button" class="lgae-lib__cat" data-cat="' + esc( c ) + '">' + esc( c ) + '</button>';
		} );
		var cards = '';
		L.templates.forEach( function ( x ) {
			cards += '<div class="lgae-lib__card" data-slug="' + esc( x.slug ) + '" data-cat="' + esc( x.category ) + '" data-name="' + esc( ( x.title + ' ' + x.category + ' ' + x.slug.replace( /-/g, ' ' ) ).toLowerCase() ) + '">' +
				'<button type="button" class="lgae-lib__thumb" data-act="preview" aria-label="' + esc( t.preview + ': ' + x.title ) + '">' +
				( x.thumb ? '<img src="' + esc( x.thumb ) + '" alt="" loading="lazy">' : '<span>' + esc( x.title ) + '</span>' ) +
				( x.pro ? '<em class="lgae-lib__pro">' + esc( t.pro ) + '</em>' : '' ) +
				'</button>' +
				'<div class="lgae-lib__meta"><strong>' + esc( x.title ) + '</strong><span>' + esc( x.category ) + '</span></div>' +
				'<button type="button" class="lgae-lib__insert" data-act="insert">' + esc( t.insert ) + '</button>' +
				'</div>';
		} );
		$lib = $(
			'<div class="lgae-lib" role="dialog" aria-modal="true" aria-labelledby="lgae-lib-title" hidden>' +
				'<div class="lgae-lib__box">' +
					'<header class="lgae-lib__head">' +
						'<span class="lgae-lib__logo">' + ICON + '</span>' +
						'<h2 id="lgae-lib-title">' + esc( t.title ) + ' <small>' + L.templates.length + ' ' + esc( t.count ) + '</small></h2>' +
						'<input type="search" class="lgae-lib__search" placeholder="' + esc( t.search ) + '" aria-label="' + esc( t.search ) + '">' +
						'<button type="button" class="lgae-lib__close" aria-label="' + esc( t.close ) + '">&times;</button>' +
					'</header>' +
					'<div class="lgae-lib__body">' +
						'<nav class="lgae-lib__cats">' + cats + '</nav>' +
						'<div class="lgae-lib__grid">' + cards + '</div>' +
						'<p class="lgae-lib__none" hidden>' + esc( t.none ) + '</p>' +
					'</div>' +
					'<div class="lgae-lib__preview" hidden>' +
						'<div class="lgae-lib__pbar"><button type="button" class="lgae-lib__back">&larr; ' + esc( t.back ) + '</button><strong class="lgae-lib__ptitle"></strong><button type="button" class="lgae-lib__insert lgae-lib__pinsert">' + esc( t.insert ) + '</button></div>' +
						'<div class="lgae-lib__pimg"></div>' +
					'</div>' +
					'<div class="lgae-lib__busy" hidden><span></span>' + esc( t.loading ) + '</div>' +
				'</div>' +
			'</div>'
		).appendTo( document.body );

		$lib.on( 'click', '.lgae-lib__close', close );
		$lib.on( 'click', function ( e ) {
			if ( e.target === $lib[ 0 ] ) {
				close();
			}
		} );
		// Short sections are shown whole instead of cropped at the sides.
		$lib.find( '.lgae-lib__thumb img' ).on( 'load', function () {
			if ( this.naturalWidth && this.naturalHeight / this.naturalWidth < 0.625 ) {
				this.classList.add( 'is-short' );
			}
		} ).each( function () {
			if ( this.complete ) {
				$( this ).trigger( 'load' );
			}
		} );
		$lib.on( 'click', '.lgae-lib__cat', function () {
			state.cat = $( this ).data( 'cat' ) || '';
			$lib.find( '.lgae-lib__cat' ).removeClass( 'is-active' );
			$( this ).addClass( 'is-active' );
			filter();
		} );
		$lib.on( 'input', '.lgae-lib__search', function () {
			state.q = this.value.trim().toLowerCase();
			if ( state.q && state.cat ) {
				// A search looks through every category.
				state.cat = '';
				$lib.find( '.lgae-lib__cat' ).removeClass( 'is-active' ).filter( '[data-cat=""]' ).addClass( 'is-active' );
			}
			filter();
		} );
		$lib.on( 'click', '[data-act="preview"]', function () {
			preview( $( this ).closest( '.lgae-lib__card' ).data( 'slug' ) );
		} );
		$lib.on( 'click', '[data-act="insert"]', function () {
			insert( $( this ).closest( '.lgae-lib__card' ).data( 'slug' ) );
		} );
		$lib.on( 'click', '.lgae-lib__back', function () {
			$lib.find( '.lgae-lib__preview' ).prop( 'hidden', true );
			$lib.find( '.lgae-lib__body' ).prop( 'hidden', false );
		} );
		$lib.on( 'click', '.lgae-lib__pinsert', function () {
			insert( $( this ).data( 'slug' ) );
		} );
		$lib.on( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.stopPropagation();
				close();
			} else if ( 'Tab' === e.key ) {
				var f = $lib.find( 'button:visible, input:visible' ).filter( function () {
					return ! $( this ).closest( '[hidden]' ).length;
				} );
				if ( ! f.length ) {
					return;
				}
				var first = f[ 0 ], last = f[ f.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			}
		} );
	}

	function filter() {
		var shown = 0;
		$lib.find( '.lgae-lib__card' ).each( function () {
			var $c = $( this );
			var ok = ( ! state.cat || $c.data( 'cat' ) === state.cat ) && ( ! state.q || -1 !== String( $c.data( 'name' ) ).indexOf( state.q ) );
			$c.prop( 'hidden', ! ok );
			shown += ok ? 1 : 0;
		} );
		$lib.find( '.lgae-lib__none' ).prop( 'hidden', shown > 0 );
	}

	function find( slug ) {
		return L.templates.filter( function ( x ) {
			return x.slug === slug;
		} )[ 0 ];
	}

	function preview( slug ) {
		var x = find( slug );
		if ( ! x ) {
			return;
		}
		$lib.find( '.lgae-lib__ptitle' ).text( x.title );
		$lib.find( '.lgae-lib__pinsert' ).data( 'slug', slug );
		$lib.find( '.lgae-lib__pimg' ).html( x.thumb ? '<img src="' + esc( x.thumb ) + '" alt="">' : '' );
		$lib.find( '.lgae-lib__body' ).prop( 'hidden', true );
		$lib.find( '.lgae-lib__preview' ).prop( 'hidden', false ).scrollTop( 0 );
		$lib.find( '.lgae-lib__back' ).trigger( 'focus' );
	}

	function open( at, $inline, opener ) {
		if ( ! $lib ) {
			build();
		}
		state.at = at;
		state.$inline = $inline;
		state.opener = opener || null;
		$lib.find( '.lgae-lib__preview' ).prop( 'hidden', true );
		$lib.find( '.lgae-lib__body' ).prop( 'hidden', false );
		$lib.prop( 'hidden', false );
		document.body.classList.add( 'lgae-lib-open' );
		$lib.find( '.lgae-lib__search' ).trigger( 'focus' );
	}

	function close() {
		if ( ! $lib ) {
			return;
		}
		$lib.prop( 'hidden', true );
		$lib.find( '.lgae-lib__busy' ).prop( 'hidden', true );
		document.body.classList.remove( 'lgae-lib-open' );
		if ( state.opener && state.opener.isConnected ) {
			state.opener.focus();
		}
	}

	// Elementor cannot insert containers while its Container feature is off (sites first set up before Elementor 3.16).
	function featuresReady() {
		if ( ! L.missing || ! L.missing.length ) {
			return true;
		}
		if ( ! L.canEnable ) {
			window.alert( t.featAsk );
			return false;
		}
		if ( window.confirm( t.features ) ) {
			$.post( L.ajax, { action: 'lgae_library_features', nonce: L.nonce } )
				.done( function ( r ) {
					if ( r && r.success ) {
						window.location.reload();
					} else {
						window.alert( ( r && r.data && r.data.message ) || t.error );
					}
				} )
				.fail( function () {
					window.alert( t.error );
				} );
		}
		return false;
	}

	// Elementor rejects a whole template if one widget is unknown on this site (for example the Cart Icon
	// without WooCommerce, or a Laghavi widget that is turned off). Leave such widgets out.
	function dropUnknown( elements, skipped ) {
		var known = ( window.elementor && elementor.widgetsCache ) || null;
		if ( ! known ) {
			return elements;
		}
		return elements.filter( function ( el ) {
			if ( 'widget' === el.elType && ! known[ el.widgetType ] ) {
				skipped[ el.widgetType ] = true;
				return false;
			}
			if ( el.elements && el.elements.length ) {
				el.elements = dropUnknown( el.elements, skipped );
			}
			return true;
		} );
	}

	function notice( message ) {
		try {
			elementor.notifications.showToast( { message: message } );
		} catch ( e ) {
			window.alert( message );
		}
	}

	function insert( slug ) {
		if ( ! featuresReady() ) {
			return;
		}
		var $busy = $lib.find( '.lgae-lib__busy' ).prop( 'hidden', false );
		$.post( L.ajax, { action: 'lgae_library_template', nonce: L.nonce, template: slug } )
			.done( function ( r ) {
				if ( ! r || ! r.success || ! r.data || ! r.data.content ) {
					window.alert( ( r && r.data && r.data.message ) || t.error );
					$busy.prop( 'hidden', true );
					return;
				}
				var skipped = {};
				r.data.content = dropUnknown( r.data.content, skipped );
				skipped = Object.keys( skipped );
				var options = { withPageSettings: false };
				if ( 'number' === typeof state.at ) {
					options.at = state.at;
				}
				$e.run( 'document/elements/import', {
					model: new Backbone.Model( { title: r.data.title } ),
					data: { content: r.data.content },
					options: options,
				} );
				if ( state.$inline && state.$inline.length ) {
					state.$inline.find( '.elementor-add-section-close' ).trigger( 'click' );
				}
				state.opener = null;
				close();
				if ( skipped.length ) {
					notice( t.skipped + ' ' + skipped.map( function ( w ) {
						var c = elementor.widgetsCache && elementor.widgetsCache[ w ];
						return ( c && c.title ) || w.replace( /^lgae-/, '' ).replace( /-/g, ' ' );
					} ).join( ', ' ) );
				}
			} )
			.fail( function () {
				window.alert( t.error );
				$busy.prop( 'hidden', true );
			} );
	}

	// 3. Clicks on our button inside the page preview. "at" = where the new section goes.
	function bindPreview() {
		var body = elementor.$previewContents && elementor.$previewContents[ 0 ] && elementor.$previewContents[ 0 ].body;
		if ( ! body ) {
			return;
		}
		$( body ).off( 'click.lgaeLib' ).on( 'click.lgaeLib', '.lgae-library-open', function ( e ) {
			e.preventDefault();
			var $add = $( this ).closest( '.elementor-add-section' );
			var at;
			var $inline = null;
			if ( $add.hasClass( 'elementor-add-section-inline' ) ) {
				$inline = $add;
				var $next = $add.nextAll( '.elementor-element' ).first();
				if ( $next.length ) {
					at = $add.parent().children( '.elementor-element' ).index( $next );
				}
			}
			open( at, $inline, this );
		} );
	}
	elementor.on( 'preview:loaded', bindPreview );
	bindPreview();
} )( jQuery );
