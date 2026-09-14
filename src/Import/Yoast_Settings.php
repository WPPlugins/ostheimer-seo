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
				if ( '' === $value ) {
					continue;
				}
				$parts = explode( '.', $slot );
				if ( 2 === count( $parts ) ) {
					$candidate['templates'][ $parts[0] ][ $parts[1] ][ $kind ] = $value;
				} else {
					$candidate['templates'][ $slot ][ $kind ] = $value;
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
		if ( isset( $titles['company_or_person'] ) ) {
			$person                   = 'person' === $titles['company_or_person'];
			$candidate['entity_type'] = $person ? Options::ENTITY_PERSON : Options::ENTITY_ORGANIZATION;
			$name                     = $titles[ $person ? 'person_name' : 'company_name' ] ?? '';
			if ( is_string( $name ) && '' !== $name ) {
				$candidate['entity_name'] = $name;
			}
			$logo = $titles[ $person ? 'person_logo_id' : 'company_logo_id' ] ?? 0;
			if ( is_scalar( $logo ) && wp_attachment_is_image( (int) $logo ) ) {
				$candidate['schema_logo'] = (int) $logo;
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
		if ( ! empty( $profiles ) ) {
			$candidate['same_as'] = $profiles;
		}
		$image = $social['og_default_image_id'] ?? 0;
		if ( is_scalar( $image ) && wp_attachment_is_image( (int) $image ) ) {
			$candidate['og_fallback_image'] = (int) $image;
		}
		$stored = get_option( Options::OPTION_NAME, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$merged = self::merge( $stored, $candidate, $overwrite );
		update_option( Options::OPTION_NAME, Options::sanitize( array_replace_recursive( Options::defaults(), $merged ) ) );
	}

	/**
	 * Reproduce Yoast's generated fallback when its stored template is empty.
	 *
	 * Yoast treats an empty template as "use the generated default", whereas
	 * Ostheimer SEO treats it as "print nothing". Translating that distinction
	 * preserves descriptions during a migration.
	 *
	 * @param string $slot Template slot, e.g. `front` or `post_type.post`.
	 * @param string $kind `title` or `description`.
	 */
	private static function fallback_template( string $slot, string $kind ): string {
		if ( 'front' === $slot && 'description' === $kind ) {
			return '{tagline}';
		}

		$value = Templates::defaults();
		foreach ( array_merge( explode( '.', $slot ), array( $kind ) ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return '';
			}
			$value = $value[ $segment ];
		}

		return is_string( $value ) ? $value : '';
	}

	/**
	 * Merge settings recursively, protecting existing scalar values.
	 *
	 * @param array $stored Stored values.
	 * @param array $candidate Imported values.
	 * @param bool  $overwrite Replace existing values.
	 * @return array
	 */
	private static function merge( array $stored, array $candidate, bool $overwrite ): array {
		foreach ( $candidate as $key => $value ) {
			if ( is_array( $value ) && ! array_is_list( $value ) ) {
				$stored[ $key ] = self::merge( is_array( $stored[ $key ] ?? null ) ? $stored[ $key ] : array(), $value, $overwrite );
			} elseif ( $overwrite || ! array_key_exists( $key, $stored ) || '' === $stored[ $key ] || array() === $stored[ $key ] ) {
				$stored[ $key ] = $value;
			}
		}
		return $stored;
	}
}
