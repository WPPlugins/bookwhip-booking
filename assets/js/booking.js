/* BookWhip Booking: booking form. Vanilla JS, no jQuery. The server re-checks every slot. */
( function () {
	'use strict';
	var C = window.bwliteBooking;
	if ( ! C ) { return; }
	var T = C.i18n;

	function el( tag, cls, html ) { var e = document.createElement( tag ); if ( cls ) { e.className = cls; } if ( html !== undefined ) { e.innerHTML = html; } return e; }
	function esc( s ) { return String( s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }
	function api( path, opts ) {
		opts = opts || {};
		opts.headers = Object.assign( { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' }, opts.headers || {} );
		/* plain permalinks give "index.php?rest_route=/bwlite/v1/": join the path's own query with "&" */
		var url = C.api + path, q = path.indexOf( '?' );
		if ( q > -1 && C.api.indexOf( '?' ) > -1 ) { url = C.api + path.slice( 0, q ) + '&' + path.slice( q + 1 ); }
		return fetch( url, opts ).then( function ( r ) { return r.json().then( function ( j ) { if ( ! r.ok ) { throw j; } return j; } ); } );
	}
	function ymd( d ) { return d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' ); }

	function init( root ) {
		if ( root.dataset.bwliteReady ) { return; }
		root.dataset.bwliteReady = '1';
		var body = root.querySelector( '.bwlite-bk-body' );
		var bar = root.querySelector( '.bwlite-bk-steps' );
		var fixedStaff = parseInt( root.dataset.staff, 10 ) || 0;
		var st = { step: 0, service: null, staff: fixedStaff, date: null, slot: null, cat: null, moved: false };
		var labels = [ T.service, T.staff, T.time, T.details ];

		function steps() {
			bar.innerHTML = '';
			labels.forEach( function ( l, i ) {
				bar.appendChild( el( 'span', 'bwlite-bk-st' + ( i === st.step ? ' is-on' : '' ) + ( i < st.step ? ' is-done' : '' ), '<b>' + ( i + 1 ) + '</b>' + esc( l ) ) );
			} );
		}
		function go( n ) { st.step = n; steps(); [ pickService, pickStaff, pickTime, details ][ n ](); if ( st.moved ) { root.scrollIntoView( { block: 'nearest', behavior: 'smooth' } ); } st.moved = true; }
		function back( n ) { var b = el( 'button', 'bwlite-bk-back', '&larr; ' + esc( T.back ) ); b.type = 'button'; b.onclick = function () { go( n ); }; return b; }
		function needStaffStep( s ) { return ! fixedStaff && s.staff.length > 1; }
		function afterService( s ) { st.service = s; st.staff = fixedStaff; go( needStaffStep( s ) ? 1 : 2 ); }
		function staffName() {
			var m = st.cat.staff.filter( function ( x ) { return x.id === st.staff; } )[ 0 ];
			return m ? m.name : '';
		}

		function pickService() {
			body.innerHTML = '';
			body.appendChild( el( 'h3', 'bwlite-bk-h', esc( T.service ) ) );
			var grid = el( 'div', 'bwlite-bk-cards' );
			st.cat.services.forEach( function ( s ) {
				var tag = '<em>' + s.duration + ' ' + esc( T.min ) + ( s.priceTx ? ' · ' + esc( s.priceTx ) : '' ) + '</em>';
				var b = el( 'button', 'bwlite-bk-card', '<i style="background:' + esc( s.color ) + '"></i><b>' + esc( s.name ) + '</b>' + ( s.desc ? '<span>' + esc( s.desc ) + '</span>' : '' ) + tag );
				b.type = 'button';
				b.onclick = function () { afterService( s ); };
				grid.appendChild( b );
			} );
			body.appendChild( grid );
		}

		function pickStaff() {
			body.innerHTML = '';
			body.appendChild( el( 'h3', 'bwlite-bk-h', esc( T.staff ) ) );
			var grid = el( 'div', 'bwlite-bk-cards is-people' );
			var any = el( 'button', 'bwlite-bk-card', '<i class="is-any"></i><b>' + esc( T.any ) + '</b><span>' + esc( T.anyTx ) + '</span>' );
			any.type = 'button'; any.onclick = function () { st.staff = 0; go( 2 ); }; grid.appendChild( any );
			st.cat.staff.filter( function ( m ) { return st.service.staff.indexOf( m.id ) > -1; } ).forEach( function ( m ) {
				var ini = m.name.split( /\s+/ ).map( function ( p ) { return p.charAt( 0 ); } ).slice( 0, 2 ).join( '' );
				var b = el( 'button', 'bwlite-bk-card', '<i class="is-av" style="background:' + esc( m.color ) + '">' + esc( ini ) + '</i><b>' + esc( m.name ) + '</b>' );
				b.type = 'button'; b.onclick = function () { st.staff = m.id; go( 2 ); }; grid.appendChild( b );
			} );
			body.appendChild( grid );
			body.appendChild( back( 0 ) );
		}

		function pickTime() {
			body.innerHTML = '';
			body.appendChild( el( 'h3', 'bwlite-bk-h', esc( T.time ) ) );
			body.appendChild( el( 'p', 'bwlite-bk-sub', esc( st.service.name ) + ' · ' + st.service.duration + ' ' + esc( T.min ) + ( st.staff ? ' · ' + esc( staffName() ) : '' ) + ' · ' + esc( T.tzNote ) + ' ' + esc( C.tz ) ) );
			var strip = el( 'div', 'bwlite-bk-days' );
			var times = el( 'div', 'bwlite-bk-times' );
			var today = new Date();
			var fmtD = new Intl.DateTimeFormat( C.locale, { weekday: 'short' } );
			var fmtM = new Intl.DateTimeFormat( C.locale, { month: 'short' } );
			for ( var i = 0; i <= Math.min( C.days, 90 ); i++ ) {
				( function ( d ) {
					var b = el( 'button', 'bwlite-bk-day', '<small>' + esc( fmtD.format( d ) ) + '</small><b>' + d.getDate() + '</b><small>' + esc( fmtM.format( d ) ) + '</small>' );
					b.type = 'button'; b.dataset.date = ymd( d );
					b.onclick = function () { load( ymd( d ) ); };
					strip.appendChild( b );
				} )( new Date( today.getFullYear(), today.getMonth(), today.getDate() + i ) );
			}
			body.appendChild( strip ); body.appendChild( times ); body.appendChild( back( needStaffStep( st.service ) ? 1 : 0 ) );
			function load( date ) {
				st.date = date;
				strip.querySelectorAll( '.bwlite-bk-day' ).forEach( function ( x ) { x.classList.toggle( 'is-on', x.dataset.date === date ); } );
				times.innerHTML = '<p class="bwlite-bk-load">' + esc( T.loading ) + '</p>';
				api( 'slots?service=' + st.service.id + '&staff=' + st.staff + '&date=' + date ).then( function ( list ) {
					times.innerHTML = '';
					if ( ! list.length ) { times.appendChild( el( 'p', 'bwlite-bk-none', esc( T.none ) ) ); return; }
					list.forEach( function ( s ) {
						var b = el( 'button', 'bwlite-bk-time', esc( s.time ) ); b.type = 'button';
						b.onclick = function () { st.slot = s; go( 3 ); };
						times.appendChild( b );
					} );
				} ).catch( function () { times.innerHTML = '<p class="bwlite-bk-none">' + esc( T.error ) + '</p>'; } );
			}
			load( st.date || ymd( today ) );
		}

		function details() {
			body.innerHTML = '';
			body.appendChild( el( 'h3', 'bwlite-bk-h', esc( T.details ) ) );
			var when = new Intl.DateTimeFormat( C.locale, { weekday: 'long', month: 'long', day: 'numeric' } ).format( new Date( st.date + 'T12:00:00' ) );
			body.appendChild( el( 'div', 'bwlite-bk-sum', '<b>' + esc( st.service.name ) + '</b><span>' + esc( when ) + ' · ' + esc( st.slot.time ) + ( st.service.priceTx ? ' · ' + esc( st.service.priceTx ) : '' ) + '</span>' ) );
			var f = el( 'form', 'bwlite-bk-form' );
			f.innerHTML = '<label><span>' + esc( T.first ) + ' *</span><input name="first_name" required maxlength="100" autocomplete="given-name"></label>' +
				'<label><span>' + esc( T.last ) + '</span><input name="last_name" maxlength="100" autocomplete="family-name"></label>' +
				'<label><span>' + esc( T.email ) + ' *</span><input name="email" type="email" required maxlength="190" autocomplete="email"></label>' +
				'<label><span>' + esc( T.phone ) + '</span><input name="phone" type="tel" maxlength="40" autocomplete="tel"></label>' +
				'<label class="is-wide"><span>' + esc( T.notes ) + '</span><textarea name="notes" rows="3" maxlength="2000"></textarea></label>' +
				'<p class="bwlite-bk-err" hidden></p><button class="bwlite-bk-btn" type="submit">' + esc( T.book ) + '</button>';
			f.onsubmit = function ( e ) {
				e.preventDefault();
				var btn = f.querySelector( 'button' ); var err = f.querySelector( '.bwlite-bk-err' );
				btn.disabled = true; err.hidden = true;
				var data = { service: st.service.id, staff: st.staff, start: st.slot.start, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone };
				new FormData( f ).forEach( function ( v, k ) { data[ k ] = v; } );
				api( 'book', { method: 'POST', body: JSON.stringify( data ) } ).then( function ( r ) {
					bar.innerHTML = '';
					body.innerHTML = '<div class="bwlite-bk-done"><span class="bwlite-bk-check">&#10003;</span><h3>' + esc( 'confirmed' === r.status ? T.done : T.pending ) + '</h3><p>' + esc( st.service.name ) + ' · ' + esc( when ) + ' · ' + esc( st.slot.time ) + '</p><p class="bwlite-bk-ref">' + esc( T.ref ) + ': <b>' + esc( r.number ) + '</b></p><p>' + esc( T.mailTx ) + '</p></div>';
					var again = el( 'button', 'bwlite-bk-back', esc( T.again ) ); again.type = 'button'; again.onclick = function () { st.date = null; st.slot = null; go( 0 ); }; body.appendChild( again );
				} ).catch( function ( j ) {
					btn.disabled = false; err.hidden = false; err.textContent = ( j && j.message ) || T.error;
				} );
			};
			body.appendChild( f ); body.appendChild( back( 2 ) );
		}

		api( 'catalog' ).then( function ( cat ) {
			if ( fixedStaff ) {
				cat.services = cat.services.filter( function ( s ) { return s.staff.indexOf( fixedStaff ) > -1; } );
			}
			st.cat = cat;
			if ( ! cat.services.length ) { body.innerHTML = '<p class="bwlite-bk-none">' + esc( T.empty ) + '</p>'; return; }
			var pre = parseInt( root.dataset.service, 10 );
			var found = cat.services.filter( function ( s ) { return s.id === pre; } )[ 0 ];
			if ( found ) { afterService( found ); } else { go( 0 ); }
		} ).catch( function () { body.innerHTML = '<p class="bwlite-bk-none">' + esc( T.error ) + '</p>'; } );
	}

	document.querySelectorAll( '.bwlite-bk[data-service]' ).forEach( init );
} )();
