/* Laghavi Addons Pro – Parallax Layers. One loop for all instances. No libraries. */
( function () {
	'use strict';
	var LGAE = window.LGAE || {};
	var ext = LGAE.ext;
	if ( ! ext ) {
		return;
	}
	var all = [];
	var frame = 0;
	var mouse = { x: 0.5, y: 0.5 };

	function num( v, d ) {
		if ( v && typeof v === 'object' ) {
			v = v.size;
		}
		v = parseFloat( v );
		return isNaN( v ) ? d : v;
	}
	function device() {
		var f = window.elementorFrontend;
		var d = f && f.getCurrentDeviceMode ? f.getCurrentDeviceMode() : '';
		if ( ! d ) {
			var w = window.innerWidth;
			d = w < 768 ? 'mobile' : w < 1025 ? 'tablet' : 'desktop';
		}
		return d === 'widescreen' || d === 'laptop' ? 'desktop' : d.replace( '_extra', '' );
	}

	function layout( inst ) {
		var vh = window.innerHeight;
		var h = inst.el.offsetHeight;
		inst.layers.forEach( function ( l ) {
			var room = inst.moving ? Math.ceil( ( ( vh + h ) / 2 ) * Math.abs( l.speed ) / 100 + l.mouse * 0.4 ) : 0;
			l.node.style.top = l.node.style.bottom = -room + 'px';
			l.node.style.left = l.node.style.right = -Math.ceil( l.mouse * 0.4 ) + 'px';
		} );
	}

	function update( inst ) {
		var vh = window.innerHeight;
		var r = inst.el.getBoundingClientRect();
		var d = r.top + r.height / 2 - vh / 2;
		inst.layers.forEach( function ( l ) {
			var y = inst.moving ? -d * l.speed / 100 : 0;
			var mx = inst.moving ? ( mouse.x - 0.5 ) * l.mouse * 0.8 : 0;
			var my = inst.moving ? ( mouse.y - 0.5 ) * l.mouse * 0.8 : 0;
			l.node.style.transform = 'translate3d(' + mx.toFixed( 1 ) + 'px,' + ( y + my ).toFixed( 1 ) + 'px,0)';
		} );
	}

	function tick() {
		frame = 0;
		var dev = device();
		all = all.filter( function ( inst ) {
			return inst.el.isConnected;
		} );
		all.forEach( function ( inst ) {
			var moving = ! inst.calm && inst.devices.indexOf( dev ) !== -1;
			if ( moving !== inst.moving || inst.dirty ) {
				inst.moving = moving;
				inst.dirty = false;
				layout( inst );
			}
			if ( inst.visible || inst.dirty ) {
				update( inst );
			}
		} );
	}
	function request() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( tick );
		}
	}
	function relayout() {
		all.forEach( function ( inst ) {
			inst.dirty = true;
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
		window.addEventListener( 'resize', relayout );
		document.addEventListener(
			'mousemove',
			function ( e ) {
				mouse.x = e.clientX / window.innerWidth;
				mouse.y = e.clientY / window.innerHeight;
				request();
			},
			{ passive: true }
		);
	}

	ext.each( 'lgaep-parallax-yes', function ( el, s ) {
		var list = Array.isArray( s.lgaep_parallax_layers ) ? s.lgaep_parallax_layers : [];
		var wrap = document.createElement( 'div' );
		wrap.className = 'lgaep-parallax';
		wrap.setAttribute( 'aria-hidden', 'true' );
		var layers = [];
		list.forEach( function ( item ) {
			var url = item && item.image && item.image.url ? String( item.image.url ) : '';
			if ( ! url ) {
				return;
			}
			var node = document.createElement( 'div' );
			node.className = 'lgaep-parallax__layer';
			node.style.backgroundImage = 'url("' + url.replace( /["\\\n\r]/g, '' ) + '")';
			node.style.backgroundSize = [ 'cover', 'contain', 'auto' ].indexOf( item.size ) !== -1 ? item.size : 'cover';
			node.style.backgroundPosition = /^(left|right|center) (top|bottom|center)$/.test( item.position || '' ) ? item.position : 'center center';
			node.style.opacity = Math.max( 0, Math.min( 1, num( item.opacity, 1 ) ) );
			wrap.appendChild( node );
			layers.push( { node: node, speed: Math.max( -100, Math.min( 100, num( item.speed, 30 ) ) ), mouse: Math.max( 0, Math.min( 100, num( item.mouse, 0 ) ) ) } );
		} );
		if ( ! layers.length ) {
			return;
		}
		el.insertBefore( wrap, el.firstChild );
		var inst = {
			el: el,
			layers: layers,
			devices: Array.isArray( s.lgaep_parallax_devices ) ? s.lgaep_parallax_devices : [ 'desktop', 'tablet', 'mobile' ],
			calm: !! ( LGAE.calm && LGAE.calm() ),
			moving: null,
			dirty: true,
			visible: true,
		};
		all.push( inst );
		listen();
		var io = 'IntersectionObserver' in window ? new IntersectionObserver( function ( entries ) {
			inst.visible = entries[ entries.length - 1 ].isIntersecting;
			request();
		} ) : null;
		if ( io ) {
			io.observe( el );
		}
		var ro = 'ResizeObserver' in window ? new ResizeObserver( relayout ) : null;
		if ( ro ) {
			ro.observe( el );
		}
		request();
		return function () {
			if ( io ) {
				io.disconnect();
			}
			if ( ro ) {
				ro.disconnect();
			}
			if ( wrap.parentNode ) {
				wrap.parentNode.removeChild( wrap );
			}
			all = all.filter( function ( x ) {
				return x !== inst;
			} );
		};
	} );
} )();
