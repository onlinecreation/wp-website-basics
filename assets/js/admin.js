/**
 * Settings screen: shows the fields depending on a checkbox only when it is
 * checked, and dims the settings of a disabled module.
 *
 * @package WP_Website_Basics
 */
( function () {
	'use strict';

	var form = document.querySelector( '.wwb-form' );

	if ( ! form ) {
		return;
	}

	/**
	 * Apply the visibility rules.
	 *
	 * @return {void}
	 */
	function update() {
		var enable = form.querySelector( '[data-wwb-enable]' );

		if ( enable ) {
			form.classList.toggle( 'is-off', ! enable.checked );
		}

		Array.prototype.forEach.call( form.querySelectorAll( '[data-wwb-depends]' ), function ( row ) {
			var parent = document.getElementById( row.getAttribute( 'data-wwb-depends' ) );

			// Hidden fields are still submitted: their value is kept.
			row.hidden = !! parent && ! parent.checked;
		} );
	}

	form.addEventListener( 'change', update );
	update();
} )();
