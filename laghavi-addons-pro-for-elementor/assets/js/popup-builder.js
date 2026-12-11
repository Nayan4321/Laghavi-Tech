/* Laghavi Addons Pro – popups: triggers, rules, frequency, links and accessibility. No libraries. */
( function () {
	'use strict';

	var LGAEP = ( window.LGAEP = window.LGAEP || {} );
	var STORE = 'lgaep_popups';
	var SESSION = 'lgaep_popups_session';
	var FOCUSABLE = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';
	var popups = {};
	var stack = [];

	/* ---------- Storage (fails quietly when the browser blocks it) ---------- */
	function read( storage, key ) {
		try {
			var v = window[ storage ].getItem( key );
			return v ? JSON.parse( v ) : {};
		} catch ( e ) {
			return {};
		}
	}
	function write( storage, key, value ) {
		try {
			window[ storage ].setItem( key, JSON.stringify( value ) );
		} catch ( e ) {}
	}
	function record( id, field, value ) {
		var all = read( 'localStorage', STORE );
		all[ id ] = all[ id ] || {};
		all[ id ][ field ] = value;
		write( 'localStorage', STORE, all );
	}
	function stats( id ) {
		var all = read( 'localStorage', STORE );
		return all[ id ] || {};
	}

	/* ---------- Visit counters (pages seen and visits) ---------- */
	var visits = ( function () {
		var all = read( 'localStorage', STORE );
		var meta = all._ || { pages: 0, sessions: 0 };
		var sess = read( 'sessionStorage', SESSION );
		if ( ! sess._ ) {
			meta.sessions = ( meta.sessions || 0 ) + 1;
			sess._ = 1;
			write( 'sessionStorage', SESSION, sess );
		}
		meta.pages = ( meta.pages || 0 ) + 1;
		all._ = meta;
		write( 'localStorage', STORE, all );
		return meta;
	} )();
	LGAEP.popupVisits = visits;

	/* ---------- Rules checked in the browser ---------- */
	function device() {
		var w = window.innerWidth || document.documentElement.clientWidth;
		return w < 768 ? 'mobile' : ( w < 1025 ? 'tablet' : 'desktop' );
	}
	function referrerOk( c ) {
		if ( ! c.ref ) {
			return true;
		}
		var ref = document.referrer || '';
		var host = '';
		try {
			host = ref ? new URL( ref ).hostname : '';
		} catch ( e ) {}
		var external = !! host && host !== window.location.hostname;
		switch ( c.ref ) {
			case 'external':
				return external;
			case 'direct':
				return ! ref;
			case 'search':
				return external && /(^|\.)(google|bing|yahoo|duckduckgo|yandex|baidu|ecosia|startpage|qwant|brave)\./i.test( host );
			case 'contains':
				return !! c.refText && ref.toLowerCase().indexOf( c.refText.toLowerCase() ) !== -1;
		}
		return true;
	}
	function paramOk( c ) {
		if ( ! c.param ) {
			return true;
		}
		var p;
		try {
			p = new URLSearchParams( window.location.search );
		} catch ( e ) {
			return false;
		}
		if ( ! p.has( c.param ) ) {
			return false;
		}
		return ! c.paramValue || p.get( c.param ) === c.paramValue;
	}
	function frequencyOk( c ) {
		var s = stats( c.id );
		if ( c.stopSent && s.sent ) {
			return false;
		}
		if ( c.stopClosed && s.closed ) {
			return false;
		}
		if ( 'once' === c.freq && s.shown ) {
			return false;
		}
		if ( 'session' === c.freq && read( 'sessionStorage', SESSION )[ c.id ] ) {
			return false;
		}
		if ( 'days' === c.freq && s.shown && Date.now() - s.shown < c.days * 86400000 ) {
			return false;
		}
		return true;
	}
	function mayAutoShow( c ) {
		if ( c.devices && c.devices.indexOf( device() ) === -1 ) {
			return false;
		}
		if ( c.views && visits.pages < c.views ) {
			return false;
		}
		if ( c.sessions && visits.sessions < c.sessions ) {
			return false;
		}
		return paramOk( c ) && referrerOk( c ) && frequencyOk( c );
	}

	/* ---------- One popup ---------- */
	function Popup( el, c ) {
		this.el = el;
		this.c = c;
		this.dialog = el.querySelector( '.lgaep-popup__dialog' );
		this.closeBtn = el.querySelector( '.lgaep-popup__close' );
		this.isOpen = false;
		this.opener = null;
		this.timers = [];
		var self = this;
		if ( this.closeBtn ) {
			this.closeBtn.addEventListener( 'click', function () {
				self.close();
			} );
		}
		var overlay = el.querySelector( '.lgaep-popup__overlay' );
		if ( overlay ) {
			overlay.addEventListener( 'click', function () {
				if ( self.c.closeOver ) {
					self.close();
				}
			} );
		}
		// A form sent inside the popup.
		el.addEventListener( 'submit', function () {
			record( c.id, 'sent', Date.now() );
		}, true );
		[ 'wpcf7mailsent', 'lgaep:form-sent' ].forEach( function ( name ) {
			el.addEventListener( name, function () {
				record( c.id, 'sent', Date.now() );
			} );
		} );
	}

	Popup.prototype.open = function ( opener, auto ) {
		if ( this.isOpen ) {
			return;
		}
		var self = this;
		var c = this.c;
		this.isOpen = true;
		this.opener = opener || document.activeElement;
		this.el.hidden = false;
		this.el.classList.remove( 'is-closing' );
		this.el.classList.add( 'is-open' );
		stack.push( this );
		if ( c.lock ) {
			document.documentElement.classList.add( 'lgaep-popup-lock' );
		}
		record( c.id, 'shown', Date.now() );
		var sess = read( 'sessionStorage', SESSION );
		sess[ c.id ] = 1;
		write( 'sessionStorage', SESSION, sess );

		if ( this.closeBtn && c.closeDelay ) {
			this.closeBtn.hidden = true;
			this.timers.push( setTimeout( function () {
				self.closeBtn.hidden = false;
			}, c.closeDelay * 1000 ) );
		}
		if ( c.autoClose ) {
			this.timers.push( setTimeout( function () {
				self.close();
			}, c.autoClose * 1000 ) );
		}
		// Move focus into modal popups, and into any popup the visitor opened on purpose.
		if ( c.modal || ! auto ) {
			var first = this.focusables()[ 0 ];
			( first && first !== this.closeBtn ? first : this.dialog ).focus( { preventScroll: true } );
		}
		// Let Elementor widgets inside (sliders, counters…) measure themselves now that they are visible.
		window.dispatchEvent( new Event( 'resize' ) );
		this.el.dispatchEvent( new CustomEvent( 'lgaep:popup-open', { bubbles: true, detail: { id: c.id } } ) );
	};

	Popup.prototype.close = function () {
		if ( ! this.isOpen ) {
			return;
		}
		var self = this;
		this.isOpen = false;
		this.timers.forEach( clearTimeout );
		this.timers = [];
		record( this.c.id, 'closed', Date.now() );
		stack = stack.filter( function ( p ) {
			return p !== self;
		} );
		if ( ! stack.some( function ( p ) {
			return p.c.lock;
		} ) ) {
			document.documentElement.classList.remove( 'lgaep-popup-lock' );
		}
		var speed = window.LGAE && window.LGAE.calm && window.LGAE.calm() ? 0 : ( this.c.speed || 0 );
		if ( 'none' === this.el.getAttribute( 'data-anim-out' ) ) {
			speed = 0;
		}
		this.el.classList.add( 'is-closing' );
		setTimeout( function () {
			if ( ! self.isOpen ) {
				self.el.hidden = true;
				self.el.classList.remove( 'is-open', 'is-closing' );
			}
		}, speed );
		// Pause videos and audio inside.
		this.el.querySelectorAll( 'video, audio' ).forEach( function ( m ) {
			try {
				m.pause();
			} catch ( e ) {}
		} );
		var active = document.activeElement;
		var lost = ! active || active === document.body || this.el.contains( active );
		if ( this.opener && this.opener.focus && document.contains( this.opener ) && lost ) {
			this.opener.focus( { preventScroll: true } );
		} else if ( this.el.contains( document.activeElement ) ) {
			document.activeElement.blur();
		}
		this.el.dispatchEvent( new CustomEvent( 'lgaep:popup-close', { bubbles: true, detail: { id: this.c.id } } ) );
	};

	Popup.prototype.focusables = function () {
		return Array.prototype.filter.call( this.dialog.querySelectorAll( FOCUSABLE ), function ( n ) {
			return ! n.hidden && ( n.offsetWidth || n.offsetHeight || n.getClientRects().length );
		} );
	};

	/* ---------- Triggers ---------- */
	function autoOpen( p ) {
		// Never stack automatic popups: wait while another popup is open.
		if ( stack.length || p.isOpen || ! mayAutoShow( p.c ) ) {
			return false;
		}
		p.open( null, true );
		return true;
	}

	function arm( p ) {
		var t = p.c.triggers || {};
		var done = false;
		var cleanups = [];
		function fire() {
			if ( done ) {
				return;
			}
			if ( autoOpen( p ) ) {
				done = true;
				cleanups.forEach( function ( fn ) {
					fn();
				} );
			}
		}
		if ( ! mayAutoShow( p.c ) ) {
			return;
		}
		if ( 'load' in t ) {
			var timer = setTimeout( fire, ( t.load || 0 ) * 1000 );
			cleanups.push( function () {
				clearTimeout( timer );
			} );
		}
		if ( t.scroll ) {
			var onScroll = function () {
				var max = document.documentElement.scrollHeight - window.innerHeight;
				var pct = max > 0 ? ( window.scrollY / max ) * 100 : 100;
				if ( pct >= t.scroll ) {
					fire();
				}
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			cleanups.push( function () {
				window.removeEventListener( 'scroll', onScroll );
			} );
		}
		if ( t.element ) {
			var targets = [];
			try {
				targets = document.querySelectorAll( t.element );
			} catch ( e ) {}
			if ( targets.length && 'IntersectionObserver' in window ) {
				var io = new IntersectionObserver( function ( entries ) {
					if ( entries.some( function ( e ) {
						return e.isIntersecting;
					} ) ) {
						fire();
					}
				}, { threshold: 0.1 } );
				targets.forEach( function ( n ) {
					io.observe( n );
				} );
				cleanups.push( function () {
					io.disconnect();
				} );
			}
		}
		if ( t.click ) {
			var onClick = function ( e ) {
				var hit = null;
				try {
					hit = e.target.closest && e.target.closest( t.click );
				} catch ( err ) {}
				if ( ! hit || p.el.contains( hit ) ) {
					return;
				}
				var href = hit.getAttribute && hit.getAttribute( 'href' );
				if ( ! href || '#' === href.charAt( 0 ) ) {
					e.preventDefault();
				}
				if ( mayAutoShow( p.c ) ) {
					p.open( e.target.closest( FOCUSABLE ) || hit, false );
				}
			};
			document.addEventListener( 'click', onClick );
			// A click trigger stays armed: the visitor asked for it.
		}
		if ( t.idle ) {
			var idleTimer;
			var reset = function () {
				clearTimeout( idleTimer );
				idleTimer = setTimeout( fire, t.idle * 1000 );
			};
			[ 'mousemove', 'keydown', 'scroll', 'touchstart', 'click' ].forEach( function ( ev ) {
				window.addEventListener( ev, reset, { passive: true } );
			} );
			reset();
			cleanups.push( function () {
				clearTimeout( idleTimer );
				[ 'mousemove', 'keydown', 'scroll', 'touchstart', 'click' ].forEach( function ( ev ) {
					window.removeEventListener( ev, reset );
				} );
			} );
		}
		if ( t.exit ) {
			var onOut = function ( e ) {
				if ( ! e.relatedTarget && e.clientY <= 0 ) {
					fire();
				}
			};
			document.addEventListener( 'mouseout', onOut );
			cleanups.push( function () {
				document.removeEventListener( 'mouseout', onOut );
			} );
		}
	}

	/* ---------- Links: "#lgaep-popup-<id>" opens, "#lgaep-popup-close" closes ---------- */
	function linkTarget( a ) {
		var href = a.getAttribute( 'href' ) || '';
		var m = href.match( /#lgaep-popup-(\d+|close)$/ );
		return m ? m[ 1 ] : null;
	}
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[href*="#lgaep-popup-"], [data-lgaep-popup-open]' );
		if ( ! a ) {
			return;
		}
		var target = a.hasAttribute( 'data-lgaep-popup-open' ) ? a.getAttribute( 'data-lgaep-popup-open' ) : linkTarget( a );
		if ( ! target ) {
			return;
		}
		if ( 'close' === target ) {
			e.preventDefault();
			var host = a.closest( '.lgaep-popup' );
			var p = host ? popups[ host.id.replace( 'lgaep-popup-', '' ) ] : stack[ stack.length - 1 ];
			if ( p ) {
				p.close();
			}
			return;
		}
		if ( popups[ target ] ) {
			e.preventDefault();
			popups[ target ].open( a, false );
		}
	} );

	/* ---------- Keyboard: Esc closes, Tab stays inside a modal popup ---------- */
	document.addEventListener( 'keydown', function ( e ) {
		var top = stack[ stack.length - 1 ];
		if ( ! top ) {
			return;
		}
		if ( 'Escape' === e.key || 'Esc' === e.key ) {
			if ( top.c.closeEsc ) {
				e.preventDefault();
				top.close();
			}
			return;
		}
		if ( 'Tab' !== e.key || ! top.c.modal ) {
			return;
		}
		var list = top.focusables();
		if ( ! list.length ) {
			e.preventDefault();
			top.dialog.focus();
			return;
		}
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];
		var active = document.activeElement;
		if ( ! top.dialog.contains( active ) ) {
			e.preventDefault();
			first.focus();
		} else if ( e.shiftKey && ( active === first || active === top.dialog ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && active === last ) {
			e.preventDefault();
			first.focus();
		}
	} );
	// Focus that wanders out of a modal popup (e.g. by mouse) is brought back.
	document.addEventListener( 'focusin', function ( e ) {
		var top = stack[ stack.length - 1 ];
		if ( top && top.c.modal && ! top.el.contains( e.target ) ) {
			var first = top.focusables()[ 0 ];
			( first || top.dialog ).focus( { preventScroll: true } );
		}
	} );

	/* ---------- Start ---------- */
	function start() {
		document.querySelectorAll( '.lgaep-popup[data-lgaep-popup]' ).forEach( function ( el ) {
			var c;
			try {
				c = JSON.parse( el.getAttribute( 'data-lgaep-popup' ) );
			} catch ( e ) {
				return;
			}
			if ( ! c || popups[ c.id ] ) {
				return;
			}
			// Popups are kept at the end of <body> so no parent's transform or overflow clips them.
			if ( el.parentNode !== document.body ) {
				document.body.appendChild( el );
			}
			var p = new Popup( el, c );
			popups[ c.id ] = p;
			arm( p );
		} );
		document.querySelectorAll( 'a[href*="#lgaep-popup-"]' ).forEach( function ( a ) {
			var t = linkTarget( a );
			if ( t && 'close' !== t && popups[ t ] ) {
				a.setAttribute( 'aria-haspopup', 'dialog' );
				a.setAttribute( 'aria-controls', 'lgaep-popup-' + t );
			}
		} );
	}

	/** Public helpers: LGAEP.popup.open( id ), LGAEP.popup.close( id ). */
	LGAEP.popup = {
		open: function ( id ) {
			if ( popups[ id ] ) {
				popups[ id ].open( null, false );
			}
		},
		close: function ( id ) {
			var p = id ? popups[ id ] : stack[ stack.length - 1 ];
			if ( p ) {
				p.close();
			}
		},
		get: function ( id ) {
			return popups[ id ] || null;
		},
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
