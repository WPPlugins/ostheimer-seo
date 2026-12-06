<?php
/**
 * Read-only import of Rank Math SEO site settings.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Indexing_Policy;
use Native_SEO\Options;
use Native_SEO\Templates\Templates;

/**
 * Maps the Rank Math settings that have an equivalent, without changing the
 * source option rows `rank-math-options-titles` and `rank-math-options-general`.
 */
final class Rank_Math_Settings {

	/**
	 * Option row with Rank Math's "Titles & Meta" and "Local SEO" settings.
	 */
	public const TITLES = 'rank-math-options-titles';

	/**
	 * Option row with Rank Math's "General Settings".
	 */
	public const GENERAL = 'rank-math-options-general';

	/**
	 * Whether either source row holds settings.
	 */
	public static function exist(): bool {
		return ! empty( self::option( self::TITLES ) ) || ! empty( self::option( self::GENERAL ) );
	}

	/**
	 * Import available settings once at the beginning of a batch run.
	 *
	 * @param bool $overwrite Replace stored Ostheimer SEO values.
	 */
	public static function run( bool $overwrite ): void {
		$titles  = self::option( self::TITLES );
		$general = self::option( self::GENERAL );
		if ( empty( $titles ) && empty( $general ) ) {
			return;
		}

		$candidate = self::templates( $titles );

		$separator = Rank_Math_Values::separator( $titles['title_separator'] ?? '' );
		if ( '' !== $separator ) {
			$candidate['separator'] = $separator;
		}

		$candidate = array_merge( $candidate, self::entity( $titles ) );

		// Throughout: a setting Rank Math has, even empty, is imported (so
		// "Overwrite" can clear a value); only a setting it lacks is left out
		// (review findings on PR #105).
		if ( Site_Settings::has_any( $titles, array( 'social_url_facebook', 'twitter_author_names', 'social_additional_profiles' ) ) ) {
			$candidate['same_as'] = Rank_Math_Values::profiles( $titles );
		}

		if ( Site_Settings::has_any( $titles, array( 'open_graph_image_id', 'open_graph_image' ) ) ) {
			$image                          = $titles['open_graph_image_id'] ?? 0;
			$candidate['og_fallback_image'] = is_scalar( $image ) && wp_attachment_is_image( (int) $image ) ? (int) $image : 0;
		}

		$candidate = array_merge( $candidate, self::indexing( $titles, $general ) );

		Site_Settings::save( $candidate, $overwrite );
	}

	/**
	 * Title and description templates.
	 *
	 * An empty Rank Math title template means "the generated default"
	 * (`Paper::get_from_options()` falls back), so it becomes Ostheimer SEO's
	 * default for the slot. An empty description template prints nothing in
	 * Rank Math unless the post has an excerpt; Ostheimer SEO's defaults
	 * (`{excerpt}` for content, nothing elsewhere) match that. A description
	 * template Rank Math has but leaves empty where Ostheimer SEO's default is
	 * empty too (front page, archives) is imported as empty, so "Overwrite"
	 * clears a description the source does not print.
	 *
	 * @param array<string, mixed> $titles Source settings.
	 * @return array<string, mixed>
	 */
	private static function templates( array $titles ): array {
		$contexts = array(
			'homepage'       => 'front',
			'author_archive' => 'author',
			'date_archive'   => 'date',
			'search'         => 'search',
			'404'            => Templates::CONTEXT_NOT_FOUND,
		);
		foreach ( Templates::post_types() as $type ) {
			$contexts[ 'pt_' . $type ] = Templates::GROUP_POST_TYPE . '.' . $type;
		}
		foreach ( Templates::archive_types() as $type ) {
			$contexts[ 'pt_' . $type . '_archive' ] = Templates::CONTEXT_POST_TYPE_ARCHIVE . '.' . $type;
		}
		foreach ( Templates::taxonomies() as $taxonomy ) {
			$contexts[ 'tax_' . $taxonomy ] = Templates::GROUP_TAXONOMY . '.' . $taxonomy;
		}

		$candidate = array();
		foreach ( $contexts as $source => $slot ) {
			foreach ( array( 'title', 'description' ) as $kind ) {
				$key = $source . '_' . $kind;
				if ( ! isset( $titles[ $key ] ) || ! is_string( $titles[ $key ] ) ) {
					continue;
				}
				$value = Placeholders::from_rank_math( $titles[ $key ] );
				if ( '' === $value ) {
					$value = Site_Settings::default_template( $slot, $kind );
				}
				// Slots without a description (the 404 page) have no default
				// key at all and are skipped; an empty default is imported.
				if ( '' !== $value || Site_Settings::slot_exists( $slot, $kind ) ) {
					Site_Settings::add_template( $candidate, $slot, $kind, $value );
				}
			}
		}

		return $candidate;
	}

