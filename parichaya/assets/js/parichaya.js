/* Parichaya Visitor Consent – popup and privacy box. No libraries. */
( function () {
	'use strict';
	var cfg = window.parichayaConfig;
	if ( ! cfg || ! window.fetch ) {
		return;
	}
	var t = cfg.text || {};
	var COOKIE = 'parichaya_choice';
	var DAY = 86400000;
	var box = null;
	var googleLoaded = null;

	function store( kind ) {
		try {
			return window[ kind ];
		} catch ( e ) {
			return null;
		}
	}
	var session = store( 'sessionStorage' );
	function sget( k ) {
		try {
			return session ? session.getItem( k ) : null;
		} catch ( e ) {
			return null;
		}
	}
	function sset( k, v ) {
		try {
			if ( session ) {
				if ( null === v ) {
					session.removeItem( k );
				} else {
					session.setItem( k, v );
				}
			}
		} catch ( e ) {}
	}
	function getCookie() {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + COOKIE + '=([^;]*)' ) );
		return m ? decodeURIComponent( m[ 1 ] ) : '';
	}
	function setCookie( v ) {
		var c = COOKIE + '=' + encodeURIComponent( v ) + '; path=' + ( cfg.cookiePath || '/' ) + '; SameSite=Lax' + ( cfg.secure ? '; Secure' : '' );
		c += v ? '; max-age=' + 365 * 86400 : '; max-age=0';
		document.cookie = c;
	}

	function api( path, method, data, retried ) {
		var headers = { Accept: 'application/json' };
		if ( data ) {
			headers[ 'Content-Type' ] = 'application/json';
		}
		if ( cfg.nonce && ! retried ) {
			headers[ 'X-WP-Nonce' ] = cfg.nonce;
		}
		return fetch( cfg.rest + path, {
			method: method,
			credentials: 'same-origin',
			headers: headers,
			body: data ? JSON.stringify( data ) : undefined,
		} ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( j ) {
				// A cached page can carry an old login nonce: try once without it.
				if ( 403 === r.status && j && 'rest_cookie_invalid_nonce' === j.code && ! retried ) {
					return api( path, method, data, true );
				}
				if ( ! r.ok ) {
					throw j;
				}
				return j;
			} );
		} );
	}

	/* Newsletter links: keep the reader's email for this tab only, and take it out of the address bar. */
	function captureHint() {
		if ( ! cfg.emailParam || ! window.URLSearchParams ) {
			return;
		}
		var url = new URL( window.location.href );
		var email = url.searchParams.get( cfg.emailParam );
		if ( ! email ) {
			return;
		}
		function take( key ) {
			if ( ! key ) {
				return '';
			}
			var v = url.searchParams.get( key ) || '';
			url.searchParams.delete( key );
			return v;
		}
		var found = {
			email: email,
			name: take( cfg.nameParam ),
			first: take( cfg.firstParam ),
			last: take( cfg.lastParam ),
			phone: take( cfg.phoneParam ),
		};
		if ( /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
			sset( 'parichaya_hint', JSON.stringify( found ) );
		}
		url.searchParams.delete( cfg.emailParam );
		if ( window.history && history.replaceState ) {
			history.replaceState( history.state, '', url.toString() );
		}
	}
	function hint() {
		try {
			return JSON.parse( sget( 'parichaya_hint' ) || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	/* ---------------- Popup ---------------- */
	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( text ) {
			n.textContent = text;
		}
		return n;
	}

	function status( msg ) {
		if ( box ) {
			box.status.textContent = msg || '';
		}
	}
	function busy( on ) {
		if ( box ) {
			box.allow.disabled = on;
			box.deny.disabled = on;
			box.root.classList.toggle( 'is-busy', !! on );
		}
	}
	function close( later ) {
		if ( ! box ) {
			return;
		}
		if ( later ) {
			sset( 'parichaya_later', '1' );
		}
		var root = box.root;
		var back = box.back;
		document.removeEventListener( 'keydown', onKey );
		root.classList.add( 'is-leaving' );
		setTimeout( function () {
			root.remove();
			if ( back ) {
				back.remove();
			}
		}, 250 );
		if ( box.before && box.before.focus && box.modal ) {
			try {
				box.before.focus();
			} catch ( e ) {}
		}
		box = null;
	}
	function finish( msg, wait ) {
		busy( true );
		box.root.classList.add( 'is-done' );
		status( msg );
		setTimeout( function () {
			close( false );
		}, wait || 3000 );
	}
	function onKey( e ) {
		if ( 'Escape' === e.key && box && ! box.root.classList.contains( 'is-busy' ) ) {
			close( true );
		} else if ( 'Tab' === e.key && box && box.modal ) {
			var f = box.root.querySelectorAll( 'button:not([disabled]), a[href]' );
			if ( ! f.length ) {
				return;
			}
			var first = f[ 0 ];
			var last = f[ f.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function show() {
		if ( box || getCookie() ) {
			return;
		}
		var modal = 'center' === cfg.position;
		var root = el( 'div', 'parichaya parichaya--' + ( cfg.position || 'bottom-left' ) );
		root.setAttribute( 'role', modal ? 'dialog' : 'region' );
		root.setAttribute( 'aria-labelledby', 'parichaya-title' );
		root.setAttribute( 'aria-describedby', 'parichaya-message' );
		if ( modal ) {
			root.setAttribute( 'aria-modal', 'true' );
		}
		var x = el( 'button', 'parichaya__close', '×' );
		x.type = 'button';
		x.setAttribute( 'aria-label', t.close || 'Close' );
		x.addEventListener( 'click', function () {
			close( true );
		} );
		var title = el( 'p', 'parichaya__title', t.title );
		title.id = 'parichaya-title';
		var msg = el( 'p', 'parichaya__message', t.message );
		msg.id = 'parichaya-message';
		var body = el( 'div', 'parichaya__body' );
		body.appendChild( title );
		body.appendChild( msg );
		if ( cfg.privacyUrl ) {
			var a = el( 'a', 'parichaya__privacy', t.privacy );
			a.href = cfg.privacyUrl;
			body.appendChild( a );
		}
		var actions = el( 'div', 'parichaya__actions' );
		var allow = el( 'button', 'parichaya__btn parichaya__btn--allow', t.allow );
		var deny = el( 'button', 'parichaya__btn parichaya__btn--deny', t.deny );
		allow.type = deny.type = 'button';
		allow.addEventListener( 'click', onAllow );
		deny.addEventListener( 'click', onDeny );
		actions.appendChild( allow );
		actions.appendChild( deny );
		var st = el( 'p', 'parichaya__status' );
		st.setAttribute( 'role', 'status' );
		st.setAttribute( 'aria-live', 'polite' );
		root.appendChild( x );
		root.appendChild( body );
		root.appendChild( actions );
		root.appendChild( st );
		var back = null;
		if ( modal ) {
			back = el( 'div', 'parichaya-backdrop' );
			document.body.appendChild( back );
		}
		document.body.appendChild( root );
		box = { root: root, back: back, allow: allow, deny: deny, status: st, modal: modal, before: document.activeElement };
		document.addEventListener( 'keydown', onKey );
		requestAnimationFrame( function () {
			root.classList.add( 'is-in' );
			if ( modal ) {
				allow.focus();
			}
		} );
	}

	function onDeny() {
		busy( true );
		setCookie( 'd.' + Date.now() );
		api( 'decide', 'POST', { choice: 'deny', page: location.href } ).catch( function () {} );
		finish( t.denied, 1600 );
	}

	function saved( res ) {
		setCookie( 'a.' + cfg.version );
		sset( 'parichaya_seen', '1' );
		sset( 'parichaya_hint', null );
		var first = res && res.first ? res.first : '';
		var line = ( t.thanks || '' ).replace( '%s', first ).replace( /\s+([,!.])/g, '$1' ).replace( /\s{2,}/g, ' ' );
		finish( line, 3200 );
		document.dispatchEvent( new CustomEvent( 'parichaya:saved', { detail: { first: first } } ) );
	}

	function failed() {
		busy( false );
		status( t.error );
	}

	function nothing( msg ) {
		setCookie( 'n.' + Date.now() );
		finish( msg, 4500 );
	}

	function onAllow() {
		busy( true );
		status( t.working );
		var h = hint();
		api( 'decide', 'POST', { choice: 'allow', page: location.href, email: h.email || '', name: h.name || '', first: h.first || '', last: h.last || '', phone: h.phone || '' } )
			.then( function ( res ) {
				if ( 'saved' === res.status ) {
					saved( res );
				} else if ( 'google' === res.status ) {
					askGoogle( res );
				} else {
					nothing( t.nothing );
				}
			} )
			.catch( failed );
	}

	function loadGoogle( src ) {
		if ( ! googleLoaded ) {
			googleLoaded = new Promise( function ( resolve, reject ) {
				if ( window.google && window.google.accounts && window.google.accounts.id ) {
					resolve();
					return;
				}
				var s = document.createElement( 'script' );
				s.src = src;
				s.async = true;
				s.onload = resolve;
				s.onerror = reject;
				document.head.appendChild( s );
			} );
		}
		return googleLoaded;
	}

	function noGoogle() {
		if ( ! box || box.root.classList.contains( 'is-done' ) ) {
			return;
		}
		api( 'none', 'POST', {} ).catch( function () {} );
		nothing( t.nogoogle );
	}

	function askGoogle( res ) {
		status( t.google );
		var answered = false;
		loadGoogle( res.script )
			.then( function () {
				var id = window.google.accounts.id;
				id.initialize( {
					client_id: res.client,
					nonce: res.nonce,
					context: 'use',
					auto_select: false,
					cancel_on_tap_outside: false,
					itp_support: true,
					use_fedcm_for_prompt: true,
					callback: function ( r ) {
						answered = true;
						if ( ! r || ! r.credential ) {
							noGoogle();
							return;
						}
						status( t.working );
						api( 'google', 'POST', { credential: r.credential, page: location.href } ).then( saved ).catch( failed );
					},
				} );
				id.prompt( function ( n ) {
					if ( answered || ! n ) {
						return;
					}
					var skipped = n.isSkippedMoment && n.isSkippedMoment();
					var notShown = n.isNotDisplayed && n.isNotDisplayed();
					var dismissed = n.isDismissedMoment && n.isDismissedMoment() && 'credential_returned' !== n.getDismissedReason();
					if ( skipped || notShown || dismissed ) {
						noGoogle();
					}
				} );
			} )
			.catch( noGoogle );
	}

	/* ---------------- Privacy box ---------------- */
	function fill( node ) {
		node.textContent = '';
		var h = el( 'p', 'parichaya-me__title', t.meTitle );
		var p = el( 'p', 'parichaya-me__text', t.working );
		var row = el( 'p', 'parichaya-me__actions' );
		var live = el( 'p', 'parichaya-me__status' );
		live.setAttribute( 'role', 'status' );
		node.appendChild( h );
		node.appendChild( p );
		node.appendChild( row );
		node.appendChild( live );
		function button( label, fn ) {
			var b = el( 'button', 'parichaya__btn', label );
			b.type = 'button';
			b.addEventListener( 'click', fn );
			row.appendChild( b );
			return b;
		}
		api( 'me', 'GET' )
			.then( function ( me ) {
				if ( me && me.known ) {
					p.textContent = ( t.meKnown || '' ).replace( '%1$s', me.name || '—' ).replace( '%2$s', me.email ).replace( '%3$s', me.source ).replace( '%4$s', me.since );
					var more = el( 'ul', 'parichaya-me__more' );
					[
						[ t.mePhone, me.phone ],
						[ t.meCompany, me.company ],
						[ t.meLocation, me.location ],
						[ t.meIp, me.ip ],
					].forEach( function ( pair ) {
						if ( pair[ 1 ] ) {
							more.appendChild( el( 'li', '', pair[ 0 ] + ': ' + pair[ 1 ] ) );
						}
					} );
					if ( more.childNodes.length ) {
						node.insertBefore( more, row );
					}
					var rm = button( t.remove, function () {
						rm.disabled = true;
						api( 'withdraw', 'POST', {} )
							.then( function () {
								setCookie( 'd.' + Date.now() );
								p.textContent = t.meNone;
								if ( more.parentNode ) {
									more.parentNode.removeChild( more );
								}
								rm.remove();
								live.textContent = t.removed;
							} )
							.catch( function () {
								rm.disabled = false;
								live.textContent = t.error;
							} );
					} );
				} else {
					p.textContent = t.meNone;
				}
				if ( getCookie() ) {
					var again = button( t.askAgain, function () {
						setCookie( '' );
						sset( 'parichaya_later', null );
						again.remove();
						live.textContent = t.askAgainOk;
					} );
				}
			} )
			.catch( function () {
				p.textContent = t.error;
			} );
	}

	/* ---------------- Start ---------------- */
	function start() {
		captureHint();
		document.querySelectorAll( '[data-parichaya-me]' ).forEach( fill );
		if ( cfg.boxOnly ) {
			return;
		}
		if ( window.top !== window.self ) {
			return;
		}
		if ( /bot|crawl|spider|slurp|lighthouse|headlesschrome|preview/i.test( navigator.userAgent ) ) {
			return;
		}
		if ( cfg.gpc && navigator.globalPrivacyControl ) {
			return;
		}
		var c = getCookie();
		if ( 0 === c.indexOf( 'a.' ) ) {
			if ( ! sget( 'parichaya_seen' ) ) {
				sset( 'parichaya_seen', '1' );
				api( 'seen', 'POST', {} ).catch( function () {} );
			}
			return;
		}
		var m = c.match( /^[dn]\.(\d+)$/ );
		if ( m && Date.now() - parseInt( m[ 1 ], 10 ) < ( cfg.reask || 30 ) * DAY ) {
			return;
		}
		if ( c && ! m ) {
			setCookie( '' );
		} else if ( m ) {
			setCookie( '' );
		}
		if ( sget( 'parichaya_later' ) ) {
			return;
		}
		setTimeout( show, Math.max( 0, ( cfg.delay || 0 ) * 1000 ) );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
