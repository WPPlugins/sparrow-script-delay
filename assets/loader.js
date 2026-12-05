/* Sparrow Script Delay loader: runs delayed scripts, in page order, on the first interaction or after the timeout. */
( function () {
	var events = [ 'keydown', 'mousedown', 'mousemove', 'touchstart', 'scroll', 'wheel', 'pointerdown' ];
	var started = false;
	var timeout = __TIMEOUT__;
	var replay = __REPLAY__;
	function run() {
		if ( started ) {
			return;
		}
		started = true;
		events.forEach( function ( e ) {
			window.removeEventListener( e, run, { passive: true } );
		} );
		var queue = Array.prototype.slice.call( document.querySelectorAll( 'script[type="text/sparrow-delay"]' ) );
		( function next() {
			var old = queue.shift();
			if ( ! old ) {
				// Delayed scripts often wait for page-load events that fired long ago: fire them again,
				// once, so their start-up code runs. jQuery's ready handlers run on their own.
				if ( replay ) {
					document.dispatchEvent( new Event( 'DOMContentLoaded', { bubbles: true } ) );
					window.dispatchEvent( new Event( 'load' ) );
				}
				window.sparrowScriptDelayDone = true;
				document.dispatchEvent( new CustomEvent( 'sparrow-script-delay-done' ) );
				return;
			}
			var s = document.createElement( 'script' );
			Array.prototype.slice.call( old.attributes ).forEach( function ( a ) {
				if ( 'type' !== a.name && 'data-sparrow-src' !== a.name && 'data-sparrow-module' !== a.name ) {
					s.setAttribute( a.name, a.value );
				}
			} );
			if ( old.hasAttribute( 'data-sparrow-module' ) ) {
				s.type = 'module';
			}
			var src = old.getAttribute( 'data-sparrow-src' );
			if ( src ) {
				s.async = false;
				s.onload = s.onerror = next;
				s.src = src;
				old.parentNode.replaceChild( s, old );
			} else {
				s.text = old.text;
				old.parentNode.replaceChild( s, old );
				next();
			}
		}() );
	}
	events.forEach( function ( e ) {
		window.addEventListener( e, run, { passive: true } );
	} );
	if ( timeout > 0 ) {
		window.setTimeout( run, timeout );
	}
}() );
