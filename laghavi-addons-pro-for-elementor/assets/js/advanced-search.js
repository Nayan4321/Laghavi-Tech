/* Live Search: results while typing (debounced REST request), combobox keyboard use and popular searches. */
LGAE.ready( 'advanced-search', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-asearch' );
	if ( ! root ) {
		return;
	}
	var o = LGAE.data( root, 'lgaep', {} );
	var t = o.i18n || {};
	var form = root.querySelector( '.lgaep-asearch__form' );
	var input = root.querySelector( '.lgaep-asearch__input' );
	var typeSel = root.querySelector( '.lgaep-asearch__type' );
	var drop = root.querySelector( '.lgaep-asearch__drop' );
	var list = root.querySelector( '.lgaep-asearch__list' );
	var msg = root.querySelector( '.lgaep-asearch__msg' );
	var all = root.querySelector( '.lgaep-asearch__all' );
	var status = root.querySelector( '.lgaep-asearch__status' );
	var timer = 0;
	var ctrl = null;
	var active = -1;
	var cache = {};
	var lastKey = '';
	if ( ! input || ! list || ! o.rest ) {
		return;
	}

	function options() {
		return Array.prototype.slice.call( list.querySelectorAll( '[role="option"]' ) );
	}
	function open( on ) {
		drop.hidden = ! on;
		input.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
		root.classList.toggle( 'is-open', on );
		if ( ! on ) {
			setActive( -1 );
		}
	}
	function setActive( i ) {
		var opts = options();
		active = i;
		opts.forEach( function ( op, k ) {
			op.setAttribute( 'aria-selected', k === i ? 'true' : 'false' );
			op.classList.toggle( 'is-active', k === i );
		} );
		if ( i > -1 && opts[ i ] ) {
			input.setAttribute( 'aria-activedescendant', opts[ i ].id );
			opts[ i ].scrollIntoView( { block: 'nearest' } );
		} else {
			input.removeAttribute( 'aria-activedescendant' );
		}
	}
	function mark( parent, textValue, q ) {
		var s = String( textValue || '' );
		var words = q.trim().split( /\s+/ ).filter( function ( w ) {
			return w.length > 1;
		} );
		if ( ! words.length ) {
			parent.textContent = s;
			return;
		}
		var re = new RegExp( '(' + words.map( function ( w ) {
			return w.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
		} ).join( '|' ) + ')', 'ig' );
		s.split( re ).forEach( function ( part, k ) {
			if ( k % 2 ) {
				var m = document.createElement( 'mark' );
				m.textContent = part;
				parent.appendChild( m );
			} else if ( part ) {
				parent.appendChild( document.createTextNode( part ) );
			}
		} );
	}
	function clear() {
		list.textContent = '';
		msg.hidden = true;
		all.hidden = true;
	}
	function popular() {
		clear();
		if ( ! o.pop || ! o.pop.length ) {
			open( false );
			return;
		}
		if ( t.popular ) {
			var h = document.createElement( 'li' );
			h.className = 'lgaep-asearch__group';
			h.setAttribute( 'role', 'presentation' );
			h.textContent = t.popular;
			list.appendChild( h );
		}
		o.pop.forEach( function ( p, k ) {
			var li = document.createElement( 'li' );
			li.className = 'lgaep-asearch__opt lgaep-asearch__opt--pop';
			li.id = list.id + '-p' + k;
			li.setAttribute( 'role', 'option' );
			li.setAttribute( 'aria-selected', 'false' );
			li.setAttribute( 'data-q', p );
			li.textContent = p;
			list.appendChild( li );
		} );
		open( true );
	}
	function render( data, q ) {
		clear();
		var res = data && data.results ? data.results : [];
		res.forEach( function ( r, k ) {
			var li = document.createElement( 'li' );
			li.className = 'lgaep-asearch__opt';
			li.id = list.id + '-' + k;
			li.setAttribute( 'role', 'option' );
			li.setAttribute( 'aria-selected', 'false' );
			var a = document.createElement( 'a' );
			a.className = 'lgaep-asearch__r';
			a.href = r.url;
			a.tabIndex = -1;
			if ( o.thumb ) {
				var fig = document.createElement( 'span' );
				fig.className = 'lgaep-asearch__r-img';
				if ( r.thumb ) {
					var img = document.createElement( 'img' );
					img.src = r.thumb;
					img.alt = '';
					img.loading = 'lazy';
					fig.appendChild( img );
				} else {
					fig.textContent = ( r.title || '?' ).charAt( 0 ).toUpperCase();
				}
				a.appendChild( fig );
			}
			var body = document.createElement( 'span' );
			body.className = 'lgaep-asearch__r-body';
			var title = document.createElement( 'span' );
			title.className = 'lgaep-asearch__r-title';
			mark( title, r.title, q );
			body.appendChild( title );
			if ( o.excerpt && r.excerpt ) {
				var ex = document.createElement( 'span' );
				ex.className = 'lgaep-asearch__r-text';
				ex.textContent = r.excerpt;
				body.appendChild( ex );
			}
			a.appendChild( body );
			if ( ( o.label && r.type ) || r.price ) {
				var meta = document.createElement( 'span' );
				meta.className = 'lgaep-asearch__r-meta';
				if ( r.price ) {
					var pr = document.createElement( 'span' );
					pr.className = 'lgaep-asearch__r-price';
					pr.textContent = r.price;
					meta.appendChild( pr );
				}
				if ( o.label && r.type ) {
					var ty = document.createElement( 'span' );
					ty.className = 'lgaep-asearch__r-type';
					ty.textContent = r.type;
					meta.appendChild( ty );
				}
				a.appendChild( meta );
			}
			li.appendChild( a );
			list.appendChild( li );
		} );
		if ( ! res.length ) {
			msg.textContent = t.none || '';
			msg.hidden = false;
			status.textContent = t.none || '';
		} else {
			status.textContent = String( t.found || '%d' ).replace( '%d', data.total || res.length );
		}
		if ( res.length && data.all && t.all ) {
			all.href = data.all;
			all.textContent = t.all + ( data.total > res.length ? ' (' + data.total + ')' : '' );
			all.hidden = false;
		}
		open( true );
	}
	function types() {
		return typeSel && typeSel.value ? typeSel.value : ( o.types || '' );
	}
	function run() {
		var q = input.value.trim();
		if ( q.length < ( o.min || 2 ) ) {
			if ( ctrl ) {
				ctrl.abort();
			}
			root.classList.remove( 'is-loading' );
			if ( ! q.length && document.activeElement === input ) {
				popular();
			} else {
				clear();
				open( false );
			}
			return;
		}
		var key = types() + '|' + q.toLowerCase();
		lastKey = key;
		if ( cache[ key ] ) {
			render( cache[ key ], q );
			return;
		}
		var url = o.rest + ( o.rest.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( q ) + '&types=' + encodeURIComponent( types() ) +
			'&n=' + ( o.n || 6 ) + '&thumb=' + ( o.thumb ? 1 : 0 ) + '&excerpt=' + ( o.excerpt ? 1 : 0 );
		if ( ctrl ) {
			ctrl.abort();
		}
		ctrl = 'AbortController' in window ? new AbortController() : null;
		root.classList.add( 'is-loading' );
		status.textContent = t.loading || '';
		window.fetch( url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined, headers: { Accept: 'application/json' } } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.json();
			} )
			.then( function ( data ) {
				cache[ key ] = data;
				root.classList.remove( 'is-loading' );
				if ( key === lastKey ) {
					render( data, q );
				}
			} )
			.catch( function ( e ) {
				if ( e && 'AbortError' === e.name ) {
					return;
				}
				root.classList.remove( 'is-loading' );
				clear();
				msg.textContent = t.error || '';
				msg.hidden = false;
				open( true );
			} );
	}
	function queue() {
		window.clearTimeout( timer );
		timer = window.setTimeout( run, 250 );
	}
	function choose( op ) {
		var q = op.getAttribute( 'data-q' );
		if ( q ) {
			input.value = q;
			input.focus();
			run();
			return;
		}
		var a = op.querySelector( 'a' );
		if ( a ) {
			a.click();
		}
	}

	input.addEventListener( 'input', queue );
	input.addEventListener( 'focus', function () {
		if ( ! input.value.trim() ) {
			popular();
		} else if ( list.children.length ) {
			open( true );
		}
	} );
	if ( typeSel ) {
		typeSel.addEventListener( 'change', function () {
			if ( input.value.trim() ) {
				run();
			}
		} );
	}
	input.addEventListener( 'keydown', function ( e ) {
		var opts = options();
		if ( 'ArrowDown' === e.key ) {
			e.preventDefault();
			if ( drop.hidden ) {
				if ( input.value.trim() ) {
					run();
				} else {
					popular();
				}
				return;
			}
			if ( opts.length ) {
				setActive( ( active + 1 ) % opts.length );
			}
		} else if ( 'ArrowUp' === e.key ) {
			e.preventDefault();
			if ( opts.length ) {
				setActive( active <= 0 ? opts.length - 1 : active - 1 );
			}
		} else if ( 'Home' === e.key && active > -1 ) {
			e.preventDefault();
			setActive( 0 );
		} else if ( 'End' === e.key && active > -1 ) {
			e.preventDefault();
			setActive( opts.length - 1 );
		} else if ( 'Enter' === e.key && active > -1 && opts[ active ] ) {
			e.preventDefault();
			choose( opts[ active ] );
		} else if ( 'Escape' === e.key ) {
			if ( ! drop.hidden ) {
				e.preventDefault();
				open( false );
			} else if ( input.value ) {
				e.preventDefault();
				input.value = '';
				clear();
			}
		} else if ( 'Tab' === e.key ) {
			open( false );
		}
	} );
	list.addEventListener( 'mousedown', function ( e ) {
		/* Keep focus in the box while clicking a result. */
		e.preventDefault();
	} );
	list.addEventListener( 'click', function ( e ) {
		var op = e.target.closest( '[role="option"]' );
		if ( ! op ) {
			return;
		}
		if ( op.getAttribute( 'data-q' ) ) {
			e.preventDefault();
			choose( op );
		}
	} );
	list.addEventListener( 'mousemove', function ( e ) {
		var op = e.target.closest( '[role="option"]' );
		if ( op ) {
			var i = options().indexOf( op );
			if ( i !== active ) {
				setActive( i );
			}
		}
	} );
	root.querySelectorAll( '.lgaep-asearch__chip' ).forEach( function ( c ) {
		c.addEventListener( 'click', function () {
			input.value = c.getAttribute( 'data-q' );
			input.focus();
			run();
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! root.contains( e.target ) ) {
			open( false );
		}
	} );
	if ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			if ( ! input.value.trim() ) {
				e.preventDefault();
				input.focus();
			}
		} );
	}
} );
