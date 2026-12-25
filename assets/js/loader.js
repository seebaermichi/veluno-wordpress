/*!
 * Veluno: the booking on a WordPress page.
 *
 * The plugin's own copy of the loader of veluno.app (embed.js). It is part of
 * the plugin, so nothing is requested from Veluno before the frame itself:
 * embedded in the page the frame loads when it comes near the window, behind
 * a button only after the click.
 *
 * Block and shortcode print one element per booking:
 *
 *   <div class="veluno-booking" data-veluno-server="https://veluno.app" data-veluno-anbieter="…"></div>
 *
 * data-veluno-server      address of the Veluno server (required)
 * data-veluno-anbieter    id of the provider (required)
 * data-veluno-angebot     preselect one offer
 * data-veluno-farbe       accent colour, e.g. "#C9391F"
 * data-veluno-modus       "knopf": a button that opens the booking over the page
 * data-veluno-text        text on the button, title of the frame
 * data-veluno-schliessen  text on the button that closes the overlay
 *
 * The frame reports its height by postMessage; accepted are only messages from
 * the Veluno server and only from the plugin's own frames.
 */
( function () {
	'use strict';

	var frames = [];

	function originOf( address ) {
		try {
			var url = new URL( address );

			return url.protocol === 'https:' || url.protocol === 'http:' ? url.origin : null;
		} catch ( error ) {
			return null;
		}
	}

	function frameUrl( origin, data, source ) {
		var url = new URL( '/rahmen/' + encodeURIComponent( data.velunoAnbieter ), origin );

		if ( data.velunoAngebot ) {
			url.searchParams.set( 'angebot', data.velunoAngebot );
		}

		if ( data.velunoFarbe ) {
			url.searchParams.set( 'farbe', String( data.velunoFarbe ).replace( '#', '' ) );
		}

		url.searchParams.set( 'quelle', source );

		return url.toString();
	}

	function createFrame( origin, data, source ) {
		var frame = document.createElement( 'iframe' );
		var loaded = false;

		// In the page the frame loads once it comes near the window; in the overlay at once.
		if ( source === 'embed' ) {
			frame.loading = 'lazy';
		}

		frame.src = frameUrl( origin, data, source );
		frame.title = data.velunoText || 'Veluno';
		frame.style.cssText = 'display:block;width:100%;height:640px;border:0;background:transparent;color-scheme:normal';
		frames.push( { frame: frame, origin: origin } );

		// Each further page in the frame (details, confirmation) starts at its top.
		frame.addEventListener( 'load', function () {
			if ( loaded && frame.getBoundingClientRect().top < 0 ) {
				frame.scrollIntoView( { block: 'start' } );
			}

			loaded = true;
		} );

		return frame;
	}

	window.addEventListener( 'message', function ( event ) {
		if ( ! event.data || event.data.veluno !== 'hoehe' ) {
			return;
		}

		frames.forEach( function ( entry ) {
			if ( entry.origin === event.origin && entry.frame.contentWindow === event.source ) {
				entry.frame.style.height = Math.max( 200, Number( event.data.hoehe ) || 0 ) + 'px';
			}
		} );
	} );

	function accent( data ) {
		return /^#?[0-9a-fA-F]{6}$/.test( data.velunoFarbe || '' ) ? '#' + data.velunoFarbe.replace( '#', '' ) : '#C9391F';
	}

	/** Dark or white text, whichever reads better on the accent colour. */
	function textOnAccent( color ) {
		var luminance = [ 1, 3, 5 ]
			.map( function ( start ) {
				var channel = parseInt( color.substr( start, 2 ), 16 ) / 255;

				return channel <= 0.03928 ? channel / 12.92 : Math.pow( ( channel + 0.055 ) / 1.055, 2.4 );
			} )
			.reduce( function ( sum, channel, index ) {
				return sum + channel * [ 0.2126, 0.7152, 0.0722 ][ index ];
			}, 0 );

		return ( luminance + 0.05 ) / 0.0618 > 1.05 / ( luminance + 0.05 ) ? '#231815' : '#FFFFFF';
	}

	function openOverlay( origin, data, button ) {
		var overlay = document.createElement( 'div' );
		var box = document.createElement( 'div' );
		var close = document.createElement( 'button' );
		var frame = createFrame( origin, data, 'button' );

		overlay.setAttribute( 'role', 'dialog' );
		overlay.setAttribute( 'aria-modal', 'true' );
		overlay.setAttribute( 'aria-label', data.velunoText || 'Veluno' );
		overlay.style.cssText = 'position:fixed;inset:0;z-index:2147483000;display:flex;align-items:flex-start;justify-content:center;padding:16px;box-sizing:border-box;background:rgba(35,24,21,.6);overflow-y:auto';
		box.style.cssText = 'position:relative;width:100%;max-width:1100px;margin:auto 0';
		close.type = 'button';
		close.textContent = data.velunoSchliessen || 'Close';
		close.style.cssText = 'display:block;margin:0 0 8px auto;min-height:44px;padding:0 18px;border:0;border-radius:999px;background:#FFFFFF;color:#231815;font:700 15px system-ui,sans-serif;cursor:pointer';

		function shut() {
			frames = frames.filter( function ( entry ) {
				return entry.frame !== frame;
			} );
			overlay.remove();
			document.removeEventListener( 'keydown', onKey );
			button.focus();
		}

		function onKey( event ) {
			if ( event.key === 'Escape' ) {
				shut();
			}
		}

		close.addEventListener( 'click', shut );
		overlay.addEventListener( 'click', function ( event ) {
			if ( event.target === overlay ) {
				shut();
			}
		} );
		document.addEventListener( 'keydown', onKey );

		box.appendChild( close );
		box.appendChild( frame );
		overlay.appendChild( box );
		document.body.appendChild( overlay );
		close.focus();
	}

	function mount( element ) {
		var data = element.dataset;
		var origin = originOf( data.velunoServer );

		if ( element.velunoMounted || ! origin || ! data.velunoAnbieter ) {
			return;
		}

		element.velunoMounted = true;

		if ( data.velunoModus === 'knopf' ) {
			var button = document.createElement( 'button' );
			var color = accent( data );

			button.type = 'button';
			button.textContent = data.velunoText || 'Veluno';
			button.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:0 28px;border:2px solid ' + color + ';border-radius:999px;background:' + color + ';color:' + textOnAccent( color ) + ';font:700 17px system-ui,sans-serif;cursor:pointer';
			button.addEventListener( 'click', function () {
				openOverlay( origin, data, button );
			} );
			element.appendChild( button );

			return;
		}

		element.appendChild( createFrame( origin, data, 'embed' ) );
	}

	function mountAll() {
		Array.prototype.forEach.call( document.querySelectorAll( '.veluno-booking[data-veluno-anbieter]' ), mount );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mountAll );
	} else {
		mountAll();
	}
} )();