	/**
	 * Organization, local business or person, with name, logo and the
	 * local-business details.
	 *
	 * Rank Math's `knowledgegraph_type` is `person` or `company`. A company
	 * becomes a local business only while Rank Math's Local SEO module is
	 * on and its `local_business_type` is a LocalBusiness (narrowed to a
	 * supported subtype, see {@see Rank_Math_Values::business_type()}):
	 * with the module off, Rank Math prints a plain Organization and ignores
	 * the business type, address and opening hours it still has stored.
	 * Every other company becomes an organization. Address, telephone, email
	 * and opening hours are only taken over for a local business, the only
	 * entity Ostheimer SEO prints them for (ADR 0023). A name equal to the
	 * site title is stored as empty, so the entity keeps following the site
	 * title.
	 *
	 * @param array<string, mixed> $titles Source settings.
	 * @return array<string, mixed>
	 */
	private static function entity( array $titles ): array {
		$kind = $titles['knowledgegraph_type'] ?? '';
		if ( 'person' !== $kind && 'company' !== $kind ) {
			return array();
		}

		$modules   = get_option( 'rank_math_modules', array() );
		$local_seo = is_array( $modules ) && in_array( 'local-seo', $modules, true );

		$candidate = array();
		$business  = 'company' === $kind && $local_seo ? Rank_Math_Values::business_type( $titles['local_business_type'] ?? '' ) : '';
		if ( 'person' === $kind ) {
			$candidate['entity_type'] = Options::ENTITY_PERSON;
		} elseif ( '' !== $business ) {
			$candidate['entity_type'] = Options::ENTITY_LOCAL_BUSINESS;
		} else {
			$candidate['entity_type'] = Options::ENTITY_ORGANIZATION;
		}

		if ( array_key_exists( 'knowledgegraph_name', $titles ) ) {
			// Empty means "the site title" in Rank Math too; stored as empty,
			// the entity keeps following the site title.
			$name                     = is_string( $titles['knowledgegraph_name'] ) ? trim( $titles['knowledgegraph_name'] ) : '';
			$candidate['entity_name'] = get_bloginfo( 'name' ) === $name ? '' : $name;
		}

		if ( Site_Settings::has_any( $titles, array( 'knowledgegraph_logo_id', 'knowledgegraph_logo' ) ) ) {
			$logo                     = $titles['knowledgegraph_logo_id'] ?? 0;
			$candidate['schema_logo'] = is_scalar( $logo ) && wp_attachment_is_image( (int) $logo ) ? (int) $logo : 0;
		}

		if ( '' === $business ) {
			return $candidate;
		}

		$local = array( 'type' => $business );

		if ( array_key_exists( 'local_address', $titles ) ) {
			$address = is_array( $titles['local_address'] ) ? $titles['local_address'] : array();
			foreach ( array(
				'streetAddress'   => 'street_address',
				'addressLocality' => 'address_locality',
				'addressRegion'   => 'address_region',
				'postalCode'      => 'postal_code',
				'addressCountry'  => 'address_country',
			) as $source => $key ) {
				$local[ $key ] = is_string( $address[ $source ] ?? null ) ? trim( $address[ $source ] ) : '';
			}
		}

		if ( Site_Settings::has_any( $titles, array( 'phone_numbers', 'phone' ) ) ) {
			$telephone = '';
			foreach ( (array) ( $titles['phone_numbers'] ?? array() ) as $row ) {
				if ( is_array( $row ) && is_string( $row['number'] ?? null ) && '' !== trim( $row['number'] ) ) {
					$telephone = trim( $row['number'] );
					break;
				}
			}
			if ( '' === $telephone && is_string( $titles['phone'] ?? null ) ) {
				$telephone = trim( $titles['phone'] );
			}
			$local['telephone'] = $telephone;
		}

		if ( array_key_exists( 'email', $titles ) ) {
			$local['email'] = is_string( $titles['email'] ) ? trim( $titles['email'] ) : '';
		}

		if ( isset( $titles['opening_hours'] ) ) {
			$local['opening_hours'] = Rank_Math_Values::opening_hours( $titles['opening_hours'] );
		}

		$candidate['local_business'] = $local;

		return $candidate;
	}

