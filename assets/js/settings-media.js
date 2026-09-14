/**
 * Media picker for the fallback Open Graph / X card image (WP-04).
 *
 * Vanilla JS, no build step, no jQuery dependency beyond what wp.media
 * itself brings in. Enqueued only on the Ostheimer SEO settings screen.
 *
 * @package Native_SEO
 */

( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var field = document.querySelector( '.native-seo-og-fallback-image' );

		if ( ! field || 'undefined' === typeof wp || ! wp.media ) {
			return;
		}

		var input   = field.querySelector( '.native-seo-og-fallback-image__id' );
		var preview = field.querySelector( '.native-seo-og-fallback-image__preview' );
		var choose  = field.querySelector( '.native-seo-og-fallback-image__choose' );
		var remove  = field.querySelector( '.native-seo-og-fallback-image__remove' );
		var frame   = null;

		if ( ! input || ! preview || ! choose || ! remove ) {
			return;
		}

		choose.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			if ( ! frame ) {
				frame = wp.media( {
					title: choose.getAttribute( 'data-title' ) || choose.textContent,
					library: { type: 'image' },
					multiple: false,
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					var url        = attachment.sizes && attachment.sizes.medium
						? attachment.sizes.medium.url
						: attachment.url;

					input.value           = attachment.id;
					preview.src           = url;
					preview.style.display = '';
					remove.style.display  = '';
				} );
			}

			frame.open();
		} );

		remove.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			input.value           = '0';
			preview.src           = '';
			preview.style.display = 'none';
			remove.style.display  = 'none';
		} );
	} );
}() );
