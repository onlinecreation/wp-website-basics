/**
 * Attaches onlcBotFilter to the forms printed with a .wwb-bot-filter marker.
 *
 * @package WP_Website_Basics
 */
( function () {
	'use strict';

	var config = window.wwbBotFilter || {};

	/**
	 * Attach the bot filter to the form holding a marker.
	 *
	 * @param {HTMLElement} marker  Marker printed by the module.
	 * @param {boolean}     [force] Require the challenge on the next submission.
	 * @return {void}
	 */
	function attach( marker, force ) {
		var form = marker.closest( 'form' );

		if ( ! form || ! window.onlcBotFilter ) {
			return;
		}

		if ( form.wwbBotFilter ) {
			if ( ! force ) {
				return;
			}

			form.wwbBotFilter.detach();
		}

		form.wwbBotFilter = window.onlcBotFilter.attach( form, {
			action: marker.getAttribute( 'data-action' ),
			endpoint: config.endpoint,
			forceChallenge: force || marker.hasAttribute( 'data-challenge' )
		} );
	}

	/**
	 * Attach every marked form of the page.
	 *
	 * @return {void}
	 */
	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.wwb-bot-filter' ), function ( marker ) {
			attach( marker, false );
		} );
	}

	// Contact Form 7 submits in Ajax: a new key is needed after every response.
	document.addEventListener( 'wpcf7submit', function ( event ) {
		var form = 'FORM' === event.target.nodeName ? event.target : event.target.querySelector( 'form' );
		var response = event.detail && event.detail.apiResponse;
		var marker = form && form.querySelector( '.wwb-bot-filter' );

		if ( ! marker || ! form.wwbBotFilter ) {
			return;
		}

		if ( response && 'challenge' === response.wwb_bot_filter ) {
			// The server wants the challenge: open it right away.
			attach( marker, true );

			if ( 'function' === typeof form.requestSubmit ) {
				form.requestSubmit();
			}

			return;
		}

		form.wwbBotFilter.reset();
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
