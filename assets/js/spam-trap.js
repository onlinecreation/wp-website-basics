/**
 * Records the user interactions and signs the spam trap fields.
 *
 * @package WP_Website_Basics
 */
( function () {
	'use strict';

	var start = Date.now();
	var events = {};
	var total = 0;
	var lastMove = 0;
	var lastSign = 0;

	/**
	 * Register an interaction.
	 *
	 * @param {string} type Event type.
	 * @return {void}
	 */
	function record( type ) {
		var now = Date.now();

		events[ type ] = ( events[ type ] || 0 ) + 1;
		total++;

		// Ajax forms are read without a submit event, so the fields are kept fresh.
		if ( now - lastSign > 500 ) {
			lastSign = now;
			sign();
		}
	}

	/**
	 * FNV-1a 32 bits checksum, also implemented in PHP.
	 *
	 * @param {string} payload Payload to hash.
	 * @return {string} Hexadecimal checksum.
	 */
	function checksum( payload ) {
		var bytes;
		var hash = 0x811c9dc5;
		var i;

		if ( 'function' === typeof window.TextEncoder ) {
			bytes = new window.TextEncoder().encode( payload );
		} else {
			bytes = unescape( encodeURIComponent( payload ) )
				.split( '' )
				.map( function ( character ) {
					return character.charCodeAt( 0 );
				} );
		}

		for ( i = 0; i < bytes.length; i++ ) {
			hash ^= bytes[ i ] & 0xff;
			hash = Math.imul( hash, 0x01000193 ) >>> 0;
		}

		return ( '0000000' + hash.toString( 16 ) ).slice( -8 );
	}

	/**
	 * Fill the hidden fields of every protected form.
	 *
	 * @return {void}
	 */
	function sign() {
		var behaviourFields = document.querySelectorAll( 'input[name="wwb_behaviour"]' );

		Array.prototype.forEach.call( behaviourFields, function ( field ) {
			var form = field.form;
			var token;
			var signature;
			var behaviour;

			if ( ! form ) {
				return;
			}

			token = form.querySelector( 'input[name="wwb_token"]' );
			signature = form.querySelector( 'input[name="wwb_signature"]' );

			if ( ! token || ! signature ) {
				return;
			}

			behaviour = JSON.stringify( {
				events: events,
				total: total,
				elapsed: Date.now() - start,
				screen: window.screen ? window.screen.width + 'x' + window.screen.height : ''
			} );

			field.value = behaviour;
			signature.value = checksum( token.value + '|' + behaviour );
		} );
	}

	[ 'keydown', 'click', 'touchstart', 'scroll', 'focusin', 'paste', 'change' ].forEach( function ( type ) {
		document.addEventListener(
			type,
			function () {
				record( type );
			},
			true
		);
	} );

	document.addEventListener(
		'mousemove',
		function () {
			var now = Date.now();

			if ( now - lastMove > 250 ) {
				lastMove = now;
				record( 'mousemove' );
			}
		},
		true
	);

	document.addEventListener( 'submit', sign, true );
	document.addEventListener( 'wpcf7beforesubmit', sign );

	sign();
} )();
