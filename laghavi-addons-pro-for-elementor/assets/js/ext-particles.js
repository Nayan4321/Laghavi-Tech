/* Laghavi Addons Pro – Particles: a small canvas engine. One loop for all instances, paused off screen. No libraries. */
( function () {
	'use strict';
	var LGAE = window.LGAE || {};
	var ext = LGAE.ext;
	if ( ! ext ) {
		return;
	}
	var all = [];
	var frame = 0;
	var TAU = Math.PI * 2;

	function num( v, d ) {
		if ( v && typeof v === 'object' ) {
			v = v.size;
		}
		v = parseFloat( v );
		return isNaN( v ) ? d : v;
	}
	function rgb( c, fallback ) {
		c = String( c || fallback );
		var m = c.match( /^#([0-9a-f]{3,8})$/i );
		if ( m ) {
			var h = m[ 1 ];
			if ( h.length < 6 ) {
				h = h.split( '' ).map( function ( x ) {
					return x + x;
				} ).join( '' );
			}
			return [ parseInt( h.substr( 0, 2 ), 16 ), parseInt( h.substr( 2, 2 ), 16 ), parseInt( h.substr( 4, 2 ), 16 ) ];
		}
		m = c.match( /rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i );
		return m ? [ +m[ 1 ], +m[ 2 ], +m[ 3 ] ] : rgb( fallback, '#ffffff' );
	}
	function rgba( c, a ) {
		return 'rgba(' + c[ 0 ] + ',' + c[ 1 ] + ',' + c[ 2 ] + ',' + a.toFixed( 3 ) + ')';
	}

	function seed( p, inst, anywhere ) {
		var c = inst.c;
		var sp = c.speed;
		p.x = Math.random() * inst.w;
		p.y = anywhere ? Math.random() * inst.h : 0;
		p.r = c.size * ( 0.4 + Math.random() * 0.8 );
		p.a = 0.4 + Math.random() * 0.6;
		p.t = Math.random() * TAU;
		switch ( c.preset ) {
			case 'snow':
				p.y = anywhere ? p.y : -p.r * 2;
				p.vx = ( Math.random() - 0.5 ) * 0.3 * sp;
				p.vy = ( 0.4 + Math.random() * 0.8 ) * sp;
				break;
			case 'bubbles':
				p.r = c.size * ( 1 + Math.random() * 3 );
				p.y = anywhere ? p.y : inst.h + p.r * 2;
				p.vx = ( Math.random() - 0.5 ) * 0.2 * sp;
				p.vy = -( 0.3 + Math.random() * 0.7 ) * sp;
				break;
			case 'stars':
				p.vx = ( Math.random() - 0.5 ) * 0.05 * sp;
				p.vy = ( Math.random() - 0.5 ) * 0.05 * sp;
				break;
			default:
				var ang = Math.random() * TAU;
				var v = ( 0.2 + Math.random() * 0.6 ) * sp;
				p.vx = Math.cos( ang ) * v;
				p.vy = Math.sin( ang ) * v;
		}
		return p;
	}

	function size( inst ) {
		var r = inst.el.getBoundingClientRect();
		var dpr = Math.min( window.devicePixelRatio || 1, 2 );
		var w = Math.max( 1, Math.round( r.width ) );
		var h = Math.max( 1, Math.round( r.height ) );
		if ( w === inst.w && h === inst.h && dpr === inst.dpr ) {
			return;
		}
		inst.w = w;
		inst.h = h;
		inst.dpr = dpr;
		inst.cv.width = w * dpr;
		inst.cv.height = h * dpr;
		inst.ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
		var want = Math.round( inst.c.count * ( w < 768 ? 0.5 : 1 ) * Math.min( 1, ( w * h ) / ( 1200 * 600 ) + 0.35 ) );
		while ( inst.parts.length < want ) {
			inst.parts.push( seed( {}, inst, true ) );
		}
		inst.parts.length = want;
		inst.parts.forEach( function ( p ) {
			if ( p.x > w || p.y > h ) {
				seed( p, inst, true );
			}
		} );
		draw( inst, 0 );
	}

	function step( inst, p, dt ) {
		var c = inst.c;
		var m = inst.mouse;
		if ( m && c.mouse !== 'none' ) {
			var dx = p.x - m.x;
			var dy = p.y - m.y;
			var d2 = dx * dx + dy * dy;
			if ( d2 < 12000 && d2 > 1 ) {
				var f = ( 1 - d2 / 12000 ) * 1.6 * ( c.mouse === 'attract' ? -1 : 1 );
				var d = Math.sqrt( d2 );
				p.x += ( dx / d ) * f * dt;
				p.y += ( dy / d ) * f * dt;
			}
		}
		p.t += 0.03 * dt;
		p.x += ( p.vx + ( c.preset === 'snow' ? Math.sin( p.t ) * 0.3 : 0 ) ) * dt;
		p.y += p.vy * dt;
		var w = inst.w;
		var h = inst.h;
		if ( c.preset === 'snow' ) {
			if ( p.y > h + p.r * 2 ) {
				seed( p, inst, false );
			}
		} else if ( c.preset === 'bubbles' ) {
			if ( p.y < -p.r * 2 ) {
				seed( p, inst, false );
			}
		}
		if ( p.x < -20 ) {
			p.x = w + 20;
		} else if ( p.x > w + 20 ) {
			p.x = -20;
		}
		if ( c.preset !== 'snow' && c.preset !== 'bubbles' ) {
			if ( p.y < -20 ) {
				p.y = h + 20;
			} else if ( p.y > h + 20 ) {
				p.y = -20;
			}
		}
	}

	function draw( inst, dt ) {
		var ctx = inst.ctx;
		var c = inst.c;
		var parts = inst.parts;
		ctx.clearRect( 0, 0, inst.w, inst.h );
		var i;
		var p;
		if ( dt ) {
			for ( i = 0; i < parts.length; i++ ) {
				step( inst, parts[ i ], dt );
			}
		}
		if ( c.preset === 'links' ) {
			var max = Math.max( 80, Math.min( 160, inst.w / 8 ) );
			var max2 = max * max;
			ctx.lineWidth = 1;
			for ( i = 0; i < parts.length; i++ ) {
				for ( var j = i + 1; j < parts.length; j++ ) {
					var dx = parts[ i ].x - parts[ j ].x;
					var dy = parts[ i ].y - parts[ j ].y;
					var d2 = dx * dx + dy * dy;
					if ( d2 < max2 ) {
						ctx.strokeStyle = rgba( c.line, ( 1 - d2 / max2 ) * c.opacity * 0.6 );
						ctx.beginPath();
						ctx.moveTo( parts[ i ].x, parts[ i ].y );
						ctx.lineTo( parts[ j ].x, parts[ j ].y );
						ctx.stroke();
					}
				}
			}
		}
		for ( i = 0; i < parts.length; i++ ) {
			p = parts[ i ];
			var a = c.opacity * p.a;
			if ( c.preset === 'stars' ) {
				a = c.opacity * ( 0.35 + 0.65 * Math.abs( Math.sin( p.t ) ) );
			}
			ctx.beginPath();
			ctx.arc( p.x, p.y, p.r, 0, TAU );
			if ( c.preset === 'bubbles' ) {
				ctx.fillStyle = rgba( c.color, a * 0.25 );
				ctx.fill();
				ctx.strokeStyle = rgba( c.color, a * 0.8 );
				ctx.lineWidth = 1;
				ctx.stroke();
			} else {
				ctx.fillStyle = rgba( c.color, a );
				ctx.fill();
			}
		}
	}

	var last = 0;
	function loop( now ) {
		frame = 0;
		var dt = last ? Math.min( 3, ( now - last ) / 16.67 ) : 1;
		last = now;
		var any = false;
		all = all.filter( function ( inst ) {
			return inst.el.isConnected;
		} );
		all.forEach( function ( inst ) {
			if ( inst.visible && ! inst.still ) {
				draw( inst, dt );
				any = true;
			}
		} );
		if ( any ) {
			frame = window.requestAnimationFrame( loop );
		} else {
			last = 0;
		}
	}
	function run() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( loop );
		}
	}

	ext.each( 'lgaep-particles-yes', function ( el, s ) {
		var phone = window.innerWidth < 768;
		if ( phone && s.lgaep_particles_mobile === '' ) {
			return;
		}
		var cv = document.createElement( 'canvas' );
		cv.className = 'lgaep-particles';
		cv.setAttribute( 'aria-hidden', 'true' );
		var ctx = cv.getContext && cv.getContext( '2d' );
		if ( ! ctx ) {
			return;
		}
		el.insertBefore( cv, el.firstChild );
		var color = rgb( s.lgaep_particles_color, '#ffffff' );
		var inst = {
			el: el,
			cv: cv,
			ctx: ctx,
			parts: [],
			w: 0,
			h: 0,
			dpr: 0,
			visible: false,
			still: !! ( LGAE.calm && LGAE.calm() ),
			mouse: null,
			c: {
				preset: s.lgaep_particles_preset || 'links',
				color: color,
				line: s.lgaep_particles_line ? rgb( s.lgaep_particles_line, '#ffffff' ) : color,
				count: Math.max( 1, Math.min( 400, num( s.lgaep_particles_count, 80 ) ) ),
				size: Math.max( 0.5, num( s.lgaep_particles_size, 3 ) ),
				speed: Math.max( 0, num( s.lgaep_particles_speed, 1 ) ),
				opacity: Math.max( 0.05, Math.min( 1, num( s.lgaep_particles_opacity, 0.8 ) ) ),
				mouse: s.lgaep_particles_mouse || 'repel',
			},
		};
		all.push( inst );
		size( inst );
		var ro = 'ResizeObserver' in window ? new ResizeObserver( function () {
			size( inst );
		} ) : null;
		if ( ro ) {
			ro.observe( el );
		}
		var io = 'IntersectionObserver' in window ? new IntersectionObserver( function ( entries ) {
			inst.visible = entries[ entries.length - 1 ].isIntersecting;
			if ( inst.visible ) {
				run();
			}
		} ) : null;
		if ( io ) {
			io.observe( el );
		} else {
			inst.visible = true;
			run();
		}
		function move( e ) {
			var r = el.getBoundingClientRect();
			inst.mouse = { x: e.clientX - r.left, y: e.clientY - r.top };
		}
		function leave() {
			inst.mouse = null;
		}
		el.addEventListener( 'mousemove', move );
		el.addEventListener( 'mouseleave', leave );
		return function () {
			if ( ro ) {
				ro.disconnect();
			}
			if ( io ) {
				io.disconnect();
			}
			el.removeEventListener( 'mousemove', move );
			el.removeEventListener( 'mouseleave', leave );
			if ( cv.parentNode ) {
				cv.parentNode.removeChild( cv );
			}
			all = all.filter( function ( x ) {
				return x !== inst;
			} );
		};
	} );
} )();
