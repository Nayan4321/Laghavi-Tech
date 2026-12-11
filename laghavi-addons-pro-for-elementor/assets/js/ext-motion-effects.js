/* Laghavi Addons Pro – Motion Effects. One requestAnimationFrame loop for every element on the page. No libraries. */
( function () {
	'use strict';
	var LGAE = window.LGAE || {};
	var ext = LGAE.ext;
	if ( ! ext ) {
		return;
	}
	var items = [];
	var mouse = { x: -1, y: -1, active: false };
	var frame = 0;
	var dirtyLayout = true;

	function num( v, d ) {
		if ( v && typeof v === 'object' ) {
			v = v.size;
		}
		v = parseFloat( v );
		return isNaN( v ) ? d : v;
	}
	function clamp( v, a, b ) {
		return v < a ? a : v > b ? b : v;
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
	function on( s, k ) {
		return s[ 'lgaep_mfx_' + k ] === 'yes';
	}

	/** Build the effect config of one element from its settings. */
	function config( s ) {
		var c = { scroll: s.lgaep_mfx_scroll === 'yes', mouse: s.lgaep_mfx_mouse === 'yes', fx: {} };
		var keys = c.scroll ? [ 'y', 'x', 'fade', 'blur', 'rotate', 'scale' ] : [];
		if ( c.mouse ) {
			keys = keys.concat( [ 'track', 'tilt' ] );
		}
		keys.forEach( function ( k ) {
			if ( on( s, k ) ) {
				c.fx[ k ] = { dir: s[ 'lgaep_mfx_' + k + '_dir' ] || '', v: num( s[ 'lgaep_mfx_' + k + '_speed' ], 4 ) };
			}
		} );
		var r = s.lgaep_mfx_range && s.lgaep_mfx_range.sizes ? s.lgaep_mfx_range.sizes : {};
		c.start = clamp( num( r.start, 0 ), 0, 100 );
		c.end = clamp( num( r.end, 100 ), 0, 100 );
		if ( c.end <= c.start ) {
			c.end = Math.min( 100, c.start + 1 );
		}
		c.devices = Array.isArray( s.lgaep_mfx_devices ) ? s.lgaep_mfx_devices : [ 'desktop', 'tablet', 'mobile' ];
		return c;
	}

	function reset( it ) {
		var st = it.el.style;
		st.translate = st.rotate = st.scale = st.opacity = st.filter = '';
		if ( it.fx.tilt ) {
			st.transform = '';
		}
		st.willChange = '';
	}

	/** Where the element sits in the page, measured without our own effects. */
	function measure( it ) {
		var st = it.el.style;
		var t = st.translate;
		var tr = st.transform;
		st.translate = '';
		if ( it.fx.tilt ) {
			st.transform = '';
		}
		var r = it.el.getBoundingClientRect();
		it.top = r.top + window.pageYOffset;
		it.left = r.left + window.pageXOffset;
		it.w = r.width;
		it.h = r.height;
		st.translate = t;
		if ( it.fx.tilt ) {
			st.transform = tr;
		}
	}

	function wave( mode, p ) {
		// 1 = full effect strength off (clear/sharp), 0 = full strength on.
		switch ( mode ) {
			case 'out':
				return clamp( ( 1 - p ) * 2, 0, 1 );
			case 'in-out':
				return 1 - Math.abs( p - 0.5 ) * 2;
			case 'out-in':
				return Math.abs( p - 0.5 ) * 2;
			default:
				return clamp( p * 2, 0, 1 );
		}
	}

	function apply( it, vh, vw ) {
		var fx = it.fx;
		var st = it.el.style;
		var tx = 0;
		var ty = 0;
		if ( it.c.scroll ) {
			var y = window.pageYOffset;
			var raw = ( y + vh - it.top ) / ( vh + it.h );
			var p = clamp( ( raw * 100 - it.c.start ) / ( it.c.end - it.c.start ), 0, 1 );
			if ( fx.y ) {
				ty += ( 0.5 - p ) * fx.y.v * 25 * ( fx.y.dir === 'down' ? -1 : 1 );
			}
			if ( fx.x ) {
				tx += ( p - 0.5 ) * fx.x.v * 25 * ( fx.x.dir === 'left' ? -1 : 1 );
			}
			if ( fx.rotate ) {
				st.rotate = ( ( p - 0.5 ) * fx.rotate.v * 18 * ( fx.rotate.dir === 'left' ? -1 : 1 ) ).toFixed( 2 ) + 'deg';
			}
			if ( fx.scale ) {
				var k = fx.scale.v * 0.08;
				var s = 1;
				switch ( fx.scale.dir ) {
					case 'shrink':
						s = 1 - p * k;
						break;
					case 'grow-shrink':
						s = 1 - Math.abs( p - 0.5 ) * 2 * k;
						break;
					case 'shrink-grow':
						s = 1 - ( 0.5 - Math.abs( p - 0.5 ) ) * 2 * k;
						break;
					default:
						s = 1 - ( 1 - p ) * k;
				}
				st.scale = Math.max( 0.05, s ).toFixed( 4 );
			}
			if ( fx.fade ) {
				var min = 1 - clamp( fx.fade.v, 0, 10 ) / 10;
				st.opacity = ( min + ( 1 - min ) * wave( fx.fade.dir, p ) ).toFixed( 3 );
			}
			if ( fx.blur ) {
				st.filter = 'blur(' + ( fx.blur.v * ( 1 - wave( fx.blur.dir, p ) ) ).toFixed( 2 ) + 'px)';
			}
		}
		var settle = true;
		if ( it.c.mouse && mouse.active ) {
			var sx = window.pageXOffset;
			var sy = window.pageYOffset;
			if ( fx.track ) {
				var dirT = fx.track.dir === 'direct' ? 1 : -1;
				it.mx += ( ( mouse.x / vw - 0.5 ) * fx.track.v * 30 * dirT - it.mx ) * 0.12;
				it.my += ( ( mouse.y / vh - 0.5 ) * fx.track.v * 30 * dirT - it.my ) * 0.12;
				tx += it.mx;
				ty += it.my;
			}
			if ( fx.tilt ) {
				var cx = it.left - sx + it.w / 2;
				var cy = it.top - sy + it.h / 2;
				var dirR = fx.tilt.dir === 'direct' ? -1 : 1;
				var rx = clamp( ( mouse.y - cy ) / Math.max( it.h, 1 ), -1, 1 ) * fx.tilt.v * 3 * dirR;
				var ry = clamp( ( mouse.x - cx ) / Math.max( it.w, 1 ), -1, 1 ) * -fx.tilt.v * 3 * dirR;
				it.rx += ( rx - it.rx ) * 0.12;
				it.ry += ( ry - it.ry ) * 0.12;
				st.transform = 'perspective(1000px) rotateX(' + it.rx.toFixed( 2 ) + 'deg) rotateY(' + it.ry.toFixed( 2 ) + 'deg)';
				settle = settle && Math.abs( rx - it.rx ) < 0.05 && Math.abs( ry - it.ry ) < 0.05;
			}
			if ( fx.track ) {
				settle = settle && Math.abs( ( mouse.x / vw - 0.5 ) * fx.track.v * 30 * ( fx.track.dir === 'direct' ? 1 : -1 ) - it.mx ) < 0.1;
			}
		}
		if ( fx.x || fx.y || fx.track ) {
			st.translate = tx.toFixed( 2 ) + 'px ' + ty.toFixed( 2 ) + 'px';
		}
		return settle;
	}

	function tick() {
		frame = 0;
		var vh = window.innerHeight;
		var vw = window.innerWidth;
		var dev = device();
		var again = false;
		items = items.filter( function ( it ) {
			return it.el.isConnected;
		} );
		items.forEach( function ( it ) {
			var live = it.c.devices.indexOf( dev ) !== -1;
			if ( ! live ) {
				if ( it.live ) {
					reset( it );
					it.live = false;
				}
				return;
			}
			if ( ! it.live ) {
				it.live = true;
				it.el.style.willChange = 'transform, opacity';
				dirtyLayout = true;
			}
			if ( dirtyLayout ) {
				measure( it );
			}
			if ( ! apply( it, vh, vw ) ) {
				again = true;
			}
		} );
		dirtyLayout = false;
		if ( again ) {
			request();
		}
	}
	function request() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( tick );
		}
	}
	function relayout() {
		dirtyLayout = true;
		request();
	}

	var listening = false;
	function listen() {
		if ( listening ) {
			return;
		}
		listening = true;
		window.addEventListener( 'scroll', request, { passive: true } );
		window.addEventListener( 'resize', relayout );
		window.addEventListener( 'load', relayout );
		document.addEventListener(
			'mousemove',
			function ( e ) {
				mouse.x = e.clientX;
				mouse.y = e.clientY;
				mouse.active = true;
				request();
			},
			{ passive: true }
		);
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( relayout ).observe( document.body );
		}
	}

	function add( el, s ) {
		if ( LGAE.calm && LGAE.calm() ) {
			return;
		}
		var c = config( s );
		if ( ! Object.keys( c.fx ).length ) {
			return;
		}
		var it = { el: el, c: c, fx: c.fx, mx: 0, my: 0, rx: 0, ry: 0, live: false };
		items.push( it );
		listen();
		relayout();
	}
	function remove( el ) {
		items = items.filter( function ( it ) {
			if ( it.el === el ) {
				reset( it );
				return false;
			}
			return true;
		} );
	}

	var SEL = '.lgaep-mfx-scroll-yes, .lgaep-mfx-mouse-yes';
	function run( el ) {
		if ( ! el || ! el.matches ) {
			return;
		}
		remove( el );
		if ( el.matches( SEL ) ) {
			add( el, ext.settings( el ) );
		}
	}
	ext.ready( function () {
		document.querySelectorAll( SEL ).forEach( run );
	} );
	function hook() {
		if ( window.elementorFrontend && window.elementorFrontend.hooks && ext.editing() ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
				run( $scope && $scope[ 0 ] );
			} );
		}
	}
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		hook();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', hook );
	}
	window.LGAEP = window.LGAEP || {};
	window.LGAEP.motion = { refresh: relayout };
} )();
