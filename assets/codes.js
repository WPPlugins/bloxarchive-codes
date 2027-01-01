/* Copy buttons of the code lists. */
( function () {
	'use strict';

	function byCommand( text ) {
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();
		var done = false;
		try {
			done = document.execCommand( 'copy' );
		} catch ( e ) {}
		document.body.removeChild( area );
		return done;
	}

	function copy( text ) {
		// The clipboard can refuse (no https, no permission): the older way is tried then.
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text ).then(
				function () { return true; },
				function () { return byCommand( text ); }
			);
		}
		return Promise.resolve( byCommand( text ) );
	}

	document.querySelectorAll( '.bloxarchive-codes__copy' ).forEach( function ( button ) {
		button.hidden = false;
	} );
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '.bloxarchive-codes__copy' );
		if ( ! button || button.dataset.busy ) {
			return;
		}
		copy( button.dataset.code ).then( function ( done ) {
			if ( ! done ) {
				return;
			}
			var label = button.textContent;
			button.dataset.busy = '1';
			button.textContent = button.dataset.copied;
			setTimeout( function () {
				button.textContent = label;
				delete button.dataset.busy;
			}, 1500 );
		} );
	} );
} )();
