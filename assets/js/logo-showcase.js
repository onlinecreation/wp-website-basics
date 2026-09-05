/**
 * Initialises the [logoshowcase] sliders with SwiperJS.
 *
 * @package WP_Website_Basics
 */
( function () {
	'use strict';

	/**
	 * Initialise a single slider.
	 *
	 * @param {HTMLElement} element Swiper container.
	 * @return {void}
	 */
	function initSlider( element ) {
		var options;
		var slides;
		var columns;
		var config;

		if ( element.dataset.wwbInitialised || 'undefined' === typeof window.Swiper ) {
			return;
		}

		try {
			options = JSON.parse( element.getAttribute( 'data-wwb-logoshowcase' ) || '{}' );
		} catch ( error ) {
			options = {};
		}

		slides = element.querySelectorAll( '.swiper-slide' ).length;
		columns = Math.max( 1, parseInt( options.slidesColumn, 10 ) || 1 );

		config = {
			slidesPerView: Math.min( columns, 2 ),
			spaceBetween: 20,
			watchOverflow: true,
			loop: slides > columns,
			centeredSlides: !! options.centerMode,
			centerInsufficientSlides: ! options.centerMode,
			a11y: true,
			breakpoints: {
				480: { slidesPerView: Math.min( columns, 2 ) },
				768: { slidesPerView: Math.min( columns, 3 ) },
				1024: { slidesPerView: Math.min( columns, 4 ) },
				1200: { slidesPerView: columns }
			}
		};

		if ( options.autoplay ) {
			config.autoplay = {
				delay: parseInt( options.autoplayInterval, 10 ) || 3000,
				disableOnInteraction: false,
				pauseOnMouseEnter: true
			};
		}

		if ( options.dots ) {
			config.pagination = {
				el: element.querySelector( '.swiper-pagination' ),
				clickable: true
			};
		}

		if ( options.arrows ) {
			config.navigation = {
				nextEl: element.querySelector( '.swiper-button-next' ),
				prevEl: element.querySelector( '.swiper-button-prev' )
			};
		}

		element.dataset.wwbInitialised = '1';

		/* global Swiper */
		new window.Swiper( element, config );
	}

	/**
	 * Initialise every slider of the page.
	 *
	 * @return {void}
	 */
	function initAll() {
		var sliders = document.querySelectorAll( '[data-wwb-logoshowcase]' );

		Array.prototype.forEach.call( sliders, initSlider );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	window.wwbInitLogoShowcase = initAll;
} )();
