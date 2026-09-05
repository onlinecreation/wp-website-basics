/**
 * Restores the email addresses obfuscated with katakana characters.
 *
 * @package WP_Website_Basics
 */
( function () {
	'use strict';

	var settings = window.wwbEmail || {};
	var alphabet = Array.from( settings.alphabet || '' );
	var positions = {};
	var EMAIL_RE = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,24}$/;

	alphabet.forEach( function ( character, index ) {
		positions[ character ] = index;
	} );

	/**
	 * Decode a katakana encoded string.
	 *
	 * @param {string} encoded Encoded value.
	 * @return {string} Decoded value.
	 */
	function decode( encoded ) {
		var characters = Array.from( encoded || '' );
		var bytes = [];
		var i;
		var high;
		var low;

		for ( i = 0; i + 1 < characters.length; i += 2 ) {
			high = positions[ characters[ i ] ];
			low = positions[ characters[ i + 1 ] ];

			if ( undefined === high || undefined === low ) {
				return '';
			}

			bytes.push( ( ( high % 16 ) << 4 ) + ( low % 16 ) );
		}

		bytes.reverse();

		try {
			return decodeURIComponent(
				bytes
					.map( function ( byte ) {
						return '%' + ( '0' + byte.toString( 16 ) ).slice( -2 );
					} )
					.join( '' )
			);
		} catch ( error ) {
			return '';
		}
	}

	/**
	 * Copy a value to the clipboard.
	 *
	 * @param {string} value Value to copy.
	 * @return {Promise} Resolved when the value has been copied.
	 */
	function copyToClipboard( value ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( value );
		}

		return new Promise( function ( resolve, reject ) {
			var field = document.createElement( 'textarea' );

			field.value = value;
			field.setAttribute( 'readonly', 'readonly' );
			field.style.position = 'absolute';
			field.style.left = '-9999px';
			document.body.appendChild( field );
			field.select();

			try {
				if ( ! document.execCommand( 'copy' ) ) {
					throw new Error( 'Copy command failed.' );
				}
				resolve();
			} catch ( error ) {
				reject( error );
			} finally {
				document.body.removeChild( field );
			}
		} );
	}

	/**
	 * Build the copy button.
	 *
	 * @param {string} email Email address.
	 * @return {HTMLElement} Button element.
	 */
	function createCopyButton( email ) {
		var button = document.createElement( 'button' );
		var label = settings.copyLabel || 'Copy';

		button.type = 'button';
		button.className = 'wwb-email-copy';
		button.textContent = label;
		button.setAttribute( 'aria-label', label );

		button.addEventListener( 'click', function () {
			copyToClipboard( email ).then(
				function () {
					button.textContent = settings.copiedLabel || 'Copied!';
					button.classList.add( 'is-copied' );

					window.setTimeout( function () {
						button.textContent = label;
						button.classList.remove( 'is-copied' );
					}, 2000 );
				},
				function () {
					button.classList.add( 'is-failed' );
				}
			);
		} );

		return button;
	}

	/**
	 * Decode a placeholder attribute and validate it against a pattern.
	 *
	 * @param {HTMLElement} element Placeholder element.
	 * @param {string}      name    Attribute name.
	 * @param {RegExp}      pattern Pattern the decoded value must match.
	 * @return {string} Decoded value, or an empty string.
	 */
	function decodedAttribute( element, name, pattern ) {
		var value = decode( element.getAttribute( name ) );

		return pattern.test( value ) ? value : '';
	}

	/**
	 * Re-apply the attributes of the original mailto link.
	 *
	 * @param {HTMLElement} link       Restored link.
	 * @param {string}      attributes Attribute list copied from the original tag.
	 * @return {void}
	 */
	function restoreAttributes( link, attributes ) {
		var template = document.createElement( 'a' );

		template.innerHTML = '<a ' + attributes + '></a>';

		Array.prototype.forEach.call( template.firstChild.attributes, function ( attribute ) {
			var name = attribute.name.toLowerCase();

			if ( 'href' === name || 'src' === name || 0 === name.indexOf( 'on' ) ) {
				return;
			}

			if ( 'style' === name ) {
				link.style.cssText = attribute.value;
				return;
			}

			link.setAttribute( attribute.name, attribute.value );
		} );
	}

	/**
	 * Reveal a single placeholder.
	 *
	 * @param {HTMLElement} element Placeholder element.
	 * @return {void}
	 */
	function reveal( element ) {
		var email = decode( element.getAttribute( 'data-wwb-email' ) );
		var label = decode( element.getAttribute( 'data-wwb-label' ) );
		var suffix = decodedAttribute( element, 'data-wwb-href', /^[?#][^\s"'>]*$/ );
		var attributes = decodedAttribute( element, 'data-wwb-attributes', /^[^<>]*$/ );
		var link;

		if ( ! EMAIL_RE.test( email ) ) {
			return;
		}

		link = document.createElement( 'a' );
		link.setAttribute( 'href', 'mailto:' + email + suffix );

		if ( attributes ) {
			restoreAttributes( link, attributes );
		}

		link.className = ( link.getAttribute( 'class' ) ? link.getAttribute( 'class' ) + ' ' : '' ) + 'wwb-email-link';
		link.className = ( link.className + ' ' + ( settings.linkClass || '' ) ).trim();

		if ( label ) {
			link.innerHTML = label;
		} else {
			link.textContent = email;
		}

		element.textContent = '';
		element.appendChild( link );
		element.classList.add( 'is-revealed' );

		if ( settings.copyButton ) {
			element.appendChild( createCopyButton( email ) );
		}
	}

	/**
	 * Reveal every placeholder of the document.
	 *
	 * @return {void}
	 */
	function revealAll() {
		var elements = document.querySelectorAll( '.wwb-email[data-wwb-email]:not(.is-revealed)' );

		Array.prototype.forEach.call( elements, reveal );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', revealAll );
	} else {
		revealAll();
	}

	window.wwbRevealEmails = revealAll;
} )();
