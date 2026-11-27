/* BookWhip Booking admin: weekly hours editor, copy buttons, shortcode builder. No jQuery. */
( function () {
	'use strict';
	var L = window.bwliteAdmin || { breakLabel: 'Break', removeLabel: 'Remove break' };

	/* Weekly hours: day on/off, add/remove breaks. */
	document.querySelectorAll( '.bwlite-day' ).forEach( function ( day ) {
		var d = day.getAttribute( 'data-day' );
		var box = day.querySelector( '.bwlite-breaks' );
		var sw = day.querySelector( '.bwlite-switch input' );
		sw.addEventListener( 'change', function () {
			day.classList.toggle( 'is-on', sw.checked );
		} );
		day.querySelector( '.bwlite-add-break' ).addEventListener( 'click', function () {
			var i = Date.now();
			var row = document.createElement( 'div' );
			var label = document.createElement( 'small' );
			var x = document.createElement( 'button' );
			row.className = 'bwlite-range is-break';
			label.textContent = L.breakLabel;
			row.appendChild( label );
			row.insertAdjacentHTML( 'beforeend', '<input type="time" name="hours[' + d + '][breaks][' + i + '][start]" value="12:00"><span>–</span><input type="time" name="hours[' + d + '][breaks][' + i + '][end]" value="13:00">' );
			x.type = 'button';
			x.className = 'bwlite-x';
			x.setAttribute( 'aria-label', L.removeLabel );
			x.innerHTML = '&times;';
			row.appendChild( x );
			box.appendChild( row );
		} );
		box.addEventListener( 'click', function ( e ) {
			if ( e.target.classList.contains( 'bwlite-x' ) ) {
				e.target.parentNode.remove();
			}
		} );
	} );

	/* Copy buttons. */
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.bwlite-copy' );
		if ( ! b ) { return; }
		var text = b.getAttribute( 'data-copy' ), label = b.textContent;
		var done = function () { b.classList.add( 'is-done' ); b.textContent = '✓'; setTimeout( function () { b.classList.remove( 'is-done' ); b.textContent = label; }, 1400 ); };
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			var ta = document.createElement( 'textarea' ); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
			document.body.appendChild( ta ); ta.select(); try { document.execCommand( 'copy' ); done(); } catch ( x ) {} ta.remove();
		}
	} );

	/* Shortcode builder. */
	var bd = document.querySelector( '[data-bwlite-builder]' );
	if ( bd ) {
		var out = document.querySelector( '[data-bwlite-out]' ), btn = out.parentNode.querySelector( '.bwlite-copy' );
		bd.addEventListener( 'change', function () {
			var sc = '[bwlite_booking';
			bd.querySelectorAll( 'select' ).forEach( function ( s ) { if ( s.value ) { sc += ' ' + s.getAttribute( 'data-k' ) + '="' + parseInt( s.value, 10 ) + '"'; } } );
			sc += ']'; out.textContent = sc; btn.setAttribute( 'data-copy', sc );
		} );
	}
} )();