	/**
	 * Archive noindex rules, the attachment redirect and the post types and
	 * taxonomies Rank Math keeps out of the index.
	 *
	 * A disabled author or date archive redirects in Rank Math; Ostheimer SEO
	 * has no archive switch, so the nearest equivalent is noindex.
	 *
	 * @param array<string, mixed> $titles  Source "Titles & Meta" settings.
	 * @param array<string, mixed> $general Source "General" settings.
	 * @return array<string, mixed>
	 */
	private static function indexing( array $titles, array $general ): array {
		$robots = array();
		if ( Rank_Math_Values::is_on( $titles['disable_author_archives'] ?? null ) ) {
			$robots['noindex_author'] = true;
		} elseif ( isset( $titles['author_custom_robots'] ) ) {
			$robots['noindex_author'] = Rank_Math_Values::is_on( $titles['author_custom_robots'] ) && Rank_Math_Values::has_noindex( $titles['author_robots'] ?? array() );
		}
		if ( Rank_Math_Values::is_on( $titles['disable_date_archives'] ?? null ) ) {
			$robots['noindex_date'] = true;
		} elseif ( isset( $titles['date_archive_robots'] ) ) {
			$robots['noindex_date'] = Rank_Math_Values::has_noindex( $titles['date_archive_robots'] );
		}
		foreach ( array(
			'noindex_search'           => 'noindex_search',
			'noindex_archive_subpages' => 'noindex_paged',
		) as $source => $key ) {
			if ( isset( $titles[ $source ] ) ) {
				$robots[ $key ] = Rank_Math_Values::is_on( $titles[ $source ] );
			}
		}
		if ( isset( $titles['pt_attachment_custom_robots'] ) ) {
			$robots['noindex_attachment'] = Rank_Math_Values::is_on( $titles['pt_attachment_custom_robots'] ) && Rank_Math_Values::has_noindex( $titles['pt_attachment_robots'] ?? array() );
		}
		if ( isset( $general['attachment_redirect_urls'] ) ) {
			$robots['redirect_attachment'] = Rank_Math_Values::is_on( $general['attachment_redirect_urls'] );
		}

		$candidate = empty( $robots ) ? array() : array( 'robots' => $robots );

		foreach ( array(
			'noindex_post_types' => array( 'pt_', Indexing_Policy::post_types() ),
			'noindex_taxonomies' => array( 'tax_', Indexing_Policy::taxonomies() ),
		) as $key => $source ) {
			$excluded = array();
			$known    = false;
			foreach ( $source[1] as $name ) {
				if ( 'attachment' === $name ) {
					continue;
				}
				$prefix = $source[0] . $name;
				$known  = $known || array_key_exists( $prefix . '_custom_robots', $titles );
				if ( Rank_Math_Values::is_on( $titles[ $prefix . '_custom_robots' ] ?? null ) && Rank_Math_Values::has_noindex( $titles[ $prefix . '_robots' ] ?? array() ) ) {
					$excluded[] = $name;
				}
			}
			// An empty list is a statement too: Rank Math indexes every one of
			// them, which "Overwrite" has to be able to carry over. Only a
			// source without any such setting leaves the list alone (review
			// finding on PR #105).
			if ( $known ) {
				$candidate[ $key ] = $excluded;
			}
		}

		return $candidate;
	}

	/**
	 * One source option row as an array.
	 *
	 * @param string $name Option name.
	 * @return array<string, mixed>
	 */
	private static function option( string $name ): array {
		$value = get_option( $name, array() );

		return is_array( $value ) ? $value : array();
	}
}
