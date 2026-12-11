/* Chart: a small SVG chart renderer (bar, horizontal bar, line, area, pie, doughnut, radar) with legend, tooltips,
   keyboard reading and an animation when the chart scrolls into view. The data table in the page is the fallback. */
LGAE.ready( 'fancy-chart', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-chart' );
	if ( ! root ) {
		return;
	}
	var o = LGAE.data( root, 'lgaep', null );
	var canvas = root.querySelector( '.lgaep-chart__canvas' );
	if ( ! o || ! canvas || ! o.labels || ! o.series || ! o.series.length || ! document.createElementNS ) {
		return;
	}
	var NS = 'http://www.w3.org/2000/svg';
	var type = o.type;
	var single = 'pie' === type || 'doughnut' === type;
	var hidden = {};
	var cur = -1;
	var pending = !! o.anim && ! LGAE.calm();
	var svg = null;
	var hits = [];
	var lastW = 0;
	var i18n = o.i18n || {};
	var uid = 'lgaep-ch-' + Math.random().toString( 36 ).slice( 2, 8 );

	root.classList.add( 'is-js' );
	canvas.removeAttribute( 'aria-hidden' );

	/* ---------- helpers ---------- */
	function mk( tag, attrs, parent ) {
		var e = document.createElementNS( NS, tag );
		for ( var k in attrs ) {
			if ( Object.prototype.hasOwnProperty.call( attrs, k ) ) {
				e.setAttribute( k, attrs[ k ] );
			}
		}
		if ( parent ) {
			parent.appendChild( e );
		}
		return e;
	}
	function text( parent, x, y, s, attrs ) {
		var t = mk( 'text', Object.assign( { x: x, y: y }, attrs || {} ), parent );
		t.textContent = s;
		return t;
	}
	function num( v ) {
		return 'number' === typeof v && isFinite( v );
	}
	function fmt( v ) {
		if ( ! num( v ) ) {
			return '–';
		}
		var d = Math.round( v ) === v ? 0 : 2;
		return ( o.pre || '' ) + v.toLocaleString( undefined, { maximumFractionDigits: d } ) + ( o.suf || '' );
	}
	function short( v ) {
		var a = Math.abs( v );
		var s = a >= 1e9 ? ( v / 1e9 ) + 'B' : a >= 1e6 ? ( v / 1e6 ) + 'M' : a >= 1e4 ? ( v / 1e3 ) + 'k' : String( Math.round( v * 100 ) / 100 );
		return ( o.pre || '' ) + s.replace( /(\.\d)\d+/, '$1' ) + ( o.suf || '' );
	}
	function niceNum( r, round ) {
		if ( r <= 0 ) {
			return 1;
		}
		var e = Math.floor( Math.log( r ) / Math.LN10 );
		var f = r / Math.pow( 10, e );
		var nf;
		if ( round ) {
			nf = f < 1.5 ? 1 : f < 3 ? 2 : f < 7 ? 5 : 10;
		} else {
			nf = f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10;
		}
		return nf * Math.pow( 10, e );
	}
	function scale( min, max, count ) {
		if ( min === max ) {
			max = min + 1;
		}
		var step = niceNum( niceNum( max - min, false ) / ( count - 1 ), true );
		return { min: Math.floor( min / step ) * step, max: Math.ceil( max / step ) * step, step: step };
	}
	function fs() {
		var v = parseFloat( window.getComputedStyle( root ).getPropertyValue( '--lgaep-ch-fs' ) );
		return v > 6 ? v : 12;
	}
	function height() {
		var w = window.innerWidth;
		if ( w < 768 && o.hm ) {
			return o.hm;
		}
		if ( w < 1025 && o.ht ) {
			return o.ht;
		}
		return o.h || 360;
	}
	function visible() {
		var out = [];
		o.series.forEach( function ( s, k ) {
			if ( ! hidden[ k ] ) {
				out.push( { s: s, k: k } );
			}
		} );
		return out;
	}
	function sliceColor( i ) {
		var p = o.palette && o.palette.length ? o.palette : [ '#5B3DF5' ];
		return p[ i % p.length ];
	}
	function smoothPath( pts ) {
		if ( pts.length < 3 || ! o.smooth ) {
			return pts.map( function ( p, i ) {
				return ( i ? 'L' : 'M' ) + p[ 0 ].toFixed( 1 ) + ' ' + p[ 1 ].toFixed( 1 );
			} ).join( '' );
		}
		var d = 'M' + pts[ 0 ][ 0 ].toFixed( 1 ) + ' ' + pts[ 0 ][ 1 ].toFixed( 1 );
		for ( var i = 0; i < pts.length - 1; i++ ) {
			var p0 = pts[ i - 1 ] || pts[ i ];
			var p1 = pts[ i ];
			var p2 = pts[ i + 1 ];
			var p3 = pts[ i + 2 ] || p2;
			var c1x = p1[ 0 ] + ( p2[ 0 ] - p0[ 0 ] ) / 6;
			var c1y = p1[ 1 ] + ( p2[ 1 ] - p0[ 1 ] ) / 6;
			var c2x = p2[ 0 ] - ( p3[ 0 ] - p1[ 0 ] ) / 6;
			var c2y = p2[ 1 ] - ( p3[ 1 ] - p1[ 1 ] ) / 6;
			d += 'C' + [ c1x, c1y, c2x, c2y, p2[ 0 ], p2[ 1 ] ].map( function ( n ) {
				return n.toFixed( 1 );
			} ).join( ' ' );
		}
		return d;
	}
	function arc( cx, cy, r, r0, a0, a1 ) {
		if ( a1 - a0 >= Math.PI * 2 - 1e-6 ) {
			a1 = a0 + Math.PI * 2 - 1e-4;
		}
		var large = a1 - a0 > Math.PI ? 1 : 0;
		var p = function ( rad, a ) {
			return ( cx + rad * Math.cos( a ) ).toFixed( 2 ) + ' ' + ( cy + rad * Math.sin( a ) ).toFixed( 2 );
		};
		var d = 'M' + p( r, a0 ) + 'A' + r + ' ' + r + ' 0 ' + large + ' 1 ' + p( r, a1 );
		if ( r0 > 0 ) {
			d += 'L' + p( r0, a1 ) + 'A' + r0 + ' ' + r0 + ' 0 ' + large + ' 0 ' + p( r0, a0 ) + 'Z';
		} else {
			d += 'L' + cx + ' ' + cy + 'Z';
		}
		return d;
	}
	function delay( node, i ) {
		node.style.transitionDelay = Math.min( i * 45, 600 ) + 'ms';
	}

	/* ---------- legend, tooltip, live region ---------- */
	var legend = null;
	if ( 'none' !== o.legend ) {
		legend = document.createElement( 'div' );
		legend.className = 'lgaep-chart__legend';
		var names = single ? o.labels : o.series.map( function ( s ) {
			return s.name;
		} );
		names.forEach( function ( name, k ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'lgaep-chart__key';
			b.setAttribute( 'aria-pressed', 'true' );
			var sw = document.createElement( 'span' );
			sw.className = 'lgaep-chart__swatch';
			sw.style.background = single ? sliceColor( k ) : o.series[ k ].color;
			b.appendChild( sw );
			b.appendChild( document.createTextNode( name || '–' ) );
			b.addEventListener( 'click', function () {
				var on = ! hidden[ k ];
				var count = names.length - Object.keys( hidden ).filter( function ( h ) {
					return hidden[ h ];
				} ).length;
				if ( on && count <= 1 ) {
					return;
				}
				hidden[ k ] = on;
				b.setAttribute( 'aria-pressed', on ? 'false' : 'true' );
				draw();
			} );
			legend.appendChild( b );
		} );
		if ( 'bottom' === o.legend ) {
			canvas.parentNode.insertBefore( legend, canvas.nextSibling );
		} else {
			canvas.parentNode.insertBefore( legend, canvas );
		}
	}
	var tip = document.createElement( 'div' );
	tip.className = 'lgaep-chart__tip';
	tip.hidden = true;
	canvas.appendChild( tip );
	var live = document.createElement( 'div' );
	live.className = 'lgae-sr-only';
	live.setAttribute( 'aria-live', 'polite' );
	root.appendChild( live );

	function rowsFor( i ) {
		if ( single ) {
			var s0 = o.series[ 0 ];
			var tot = 0;
			o.labels.forEach( function ( l, k ) {
				if ( ! hidden[ k ] && num( s0.values[ k ] ) ) {
					tot += Math.max( 0, s0.values[ k ] );
				}
			} );
			var v = s0.values[ i ];
			var pct = tot && num( v ) ? Math.round( ( Math.max( 0, v ) / tot ) * 1000 ) / 10 : 0;
			return { title: o.labels[ i ], rows: [ { c: sliceColor( i ), n: s0.name, v: fmt( v ) + ' (' + pct + '%)' } ] };
		}
		return {
			title: o.labels[ i ],
			rows: visible().map( function ( x ) {
				return { c: x.s.color, n: x.s.name, v: fmt( x.s.values[ i ] ) };
			} ),
		};
	}
	function showTip( i, x, y ) {
		var info = rowsFor( i );
		tip.textContent = '';
		var t = document.createElement( 'strong' );
		t.textContent = info.title;
		tip.appendChild( t );
		var spoken = [ info.title ];
		info.rows.forEach( function ( r ) {
			var row = document.createElement( 'span' );
			row.className = 'lgaep-chart__tip-row';
			var sw = document.createElement( 'i' );
			sw.style.background = r.c;
			row.appendChild( sw );
			row.appendChild( document.createTextNode( ( r.n ? r.n + ': ' : '' ) + r.v ) );
			tip.appendChild( row );
			spoken.push( ( r.n ? r.n + ' ' : '' ) + r.v );
		} );
		tip.hidden = false;
		var cw = canvas.clientWidth;
		var tw = tip.offsetWidth;
		var th = tip.offsetHeight;
		var left = Math.max( 4, Math.min( cw - tw - 4, x - tw / 2 ) );
		var top = y - th - 12;
		if ( top < 4 ) {
			top = y + 16;
		}
		tip.style.left = left + 'px';
		tip.style.top = top + 'px';
		hits.forEach( function ( h ) {
			h.el.classList.toggle( 'is-hover', h.i === i );
		} );
		svg.classList.add( 'has-hover' );
		return spoken.join( ', ' );
	}
	function hideTip() {
		tip.hidden = true;
		if ( svg ) {
			svg.classList.remove( 'has-hover' );
		}
		hits.forEach( function ( h ) {
			h.el.classList.remove( 'is-hover' );
		} );
	}
	function addHit( node, i, ax, ay ) {
		node.classList.add( 'lgaep-chart__hit' );
		hits.push( { el: node, i: i, x: ax, y: ay } );
		node.addEventListener( 'pointermove', function ( e ) {
			var r = canvas.getBoundingClientRect();
			showTip( i, e.clientX - r.left, e.clientY - r.top );
		} );
		node.addEventListener( 'pointerleave', hideTip );
	}

	/* ---------- cartesian charts ---------- */
	function cartesian( W, H ) {
		var horiz = 'hbar' === type;
		var bars = 'bar' === type || horiz;
		var vis = visible();
		var n = o.labels.length;
		var f = fs();
		var lo = 0;
		var hi = 0;
		for ( var i = 0; i < n; i++ ) {
			var pos = 0;
			var neg = 0;
			vis.forEach( function ( x ) {
				var v = x.s.values[ i ];
				if ( ! num( v ) ) {
					return;
				}
				if ( bars && o.stacked ) {
					if ( v >= 0 ) {
						pos += v;
					} else {
						neg += v;
					}
				} else {
					hi = Math.max( hi, v );
					lo = Math.min( lo, v );
				}
			} );
			if ( bars && o.stacked ) {
				hi = Math.max( hi, pos );
				lo = Math.min( lo, neg );
			}
		}
		var sc = scale( lo, hi, 5 );
		var ticks = [];
		for ( var t = sc.min; t <= sc.max + sc.step / 2; t += sc.step ) {
			ticks.push( Math.round( t * 1e6 ) / 1e6 );
		}
		var tickW = Math.max.apply( null, ticks.map( function ( v ) {
			return short( v ).length;
		} ) ) * f * 0.62;
		var labW = Math.max.apply( null, o.labels.map( function ( l ) {
			return String( l ).length;
		} ) ) * f * 0.6;
		var m = horiz ?
			{ l: Math.min( W * 0.4, labW + 14 ), r: 16, t: 8, b: f * 2 + 6 } :
			{ l: tickW + 12, r: 12, t: 10 + ( o.vals ? f + 4 : 0 ), b: f * 2 + 8 };
		var pw = Math.max( 10, W - m.l - m.r );
		var ph = Math.max( 10, H - m.t - m.b );
		var span = sc.max - sc.min || 1;
		var val = horiz ?
			function ( v ) {
				return m.l + ( ( v - sc.min ) / span ) * pw;
			} :
			function ( v ) {
				return m.t + ph - ( ( v - sc.min ) / span ) * ph;
			};
		var band = ( horiz ? ph : pw ) / n;
		var cat = function ( k ) {
			return ( horiz ? m.t : m.l ) + band * ( k + 0.5 );
		};
		var g = mk( 'g', { class: 'lgaep-chart__axes' }, svg );
		ticks.forEach( function ( tv ) {
			var p = val( tv );
			if ( o.grid || 0 === tv ) {
				mk( 'line', horiz ?
					{ x1: p, x2: p, y1: m.t, y2: m.t + ph, class: 0 === tv ? 'lgaep-chart__zero' : 'lgaep-chart__grid' } :
					{ x1: m.l, x2: m.l + pw, y1: p, y2: p, class: 0 === tv ? 'lgaep-chart__zero' : 'lgaep-chart__grid' }, g );
			}
			if ( horiz ) {
				text( g, p, m.t + ph + f + 6, short( tv ), { 'text-anchor': 'middle' } );
			} else {
				text( g, m.l - 8, p + f * 0.35, short( tv ), { 'text-anchor': 'end' } );
			}
		} );
		/* category labels, skipping some when crowded */
		var each = horiz ? Math.max( 1, Math.ceil( ( f + 4 ) / band ) ) : Math.max( 1, Math.ceil( Math.min( labW + 8, 140 ) / band ) );
		o.labels.forEach( function ( l, k ) {
			if ( k % each ) {
				return;
			}
			var s = String( l );
			var maxChars = horiz ? Math.floor( ( m.l - 10 ) / ( f * 0.6 ) ) : Math.floor( ( band * each - 4 ) / ( f * 0.6 ) );
			if ( s.length > maxChars && maxChars > 3 ) {
				s = s.slice( 0, maxChars - 1 ) + '…';
			}
			if ( horiz ) {
				text( g, m.l - 8, cat( k ) + f * 0.35, s, { 'text-anchor': 'end' } );
			} else {
				text( g, cat( k ), m.t + ph + f + 8, s, { 'text-anchor': 'middle' } );
			}
		} );
		/* hover bands */
		var hg = mk( 'g', { class: 'lgaep-chart__hits' }, svg );
		for ( var h = 0; h < n; h++ ) {
			var hr = mk( 'rect', horiz ?
				{ x: m.l, y: m.t + band * h, width: pw, height: band } :
				{ x: m.l + band * h, y: m.t, width: band, height: ph }, hg );
			addHit( hr, h, horiz ? m.l + pw / 2 : cat( h ), horiz ? cat( h ) : m.t + 10 );
		}
		var dg = mk( 'g', { class: 'lgaep-chart__data' }, svg );
		var zero = val( Math.max( sc.min, Math.min( 0, sc.max ) ) );
		if ( bars ) {
			var groupW = band * 0.72;
			var count = o.stacked ? 1 : vis.length;
			var bw = Math.max( 1, groupW / count );
			var gap = count > 1 ? Math.min( 3, bw * 0.15 ) : 0;
			for ( var c = 0; c < n; c++ ) {
				var accP = 0;
				var accN = 0;
				vis.forEach( function ( x, j ) {
					var v = x.s.values[ c ];
					if ( ! num( v ) ) {
						return;
					}
					var from = 0;
					if ( o.stacked ) {
						from = v >= 0 ? accP : accN;
						if ( v >= 0 ) {
							accP += v;
						} else {
							accN += v;
						}
					}
					var a = val( from );
					var b = val( from + v );
					var start = cat( c ) - groupW / 2 + ( o.stacked ? 0 : j * bw );
					var r = horiz ?
						mk( 'rect', { x: Math.min( a, b ), y: start + gap / 2, width: Math.max( 1, Math.abs( b - a ) ), height: Math.max( 1, bw - gap ), rx: Math.min( 4, bw / 4 ), fill: x.s.color }, dg ) :
						mk( 'rect', { x: start + gap / 2, y: Math.min( a, b ), width: Math.max( 1, bw - gap ), height: Math.max( 1, Math.abs( b - a ) ), rx: Math.min( 4, bw / 4 ), fill: x.s.color }, dg );
					r.setAttribute( 'class', 'lgaep-chart__bar ' + ( v < 0 ? 'is-neg' : 'is-pos' ) );
					delay( r, c );
					if ( o.vals && ! o.stacked ) {
						if ( horiz ) {
							text( dg, b + ( v < 0 ? -6 : 6 ), start + bw / 2 + f * 0.35, fmt( v ), { 'text-anchor': v < 0 ? 'end' : 'start', class: 'lgaep-chart__val' } );
						} else {
							text( dg, start + bw / 2, b + ( v < 0 ? f + 4 : -6 ), fmt( v ), { 'text-anchor': 'middle', class: 'lgaep-chart__val' } );
						}
					}
				} );
			}
		} else {
			vis.forEach( function ( x, j ) {
				var segs = [];
				var curSeg = [];
				x.s.values.slice( 0, n ).forEach( function ( v, k ) {
					if ( num( v ) ) {
						curSeg.push( [ cat( k ), val( v ), v ] );
					} else if ( curSeg.length ) {
						segs.push( curSeg );
						curSeg = [];
					}
				} );
				if ( curSeg.length ) {
					segs.push( curSeg );
				}
				segs.forEach( function ( pts ) {
					var d = smoothPath( pts );
					if ( 'area' === type ) {
						var ar = mk( 'path', { d: d + 'L' + pts[ pts.length - 1 ][ 0 ].toFixed( 1 ) + ' ' + zero + 'L' + pts[ 0 ][ 0 ].toFixed( 1 ) + ' ' + zero + 'Z', fill: x.s.color, class: 'lgaep-chart__area' }, dg );
						delay( ar, j * 3 );
					}
					var ln = mk( 'path', { d: d, stroke: x.s.color, class: 'lgaep-chart__line', pathLength: '1' }, dg );
					delay( ln, j * 3 );
					pts.forEach( function ( p, k ) {
						var dot = mk( 'circle', { cx: p[ 0 ], cy: p[ 1 ], r: 4, stroke: x.s.color, class: 'lgaep-chart__dot' }, dg );
						delay( dot, k + 6 );
						if ( o.vals ) {
							text( dg, p[ 0 ], p[ 1 ] - 10, fmt( p[ 2 ] ), { 'text-anchor': 'middle', class: 'lgaep-chart__val' } );
						}
					} );
				} );
			} );
		}
		/* hit layer goes on top so the pointer always finds a band */
		svg.appendChild( hg );
	}

	/* ---------- pie and doughnut ---------- */
	function pie( W, H ) {
		var s0 = o.series[ 0 ];
		var f = fs();
		var cx = W / 2;
		var cy = H / 2;
		var r = Math.max( 20, Math.min( W, H ) / 2 - 8 );
		var r0 = 'doughnut' === type ? r * 0.6 : 0;
		var total = 0;
		o.labels.forEach( function ( l, k ) {
			if ( ! hidden[ k ] && num( s0.values[ k ] ) ) {
				total += Math.max( 0, s0.values[ k ] );
			}
		} );
		var g = mk( 'g', { class: 'lgaep-chart__data' }, svg );
		g.style.transformOrigin = cx + 'px ' + cy + 'px';
		var a = -Math.PI / 2;
		o.labels.forEach( function ( l, k ) {
			var v = s0.values[ k ];
			if ( hidden[ k ] || ! num( v ) || v <= 0 || ! total ) {
				return;
			}
			var sweep = ( v / total ) * Math.PI * 2;
			var p = mk( 'path', { d: arc( cx, cy, r, r0, a, a + sweep ), fill: sliceColor( k ), class: 'lgaep-chart__slice' }, g );
			var mid = a + sweep / 2;
			p.style.setProperty( '--lgaep-ch-dx', ( Math.cos( mid ) * 6 ).toFixed( 1 ) + 'px' );
			p.style.setProperty( '--lgaep-ch-dy', ( Math.sin( mid ) * 6 ).toFixed( 1 ) + 'px' );
			delay( p, k );
			addHit( p, k, cx + Math.cos( mid ) * ( r + r0 ) / 2, cy + Math.sin( mid ) * ( r + r0 ) / 2 );
			if ( ( o.vals || r0 ) && sweep > 0.3 ) {
				var lr = r0 ? ( r + r0 ) / 2 : r * 0.62;
				text( g, cx + Math.cos( mid ) * lr, cy + Math.sin( mid ) * lr + f * 0.35, Math.round( ( v / total ) * 100 ) + '%', { 'text-anchor': 'middle', class: 'lgaep-chart__pct' } );
			}
			a += sweep;
		} );
		if ( r0 ) {
			text( svg, cx, cy - f * 0.2, fmt( total ), { 'text-anchor': 'middle', class: 'lgaep-chart__total' } );
			text( svg, cx, cy + f * 1.3, i18n.total || 'Total', { 'text-anchor': 'middle', class: 'lgaep-chart__total-label' } );
		}
	}

	/* ---------- radar ---------- */
	function radar( W, H ) {
		var vis = visible();
		var n = o.labels.length;
		var f = fs();
		var cx = W / 2;
		var cy = H / 2;
		var labW = Math.min( 110, Math.max.apply( null, o.labels.map( function ( l ) {
			return String( l ).length;
		} ) ) * f * 0.6 );
		var r = Math.max( 30, Math.min( W / 2 - labW - 10, H / 2 - f * 2 ) );
		var hi = 0;
		vis.forEach( function ( x ) {
			x.s.values.forEach( function ( v ) {
				if ( num( v ) ) {
					hi = Math.max( hi, v );
				}
			} );
		} );
		var sc = scale( 0, hi, 5 );
		var ang = function ( k ) {
			return -Math.PI / 2 + ( k / n ) * Math.PI * 2;
		};
		var pt = function ( k, v ) {
			var rr = ( Math.max( 0, v ) / ( sc.max || 1 ) ) * r;
			return [ cx + Math.cos( ang( k ) ) * rr, cy + Math.sin( ang( k ) ) * rr ];
		};
		var g = mk( 'g', { class: 'lgaep-chart__axes' }, svg );
		for ( var t = sc.step; t <= sc.max + sc.step / 2; t += sc.step ) {
			var ring = [];
			for ( var k = 0; k < n; k++ ) {
				ring.push( pt( k, t ).map( function ( q ) {
					return q.toFixed( 1 );
				} ).join( ',' ) );
			}
			if ( o.grid ) {
				mk( 'polygon', { points: ring.join( ' ' ), class: 'lgaep-chart__grid' }, g );
			}
			if ( t < sc.max - sc.step / 2 ) {
				text( g, cx + 4, cy - ( t / sc.max ) * r - 3, short( t ), { class: 'lgaep-chart__ring-label' } );
			}
		}
		var hg = mk( 'g', { class: 'lgaep-chart__hits' } );
		for ( var a = 0; a < n; a++ ) {
			var end = pt( a, sc.max );
			mk( 'line', { x1: cx, y1: cy, x2: end[ 0 ], y2: end[ 1 ], class: 'lgaep-chart__grid' }, g );
			var lx = cx + Math.cos( ang( a ) ) * ( r + 10 );
			var ly = cy + Math.sin( ang( a ) ) * ( r + 10 );
			var cos = Math.cos( ang( a ) );
			text( g, lx, ly + f * 0.35 + ( Math.sin( ang( a ) ) > 0.9 ? f * 0.5 : Math.sin( ang( a ) ) < -0.9 ? -f * 0.3 : 0 ), String( o.labels[ a ] ), { 'text-anchor': cos > 0.25 ? 'start' : cos < -0.25 ? 'end' : 'middle' } );
			var half = Math.PI / n;
			var wedge = mk( 'path', { d: arc( cx, cy, r + 6, 0, ang( a ) - half, ang( a ) + half ) }, hg );
			addHit( wedge, a, end[ 0 ], end[ 1 ] );
		}
		var dg = mk( 'g', { class: 'lgaep-chart__data' }, svg );
		dg.style.transformOrigin = cx + 'px ' + cy + 'px';
		vis.forEach( function ( x, j ) {
			var pts = [];
			for ( var k = 0; k < n; k++ ) {
				pts.push( pt( k, num( x.s.values[ k ] ) ? x.s.values[ k ] : 0 ) );
			}
			var poly = mk( 'polygon', { points: pts.map( function ( p ) {
				return p[ 0 ].toFixed( 1 ) + ',' + p[ 1 ].toFixed( 1 );
			} ).join( ' ' ), fill: x.s.color, stroke: x.s.color, class: 'lgaep-chart__radar' }, dg );
			delay( poly, j * 3 );
			pts.forEach( function ( p ) {
				mk( 'circle', { cx: p[ 0 ], cy: p[ 1 ], r: 3.5, stroke: x.s.color, class: 'lgaep-chart__dot' }, dg );
			} );
		} );
		svg.appendChild( hg );
	}

	/* ---------- draw ---------- */
	function draw() {
		var W = Math.max( 200, canvas.clientWidth || 600 );
		var H = height();
		if ( single || 'radar' === type ) {
			H = Math.min( H, Math.max( 220, W ) );
		}
		lastW = canvas.clientWidth;
		hits = [];
		if ( svg ) {
			svg.parentNode.removeChild( svg );
		}
		var title = root.querySelector( '.lgaep-chart__title' );
		svg = mk( 'svg', { viewBox: '0 0 ' + W + ' ' + H, width: '100%', height: H, role: 'img', tabindex: '0', class: 'lgaep-chart__svg' + ( pending ? ' is-pre' : '' ), 'font-size': fs() } );
		var lab = [];
		if ( title && title.id ) {
			lab.push( title.id );
		}
		var desc = root.querySelector( '.lgaep-chart__desc' );
		if ( desc && desc.id ) {
			lab.push( desc.id );
		}
		var hint = document.createElementNS( NS, 'desc' );
		hint.setAttribute( 'id', uid + '-k' );
		hint.textContent = i18n.keys || '';
		svg.appendChild( hint );
		if ( lab.length ) {
			svg.setAttribute( 'aria-labelledby', lab.join( ' ' ) );
		} else {
			svg.setAttribute( 'aria-label', i18n.chart || 'Chart' );
		}
		svg.setAttribute( 'aria-describedby', uid + '-k' );
		canvas.insertBefore( svg, tip );
		canvas.style.height = H + 'px';
		if ( single ) {
			pie( W, H );
		} else if ( 'radar' === type ) {
			radar( W, H );
		} else {
			cartesian( W, H );
		}
		svg.addEventListener( 'keydown', keys );
		svg.addEventListener( 'focus', function () {
			if ( cur < 0 ) {
				move( 0 );
			} else {
				move( cur );
			}
		} );
		svg.addEventListener( 'blur', hideTip );
		hideTip();
	}
	function indexes() {
		var out = [];
		hits.forEach( function ( h ) {
			if ( -1 === out.indexOf( h.i ) ) {
				out.push( h.i );
			}
		} );
		return out;
	}
	function move( i ) {
		var list = indexes();
		if ( ! list.length ) {
			return;
		}
		if ( -1 === list.indexOf( i ) ) {
			i = list[ 0 ];
		}
		cur = i;
		var h = hits.filter( function ( x ) {
			return x.i === i;
		} )[ 0 ];
		var box = svg.getBoundingClientRect();
		var vb = svg.viewBox.baseVal;
		var k = vb && vb.width ? box.width / vb.width : 1;
		live.textContent = showTip( i, h.x * k, h.y * k );
	}
	function keys( e ) {
		var list = indexes();
		var pos = list.indexOf( cur );
		if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
			move( list[ ( pos + 1 ) % list.length ] );
		} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
			move( list[ ( pos - 1 + list.length ) % list.length ] );
		} else if ( 'Home' === e.key ) {
			move( list[ 0 ] );
		} else if ( 'End' === e.key ) {
			move( list[ list.length - 1 ] );
		} else if ( 'Escape' === e.key ) {
			hideTip();
			return;
		} else {
			return;
		}
		e.preventDefault();
	}

	draw();
	if ( pending ) {
		LGAE.inView( root, function () {
			pending = false;
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					if ( svg ) {
						svg.classList.remove( 'is-pre' );
					}
				} );
			} );
		} );
	}
	var raf = 0;
	var redraw = function () {
		if ( canvas.clientWidth === lastW ) {
			return;
		}
		window.cancelAnimationFrame( raf );
		raf = window.requestAnimationFrame( draw );
	};
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( redraw ).observe( canvas );
	} else {
		window.addEventListener( 'resize', redraw );
	}

	/* ---------- data table button ---------- */
	var btn = root.querySelector( '.lgaep-chart__toggle' );
	var wrap = root.querySelector( '.lgaep-chart__table-wrap' );
	if ( btn && wrap ) {
		wrap.hidden = true;
		btn.hidden = false;
		btn.addEventListener( 'click', function () {
			var open = wrap.hidden;
			wrap.hidden = ! open;
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			btn.textContent = open ? ( i18n.hide || 'Hide data table' ) : ( i18n.show || 'Show data table' );
		} );
	}
} );
