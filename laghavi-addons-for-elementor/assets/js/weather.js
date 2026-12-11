/*
 * Laghavi Addons – Weather.
 * The visitor's browser asks the free Open-Meteo service (open-meteo.com, no key) for the weather and keeps
 * the answer for 30 minutes in localStorage, so the service is asked at most twice an hour per visitor.
 */
( function () {
	'use strict';

	var KEEP = 30 * 60 * 1000;
	var KEEP_PLACE = 7 * 24 * 60 * 60 * 1000;

	function store( key, ms, value ) {
		try {
			if ( undefined === value ) {
				var raw = JSON.parse( window.localStorage.getItem( key ) || 'null' );
				return raw && raw.t && Date.now() - raw.t < ms ? raw.d : null;
			}
			window.localStorage.setItem( key, JSON.stringify( { t: Date.now(), d: value } ) );
		} catch ( e ) {}
		return null;
	}

	function getJSON( url ) {
		return window.fetch( url, { credentials: 'omit' } ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( 'http' );
			}
			return r.json();
		} );
	}

	/* Weather codes (WMO) to a short name and an icon. */
	function kind( code ) {
		code = Number( code );
		if ( 0 === code ) {
			return [ 'clear', 'sun' ];
		}
		if ( 1 === code ) {
			return [ 'mostly', 'part' ];
		}
		if ( 2 === code ) {
			return [ 'partly', 'part' ];
		}
		if ( 3 === code ) {
			return [ 'cloudy', 'cloud' ];
		}
		if ( 45 === code || 48 === code ) {
			return [ 'fog', 'fog' ];
		}
		if ( 56 === code || 57 === code || 66 === code || 67 === code ) {
			return [ 'freeze', 'rain' ];
		}
		if ( code >= 51 && code <= 55 ) {
			return [ 'drizzle', 'rain' ];
		}
		if ( code >= 61 && code <= 65 ) {
			return [ 'rain', 'rain' ];
		}
		if ( code >= 71 && code <= 77 ) {
			return [ 'snow', 'snow' ];
		}
		if ( code >= 80 && code <= 82 ) {
			return [ 'showers', 'rain' ];
		}
		if ( 85 === code || 86 === code ) {
			return [ 'snowsh', 'snow' ];
		}
		if ( code >= 95 ) {
			return [ 'storm', 'storm' ];
		}
		return [ 'cloudy', 'cloud' ];
	}

	var CLOUD = '<path class="c" d="M17 40h28a9 9 0 0 0 0-18 13 13 0 0 0-25-3 10 10 0 0 0-3 21z"/>';
	function icon( name, day ) {
		var sun = '<g class="s"><circle cx="32" cy="32" r="10"/><path d="M32 12v6M32 46v6M12 32h6M46 32h6M18 18l4 4M42 42l4 4M18 46l4-4M42 22l4-4"/></g>';
		var moon = '<path class="m" d="M38 14a18 18 0 1 0 12 26A15 15 0 0 1 38 14z"/>';
		var small = day ? '<g class="s" transform="translate(-10 -8) scale(.8)"><circle cx="32" cy="32" r="10"/><path d="M32 14v5M14 32h5M19 19l4 4M45 19l-4 4"/></g>' : '<path class="m" transform="translate(-8 -8) scale(.75)" d="M38 14a18 18 0 1 0 12 26A15 15 0 0 1 38 14z"/>';
		var body = {
			sun: day ? sun : moon,
			part: small + CLOUD,
			cloud: CLOUD,
			fog: '<path class="c" d="M17 32h28a9 9 0 0 0 0-18 13 13 0 0 0-25-3 10 10 0 0 0-3 21z"/><path class="l" d="M12 42h40M18 50h30"/>',
			rain: CLOUD + '<path class="r" d="M22 46l-3 8M32 46l-3 8M42 46l-3 8"/>',
			snow: CLOUD + '<g class="r"><circle cx="22" cy="50" r="2"/><circle cx="32" cy="54" r="2"/><circle cx="42" cy="50" r="2"/></g>',
			storm: CLOUD + '<path class="b" d="M33 42l-6 10h6l-4 10 10-13h-6l4-7z"/>'
		}[ name ] || CLOUD;
		return '<svg viewBox="0 0 64 64" focusable="false" aria-hidden="true">' + body + '</svg>';
	}

	function li( label, value ) {
		var item = document.createElement( 'li' );
		var a = document.createElement( 'span' );
		var b = document.createElement( 'strong' );
		a.className = 'lgae-weather__label';
		a.textContent = label;
		b.textContent = value;
		item.appendChild( a );
		item.appendChild( b );
		return item;
	}

	LGAE.ready( 'weather', function ( el ) {
		var root = el.querySelector( '.lgae-weather' );
		if ( ! root || ! window.fetch ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var t = o.i18n || {};
		var now = root.querySelector( '.lgae-weather__now' );
		var place = root.querySelector( '.lgae-weather__place' );
		var temp = root.querySelector( '.lgae-weather__temp' );
		var desc = root.querySelector( '.lgae-weather__desc' );
		var ico = root.querySelector( '.lgae-weather__icon' );
		var list = root.querySelector( '.lgae-weather__details' );
		var days = root.querySelector( '.lgae-weather__days' );
		var lang = document.documentElement.lang || undefined;
		var f = 'imperial' === o.units;
		var mph = 'metric' !== o.units;
		var deg = f ? '°F' : '°C';
		var speed = mph ? 'mph' : 'km/h';

		function fail( msg ) {
			root.classList.add( 'is-error' );
			now.setAttribute( 'aria-busy', 'false' );
			temp.textContent = '–';
			desc.textContent = msg || t.error;
		}

		function round( n ) {
			return Math.round( Number( n ) ) + '°';
		}

		function show( d, name ) {
			var c = d.current || {};
			var k = kind( c.weather_code );
			var day = 0 !== c.is_day;
			var words = ( t.codes || {} )[ k[ 0 ] ] || '';
			root.classList.remove( 'is-error' );
			root.classList.toggle( 'is-night', ! day );
			root.setAttribute( 'data-sky', k[ 1 ] );
			if ( ! place.textContent && name ) {
				place.textContent = name;
			}
			ico.innerHTML = icon( k[ 1 ], day );
			temp.textContent = Math.round( c.temperature_2m ) + deg;
			desc.textContent = words;
			list.textContent = '';
			( o.details || [] ).forEach( function ( key ) {
				if ( 'feels' === key && null != c.apparent_temperature ) {
					list.appendChild( li( t.feels, Math.round( c.apparent_temperature ) + deg ) );
				} else if ( 'humidity' === key && null != c.relative_humidity_2m ) {
					list.appendChild( li( t.humidity, Math.round( c.relative_humidity_2m ) + '%' ) );
				} else if ( 'wind' === key && null != c.wind_speed_10m ) {
					list.appendChild( li( t.wind, Math.round( c.wind_speed_10m ) + ' ' + speed ) );
				} else if ( 'highlow' === key && d.daily && d.daily.temperature_2m_max ) {
					list.appendChild( li( t.high + ' / ' + t.low, round( d.daily.temperature_2m_max[ 0 ] ) + ' / ' + round( d.daily.temperature_2m_min[ 0 ] ) ) );
				}
			} );
			list.hidden = ! list.children.length;
			if ( days && d.daily && d.daily.time ) {
				var fmt = new Intl.DateTimeFormat( lang, { weekday: 'short', timeZone: 'UTC' } );
				var full = new Intl.DateTimeFormat( lang, { weekday: 'long', timeZone: 'UTC' } );
				days.textContent = '';
				d.daily.time.slice( 0, o.days ).forEach( function ( iso, i ) {
					var date = new Date( iso + 'T12:00:00Z' );
					var dk = kind( d.daily.weather_code[ i ] );
					var item = document.createElement( 'li' );
					var hi = round( d.daily.temperature_2m_max[ i ] );
					var lo = round( d.daily.temperature_2m_min[ i ] );
					item.className = 'lgae-weather__day';
					item.innerHTML = '<span class="lgae-weather__dname" aria-hidden="true"></span>' + icon( dk[ 1 ], true ) + '<span class="lgae-weather__range" aria-hidden="true"><strong></strong> <span></span></span><span class="lgae-weather__sr"></span>';
					item.querySelector( '.lgae-weather__dname' ).textContent = fmt.format( date );
					item.querySelector( '.lgae-weather__range strong' ).textContent = hi;
					item.querySelector( '.lgae-weather__range span' ).textContent = lo;
					item.querySelector( '.lgae-weather__sr' ).textContent = full.format( date ) + ': ' + ( ( t.codes || {} )[ dk[ 0 ] ] || '' ) + ', ' + t.high + ' ' + hi + ', ' + t.low + ' ' + lo;
					days.appendChild( item );
				} );
			}
			now.setAttribute( 'aria-busy', 'false' );
		}

		function findPlace() {
			if ( ! o.city ) {
				return Promise.resolve( { lat: o.lat, lon: o.lon, name: '' } );
			}
			var key = 'lgae-weather-place:' + o.city.toLowerCase() + ':' + o.lang;
			var hit = store( key, KEEP_PLACE );
			if ( hit ) {
				return Promise.resolve( hit );
			}
			/* "Perth, Australia": search for the first part and prefer a match on the rest. */
			var parts = o.city.split( ',' );
			var want = parts.slice( 1 ).join( ',' ).trim().toLowerCase();
			var url = 'https://geocoding-api.open-meteo.com/v1/search?count=10&format=json&name=' + encodeURIComponent( parts[ 0 ].trim() ) + '&language=' + encodeURIComponent( o.lang || 'en' );
			return getJSON( url ).then( function ( r ) {
				var all = r && r.results ? r.results : [];
				var best = all.filter( function ( p ) {
					return ! want || [ p.country, p.country_code, p.admin1 ].some( function ( v ) {
						return v && String( v ).toLowerCase() === want;
					} );
				} )[ 0 ] || ( want ? null : all[ 0 ] );
				if ( ! best ) {
					throw new Error( 'notfound' );
				}
				var found = { lat: best.latitude, lon: best.longitude, name: best.name };
				store( key, 0, found );
				return found;
			} );
		}

		function load() {
			findPlace().then( function ( p ) {
				var q = 'latitude=' + Number( p.lat ).toFixed( 4 ) + '&longitude=' + Number( p.lon ).toFixed( 4 ) +
					'&current=temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m,weather_code,is_day' +
					'&daily=weather_code,temperature_2m_max,temperature_2m_min&forecast_days=' + Math.max( 1, o.days ) +
					'&timezone=auto&temperature_unit=' + ( f ? 'fahrenheit' : 'celsius' ) + '&wind_speed_unit=' + ( mph ? 'mph' : 'kmh' );
				var key = 'lgae-weather:' + q;
				var hit = store( key, KEEP );
				if ( hit ) {
					show( hit, p.name );
					return;
				}
				return getJSON( 'https://api.open-meteo.com/v1/forecast?' + q ).then( function ( d ) {
					if ( ! d || ! d.current ) {
						throw new Error( 'data' );
					}
					store( key, 0, d );
					show( d, p.name );
				} );
			} ).catch( function ( e ) {
				fail( e && 'notfound' === e.message ? t.notfound : t.error );
			} );
		}

		/* Ask only when the widget is near the screen. */
		LGAE.inView( root, load, { rootMargin: '200px' } );
	} );
}() );
