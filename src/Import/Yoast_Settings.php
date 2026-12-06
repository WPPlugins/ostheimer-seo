<?php
/**
 * Read-only import of Yoast site settings.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Options;
use Native_SEO\Templates\Templates;

/** Maps known settings without changing the source option rows. */
final class Yoast_Settings {
	/**
	 * Import available settings once at the beginning of a batch run.
	 *
	 * @param bool $overwrite Replace stored Ostheimer SEO values.
	 */
	public static function run( bool $overwrite ): void {
		$titles = get_option( 'wpseo_titles', array() );
		$social = get_option( 'wpseo_social', array() );
		$titles = is_array( $titles ) ? $titles : array();
		$social = is_array( $social ) ? $social : array();
		if ( empty( $titles ) && empty( $social ) ) {
			return;
		}
		$candidate = array();
		$contexts  = array(
			'home-wpseo'    => 'front',
			'author-wpseo'  => 'author',
			'archive-wpseo' => 'date',
			'search-wpseo'  => 'search',
			'404-wpseo'     => 'not_found',
		);
		foreach ( Templates::post_types() as $type ) {
			$contexts[ $type ] = 'post_type.' . $type;
		}
		foreach ( Templates::archive_types() as $type ) {
			$contexts[ 'ptarchive-' . $type ] = 'post_type_archive.' . $type;
		}
		foreach ( Templates::taxonomies() as $taxonomy ) {
			$contexts[ 'tax-' . $taxonomy ] = 'taxonomy.' . $taxonomy;
		}
		foreach ( $contexts as $source => $slot ) {
			foreach ( array(
				'title'       => 'title-',
				'description' => 'metadesc-',
			) as $kind => $prefix ) {
				if ( ! isset( $titles[ $prefix . $source ] ) || ! is_string( $titles[ $prefix . $source ] ) ) {
					continue;
				}
				$value = Placeholders::from_yoast( $titles[ $prefix . $source ] );
				if ( '' === $value ) {
					$value = self::fallback_template( $slot, $kind );
				}
				// An empty template is a value too (a slot's default is empty
				// for archives and terms), so "Overwrite" clears the old one.
				// Slots without a description are skipped: Yoast has no such
				// key either.
				if ( '' !== $value || Site_Settings::slot_exists( $slot, $kind ) ) {
					Site_Settings::add_template( $candidate, $slot, $kind, $value );
				}
			}
		}
		$separators = array(
			'sc-dash'   => '-',
			'sc-ndash'  => '–',
			'sc-mdash'  => '—',
			'sc-middot' => '·',
			'sc-bull'   => '•',
			'sc-pipe'   => '|',
			'sc-raquo'  => '»',
			'sc-laquo'  => '«',
			'sc-gt'     => '>',
			'sc-lt'     => '<',
		);
		$separator  = is_string( $titles['separator'] ?? null ) ? $titles['separator'] : '';
		if ( isset( $separators[ $separator ] ) && in_array( $separators[ $separator ], Templates::separators(), true ) ) {
			$candidate['separator'] = $separators[ $separator ];
		}
		// Throughout: a setting Yoast has, even empty, is imported (so
		// "Overwrite" can clear a value); only a setting it lacks is left out
		// (issue #107).
		if ( isset( $titles['company_or_person'] ) ) {
			$person                   = 'person' === $titles['company_or_person'];
			$candidate['entity_type'] = $person ? Options::ENTITY_PERSON : Options::ENTITY_ORGANIZATION;
			// An empty company name means "the site title" in Yoast
			// (`Meta_Tags_Context::generate_company_name()`), which is what an
			// empty entity name means here. A person's name is not stored in
			// `person_name` any more: Yoast reads it from the user account
			// (`company_or_person_user_id`), so an empty leftover says nothing
			// and only a filled one is taken over.
			$name = $titles[ $person ? 'person_name' : 'company_name' ] ?? null;
			if ( is_string( $name ) && ( ! $person || '' !== trim( $name ) ) ) {
				$candidate['entity_name'] = trim( $name );
			}
			// An empty logo means the site logo in Yoast
			// (`Meta_Tags_Context::fallback_to_site_logo()`) and here. Only
			// the ID counts, as for the default image below.
			$logo_key = $person ? 'person_logo_id' : 'company_logo_id';
			if ( array_key_exists( $logo_key, $titles ) ) {
				$logo                     = $titles[ $logo_key ];
				$candidate['schema_logo'] = is_scalar( $logo ) && wp_attachment_is_image( (int) $logo ) ? (int) $logo : 0;
			}
		}
		foreach ( array(
			'noindex-author-wpseo'  => 'noindex_author',
			'noindex-archive-wpseo' => 'noindex_date',
			'disable-attachment'    => 'redirect_attachment',
		) as $source => $key ) {
			if ( isset( $titles[ $source ] ) && is_scalar( $titles[ $source ] ) ) {
				$candidate['robots'][ $key ] = (bool) $titles[ $source ];
			}
		}
		$profiles = array();
		foreach ( array( 'facebook_site', 'instagram_url', 'linkedin_url', 'pinterest_url', 'youtube_url', 'wikipedia_url', 'myspace_url' ) as $key ) {
			if ( ! empty( $social[ $key ] ) && is_string( $social[ $key ] ) ) {
				$profiles[] = $social[ $key ];
			}
		}
		if ( ! empty( $social['twitter_site'] ) && is_string( $social['twitter_site'] ) ) {
			$profiles[] = 'https://x.com/' . rawurlencode( ltrim( $social['twitter_site'], '@' ) );
		}
		foreach ( (array) ( $social['other_social_urls'] ?? array() ) as $url ) {
			if ( is_string( $url ) ) {
				$profiles[] = $url;
			}
		}
		if ( Site_Settings::has_any( $social, array( 'facebook_site', 'instagram_url', 'linkedin_url', 'pinterest_url', 'youtube_url', 'wikipedia_url', 'myspace_url', 'twitter_site', 'other_social_urls' ) ) ) {
			$candidate['same_as'] = $profiles;
		}
		// Only the ID counts: Yoast saves it with every image chosen in the
		// media library, and a URL without an ID cannot be mapped to an
		// attachment, so it must not clear a working default.
		if ( array_key_exists( 'og_default_image_id', $social ) ) {
			$image                          = $social['og_default_image_id'] ?? 0;
			$candidate['og_fallback_image'] = is_scalar( $image ) && wp_attachment_is_image( (int) $image ) ? (int) $image : 0;
		}
		Site_Settings::save( $candidate, $overwrite );
	}

	/**
	 * Reproduce Yoast's generated fallback when its stored template is empty.
	 *
	 * Yoast treats an empty template as "use the generated default", whereas
	 * Ostheimer SEO treats it as "print nothing". Translating that distinction
	 * preserves descriptions during a migration. Yoast generates the tagline
	 * for an empty front page description.
	 *
	 * @param string $slot Template slot, e.g. `front` or `post_type.post`.
	 * @param string $kind `title` or `description`.
	 */
	private static function fallback_template( string $slot, string $kind ): string {
		if ( 'front' === $slot && 'description' === $kind ) {
			return '{tagline}';
		}

		return Site_Settings::default_template( $slot, $kind );
	}
}
