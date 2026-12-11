/* Laghavi Addons Pro – Sticky Elements. No libraries. */
( function () {
	'use strict';
	var LGAE = window.LGAE || {};
	var ext = LGAE.ext;
	if ( ! ext ) {
		return;
	}
	var items = [];
	var frame = 0;

	function int( v, d ) {
		v = parseInt( v, 10 );
		return isNaN( v ) ? d : v;
	}
	function device() {
		var f = window.elementorFrontend;
		var d = f && f.getCurrentDeviceMode ? f.getCurrentDeviceMode() : '';
		if ( ! d ) {
			var w = window.innerWidth;
			d = w < 768 ? 'mobile' : w < 1025 ? 'tablet' : 'desktop';
		}
		if ( d === 'widescreen' || d === 'laptop' ) {
			return 'desktop';
		}
		return d.replace( '_extra', '' );
	}
	/** Height of the WordPress toolbar when it stays fixed at the top. */
	function barHeight() {
		var bar = document.getElementById( 'wpadminbar' );
		if ( ! bar ) {
			return 0;
		}
		return window.getComputedStyle( bar ).position === 'fixed' ? bar.offsetHeight : 0;
	}

	function unstick( it ) {
		var st = it.el.style;
		if ( it.spacer && it.spacer.parentNode ) {
			it.spacer.parentNode.removeChild( it.spacer );
		}
		it.spacer = null;
		st.position = st.top = st.bottom = st.left = st.width = st.zIndex = '';
		it.el.classList.remove( 'lgaep-sticky--fixed', 'lgaep-sticky--active', 'lgaep-sticky--effects' );
		it.stuck = false;
	}

	function update( it, dev, vh, bar ) {
		var el = it.el;
		var cls = el.classList;
		if ( it.c.devices.indexOf( dev ) === -1 ) {
			if ( it.stuck || it.css ) {
				unstick( it );
				it.css = false;
			}
			return;
		}
		var off = it.c.offset + ( it.c.where === 'top' ? bar : 0 );
		var stuck;
		if ( it.c.parent ) {
			// CSS sticky keeps the element inside its parent; we only track the state for the classes.
			if ( ! it.css ) {
				el.style.position = 'sticky';
				el.style[ it.c.where ] = off + 'px';
				el.style.zIndex = it.c.z;
				it.css = true;
			}
			el.style[ it.c.where ] = off + 'px';
			var r = el.getBoundingClientRect();
			stuck = it.c.where === 'top' ? r.top <= off + 0.5 && window.pageYOffset > 0 : r.bottom >= vh - off - 0.5;
			it.stuck = stuck;
		} else {
			var ref = it.stuck && it.spacer ? it.spacer : el;
			var rr = ref.getBoundingClientRect();
			stuck = it.c.where === 'top' ? rr.top <= off : rr.bottom >= vh - off;
			if ( stuck && ! it.stuck ) {
				var cs = window.getComputedStyle( el );
				var sp = document.createElement( 'div' );
				sp.className = 'lgaep-sticky__spacer';
				sp.setAttribute( 'aria-hidden', 'true' );
				sp.style.height = rr.height + 'px';
				sp.style.width = rr.width + 'px';
				sp.style.margin = cs.marginTop + ' ' + cs.marginRight + ' ' + cs.marginBottom + ' ' + cs.marginLeft;
				el.parentNode.insertBefore( sp, el );
				it.spacer = sp;
				it.stuck = true;
				cls.add( 'lgaep-sticky--fixed' );
				el.style.position = 'fixed';
				el.style.zIndex = it.c.z;
				el.style.width = rr.width + 'px';
				el.style.left = rr.left + 'px';
			} else if ( ! stuck && it.stuck ) {
				unstick( it );
			}
			if ( it.stuck ) {
				if ( it.c.where === 'top' ) {
					el.style.top = off + 'px';
				} else {
					el.style.bottom = off + 'px';
				}
				var sr = it.spacer.getBoundingClientRect();
				el.style.left = sr.left + 'px';
				el.style.width = sr.width + 'px';
			}
		}
		cls.toggle( 'lgaep-sticky--active', !! it.stuck );
		cls.toggle( 'lgaep-sticky--effects', !! it.stuck && window.pageYOffset >= it.c.fx );
	}

	function tick() {
		frame = 0;
		var dev = device();
		var vh = window.innerHeight;
		var bar = barHeight();
		items = items.filter( function ( it ) {
			return it.el.isConnected;
		} );
		items.forEach( function ( it ) {
			update( it, dev, vh, bar );
		} );
	}
	function request() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( tick );
		}
	}
	function resize() {
		items.forEach( function ( it ) {
			if ( it.spacer ) {
				unstick( it );
			}
		} );
		request();
	}

	var listening = false;
	function listen() {
		if ( listening ) {
			return;
		}
		listening = true;
		window.addEventListener( 'scroll', request, { passive: true } );
		window.addEventListener( 'resize', resize );
		window.addEventListener( 'load', request );
	}

	ext.each( 'lgaep-sticky-top', add );
	ext.each( 'lgaep-sticky-bottom', add );

	function add( el, s ) {
		var c = {
			where: s.lgaep_sticky === 'bottom' ? 'bottom' : 'top',
			offset: Math.max( 0, int( s.lgaep_sticky_offset, 0 ) ),
			fx: Math.max( 0, int( s.lgaep_sticky_effects_offset, 0 ) ),
			parent: s.lgaep_sticky_parent === 'yes',
			z: Math.max( 0, int( s.lgaep_sticky_z, 99 ) ),
			devices: Array.isArray( s.lgaep_sticky_on ) ? s.lgaep_sticky_on : [ 'desktop', 'tablet', 'mobile' ],
		};
		var it = { el: el, c: c, stuck: false, css: false, spacer: null };
		items.push( it );
		listen();
		request();
		return function () {
			unstick( it );
			items = items.filter( function ( x ) {
				return x !== it;
			} );
		};
	}
	window.LGAEP = window.LGAEP || {};
	window.LGAEP.sticky = { refresh: resize };
} )();
