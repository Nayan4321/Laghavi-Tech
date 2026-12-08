/* Lekhana Blogger Pro – saved designs on the Layouts screen: save the current controls as a named
 * design, load one back into the controls, update, delete, and tie a design to a layout. */
( function () {
	'use strict';
	var m = window.lekhana || {};
	var D = window.lkbpDesigns || {};
	var t = D.i18n || {};

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function collect( form ) {
		var design = {};
		new FormData( form ).forEach( function ( value, name ) {
			var mm = /^design\[([a-z0-9_]+)\](\[\])?$/.exec( name );
			if ( ! mm ) {
				return;
			}
			if ( mm[ 2 ] ) {
				design[ mm[ 1 ] ] = design[ mm[ 1 ] ] || [];
				if ( '' !== value ) {
					design[ mm[ 1 ] ].push( value );
				}
			} else {
				design[ mm[ 1 ] ] = value;
			}
		} );
		return design;
	}

	// Put a design's values into the form fields, then let the preview update.
	function apply( form, design ) {
		Object.keys( design ).forEach( function ( key ) {
			var val = design[ key ];
			if ( Array.isArray( val ) ) {
				var ul = form.querySelector( '.lekhana-lay__list[data-key="' + key + '"]' );
				if ( ul ) {
					var lis = Array.prototype.slice.call( ul.children );
					lis.forEach( function ( li ) {
						var cb = li.querySelector( 'input[type=checkbox]' );
						if ( cb ) {
							cb.checked = val.indexOf( cb.value ) > -1;
						}
					} );
					// Checked items first, in the design's order.
					val.slice().reverse().forEach( function ( v ) {
						var li = lis.filter( function ( x ) {
							var cb = x.querySelector( 'input[type=checkbox]' );
							return cb && cb.value === v;
						} )[ 0 ];
						if ( li ) {
							ul.insertBefore( li, ul.firstChild );
						}
					} );
					return;
				}
				var boxes = form.querySelectorAll( 'input[type=text][name="design[' + key + '][]"]' );
				Array.prototype.forEach.call( boxes, function ( b, i ) {
					b.value = val[ i ] || '';
				} );
				return;
			}
			var fields = form.querySelectorAll( '[name="design[' + key + ']"]' );
			Array.prototype.forEach.call( fields, function ( f ) {
				if ( 'hidden' === f.type ) {
					return;
				}
				if ( 'checkbox' === f.type ) {
					f.checked = !! val && '0' !== val && 'false' !== val;
				} else {
					f.value = val === true ? '1' : val === false ? '0' : String( val );
					var pair = f.id && form.querySelector( '[data-for="' + f.id + '"]' );
					if ( pair && ( 'color' !== pair.type || /^#[0-9a-f]{6}$/i.test( f.value ) ) ) {
						pair.value = f.value;
					}
				}
			} );
		} );
		form.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	function init() {
		var box = document.querySelector( '.lkbp-designs' );
		var form = document.getElementById( 'lekhana-lay-form' );
		if ( ! box || ! form || ! m.api ) {
			return;
		}
		var scope = box.getAttribute( 'data-scope' ) || 'archive';
		var list = box.querySelector( '[data-lkbp-designs]' );
		var nameIn = box.querySelector( '#lkbp-design-name' );
		var state = { designs: [], map: {} };
		var layouts = ( D.layouts || {} )[ scope ] || [];

		function usedFor( id ) {
			var map = state.map[ scope ] || {};
			return Object.keys( map ).filter( function ( l ) {
				return map[ l ] === id;
			} );
		}

		function render() {
			var mine = state.designs.filter( function ( d ) {
				return d.scope === scope;
			} );
			if ( ! mine.length ) {
				list.innerHTML = '<li class="lekhana-help">' + esc( t.none ) + '</li>';
				return;
			}
			list.innerHTML = mine.map( function ( d ) {
				var used = usedFor( d.id );
				var opts = '<option value="">' + esc( t.noLayout ) + '</option>' + layouts.map( function ( l ) {
					return '<option value="' + esc( l[ 0 ] ) + '"' + ( used.indexOf( l[ 0 ] ) > -1 ? ' selected' : '' ) + '>' + esc( l[ 1 ] ) + '</option>';
				} ).join( '' );
				return '<li class="lkbp-designs__item" data-id="' + esc( d.id ) + '">' +
					'<strong class="lkbp-designs__name">' + esc( d.name ) + '</strong>' +
					'<span class="lkbp-designs__acts">' +
					'<button type="button" class="button button-small" data-act="load">' + esc( t.load ) + '</button> ' +
					'<button type="button" class="button button-small" data-act="update">' + esc( t.update ) + '</button> ' +
					'<button type="button" class="button-link button-link-delete" data-act="delete">' + esc( t.delete ) + '</button>' +
					'</span>' +
					'<label class="lkbp-designs__map"><span>' + esc( t.useFor ) + '</span> <select data-act="map">' + opts + '</select></label>' +
					'</li>';
			} ).join( '' );
		}

		function take( res ) {
			state.designs = res.designs || [];
			state.map = res.map && ! Array.isArray( res.map ) ? res.map : {};
			render();
			return res;
		}

		function fail( err ) {
			m.toast( err && err.message ? err.message : 'Error', true );
		}

		m.api( D.rest + 'designs' ).then( take ).catch( fail );

		box.querySelector( '[data-lkbp-design-save]' ).addEventListener( 'click', function () {
			var name = nameIn.value.trim();
			if ( ! name ) {
				nameIn.focus();
				m.toast( t.name, true );
				return;
			}
			m.api( D.rest + 'designs', { name: name, scope: scope, design: collect( form ) } )
				.then( take )
				.then( function () {
					nameIn.value = '';
					m.toast( t.saved );
				} )
				.catch( fail );
		} );
		nameIn.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				box.querySelector( '[data-lkbp-design-save]' ).click();
			}
		} );

		list.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button[data-act]' );
			if ( ! b ) {
				return;
			}
			var id = b.closest( '[data-id]' ).getAttribute( 'data-id' );
			var d = state.designs.filter( function ( x ) {
				return x.id === id;
			} )[ 0 ];
			if ( ! d ) {
				return;
			}
			var act = b.getAttribute( 'data-act' );
			if ( 'load' === act ) {
				apply( form, d.design );
				m.toast( t.loaded );
			} else if ( 'update' === act ) {
				m.api( D.rest + 'designs', { id: id, name: d.name, scope: scope, design: collect( form ) } ).then( take ).then( function () {
					m.toast( t.saved );
				} ).catch( fail );
			} else if ( 'delete' === act ) {
				if ( window.confirm( t.confirm ) ) {
					m.api( D.rest + 'designs/' + encodeURIComponent( id ), {}, 'DELETE' ).then( take ).then( function () {
						m.toast( t.deleted );
					} ).catch( fail );
				}
			}
		} );

		list.addEventListener( 'change', function ( e ) {
			var sel = e.target.closest( 'select[data-act=map]' );
			if ( ! sel ) {
				return;
			}
			e.stopPropagation();
			var id = sel.closest( '[data-id]' ).getAttribute( 'data-id' );
			var calls = usedFor( id ).filter( function ( l ) {
				return l !== sel.value;
			} ).map( function ( l ) {
				return m.api( D.rest + 'designs/map', { scope: scope, layout: l, id: '' } );
			} );
			Promise.all( calls ).then( function () {
				return sel.value ? m.api( D.rest + 'designs/map', { scope: scope, layout: sel.value, id: id } ) : m.api( D.rest + 'designs' );
			} ).then( take ).then( function () {
				m.toast( t.mapped );
			} ).catch( fail );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
