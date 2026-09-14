<?php
/**
 * Core sitemap integration.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Frontend;

use Native_SEO\Meta;
use Native_SEO\Options;

/** Keeps non-indexable content out of core sitemaps. */
final class Sitemaps {
	/** Register core filters. */
	public function register(): void {
		add_filter( 'wp_sitemaps_post_types', array( $this, 'types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( $this, 'taxonomies' ) );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( $this, 'terms' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( $this, 'posts' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'provider' ), 10, 2 );
		add_filter( 'wp_sitemaps_posts_entry', array( $this, 'entry' ), 10, 2 );
	}

	/**
	 * Drop disabled post-type providers.
	 *
	 * @param array $types Registered types.
	 * @return array
	 */
	public function types( array $types ): array {
		return array_diff_key( $types, array_flip( (array) Options::get( 'noindex_post_types' ) ) );
	}

	/**
	 * Drop disabled taxonomy providers.
	 *
	 * @param array $types Registered taxonomies.
	 * @return array
	 */
	public function taxonomies( array $types ): array {
		return array_diff_key( $types, array_flip( (array) Options::get( 'noindex_taxonomies' ) ) );
	}

	/**
	 * Exclude noindex and password-protected posts before pagination.
	 *
	 * @param array $args Core query arguments.
	 * @return array
	 */
	public function posts( array $args ): array {
		$restriction = array(
			'relation' => 'OR',
			array(
				'key'     => Meta::ROBOTS,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => Meta::ROBOTS,
				'value'   => 'noindex',
				'compare' => 'NOT LIKE',
			),
		);
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Exclude noindex before pagination, preserving other restrictions.
		$args['meta_query']   = empty( $args['meta_query'] ) ? $restriction : array(
			'relation' => 'AND',
			$args['meta_query'],
			$restriction,
		); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to exclude noindex before core paginates.
		$args['has_password'] = false;
		/** Filters additional post IDs excluded from core sitemaps. */
		$excluded = (array) apply_filters( 'native_seo_sitemap_exclude', array() );
		if ( ! empty( $excluded ) ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Explicit developer-supplied exclusions only; the default does not add this query parameter.
			$args['post__not_in'] = array_unique( array_merge( $args['post__not_in'] ?? array(), array_map( 'absint', $excluded ) ) );
		}
		return $args;
	}

	/**
	 * Exclude noindex terms in both the count and entry queries, before pagination.
	 *
	 * @param array $args Core term query arguments.
	 * @return array
	 */
	public function terms( array $args ): array {
		$restriction = array(
			'relation' => 'OR',
			array(
				'key'     => Meta::ROBOTS,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => Meta::ROBOTS,
				'value'   => 'noindex',
				'compare' => 'NOT LIKE',
			),
		);
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The same restriction must apply before core counts and paginates terms.
		$args['meta_query'] = empty( $args['meta_query'] ) ? $restriction : array(
			'relation' => 'AND',
			$args['meta_query'],
			$restriction,
		);
		return $args;
	}

	/**
	 * Disable the author provider when author archives are noindex.
	 *
	 * @param mixed  $provider Core provider.
	 * @param string $name Provider name.
	 * @return mixed
	 */
	public function provider( $provider, string $name ) {
		$robots = (array) Options::get( 'robots' );
		return 'users' === $name && ! empty( $robots['noindex_author'] ) ? false : $provider;
	}

	/**
	 * Supply lastmod without replacing a value supplied by core.
	 *
	 * @param array    $entry Sitemap entry.
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public function entry( array $entry, \WP_Post $post ): array {
		if ( empty( $entry['lastmod'] ) ) {
			$entry['lastmod'] = get_post_modified_time( DATE_W3C, true, $post );
		}
		return $entry;
	}
}
