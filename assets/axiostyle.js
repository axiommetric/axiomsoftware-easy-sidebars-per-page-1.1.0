/* AxioStyle Design page: copy a selector, search, confirm prompts. */
( function () {
	'use strict';
	var L = window.sppjmAxioStyle || {};

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.sppjm-axs-copy' ) : null;
		if ( ! b ) { return; }
		e.preventDefault();
		var text = b.getAttribute( 'data-copy' );
		var done = function () {
			b.setAttribute( 'data-done', L.copied || 'Copied' );
			b.classList.add( 'is-copied' );
			setTimeout( function () { b.classList.remove( 'is-copied' ); }, 1200 );
		};
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( text ).then( done, function () {} );
		} else {
			var t = document.createElement( 'textarea' );
			t.value = text;
			document.body.appendChild( t );
			t.select();
			try { document.execCommand( 'copy' ); done(); } catch ( x ) {}
			t.remove();
		}
	} );

	// Search: hides rows (or whole blocks) that don't contain every word typed.
	document.querySelectorAll( '.sppjm-axs-search' ).forEach( function ( input ) {
		var groups = document.querySelectorAll( input.getAttribute( 'data-scope' ) );
		var count = input.parentNode.querySelector( '.sppjm-axs-count' );
		var none = document.querySelector( '.sppjm-axs-none' );
		var start = count ? count.textContent : '';
		input.addEventListener( 'input', function () {
			var words = input.value.toLowerCase().trim().split( /\s+/ ).filter( Boolean );
			var shown = 0;
			groups.forEach( function ( g ) {
				var rows = g.hasAttribute( 'data-search' ) ? [ g ] : g.querySelectorAll( '[data-search]' );
				var any = 0;
				rows.forEach( function ( r ) {
					var hay = r.getAttribute( 'data-search' );
					var ok = words.every( function ( w ) { return hay.indexOf( w ) !== -1; } );
					r.hidden = ! ok;
					any += ok ? 1 : 0;
				} );
				g.hidden = ! any;
				shown += any;
			} );
			if ( count ) { count.textContent = words.length ? ( L.found || '%d found' ).replace( '%d', shown ) : start; }
			if ( none ) { none.hidden = shown > 0; }
		} );
	} );
}() );

/* "Are you sure?" on buttons that have data-sppjm-confirm (runs before any other click handler). */
document.addEventListener( 'click', function ( e ) {
	var el = e.target.closest ? e.target.closest( '[data-sppjm-confirm]' ) : null;
	if ( el && ! window.confirm( el.getAttribute( 'data-sppjm-confirm' ) ) ) {
		e.preventDefault();
		e.stopImmediatePropagation();
	}
}, true );
