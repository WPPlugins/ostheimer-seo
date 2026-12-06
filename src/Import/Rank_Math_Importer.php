<?php
/**
 * Rank Math SEO importer.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Compatibility\Legacy_Sitemaps;
use Native_SEO\Meta;
use Native_SEO\Primary_Term;
use Native_SEO\Term_Meta;

/**
 * Copies per-post and per-term data from Rank Math SEO's `rank_math_*`
 * postmeta and termmeta, and its site settings.
 *
 * Imported per object: SEO title, meta description, canonical URL, robots
 * directives, the social image, and for posts the primary term. Rank Math's
 * rows are read only and never changed (ADR 0006, ADR 0030).
 */
final class Rank_Math_Importer implements Importer {

	/**
	 * Prefix of Rank Math SEO's primary term keys, followed by the taxonomy.
	 */
	public const PRIMARY_PREFIX = 'rank_math_primary_';

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'rank_math';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'Rank Math SEO';
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_source_active(): bool {
		return defined( 'RANK_MATH_VERSION' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function count(): int {
		return $this->post_count() + $this->term_count();
	}

	/**
	 * {@inheritDoc}
	 */
	public function has_site_settings(): bool {
		return Rank_Math_Settings::exist();
	}

	/**
	 * What the import leaves behind, for the import card.
	 */
	public function not_imported(): string {
		return __( 'redirections and the 404 monitor, focus keywords and SEO scores, separate social titles and descriptions, advanced robots (max-snippet and similar), schema per post and Rank Math Pro schema templates, analytics, and per-author settings. Ostheimer SEO has no field for them; they stay in Rank Math\'s tables and settings.', 'ostheimer-seo' );
	}

	/**
	 * Import one batch: posts first, then terms.
	 *
	 * @param int  $offset    Number of items already handled.
	 * @param int  $limit     Batch size.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 */
	public function run( int $offset, int $limit, bool $overwrite ): Batch_Result {
		if ( 0 === $offset ) {
			Rank_Math_Settings::run( $overwrite );
			// Rank Math serves the same sitemap URLs as Yoast SEO
			// (`sitemap_index.xml`, `{type}-sitemap{n}.xml`); from now on
			// they redirect to the core index (ADR 0024).
			Legacy_Sitemaps::enable();
		}

		$post_ids = $this->ids( 'post', $offset, $limit );
		update_meta_cache( 'post', $post_ids );

		$values = 0;
		foreach ( $post_ids as $post_id ) {
			$values += $this->import_post( $post_id, $overwrite );
		}

		$handled = count( $post_ids );
		if ( $handled < $limit ) {
			$term_ids = $this->ids( 'term', max( 0, $offset - $this->post_count() ), $limit - $handled );
			update_meta_cache( 'term', $term_ids );
			foreach ( $term_ids as $term_id ) {
				$values += $this->import_term( $term_id, $overwrite );
				++$handled;
			}
		}

		return new Batch_Result( $handled, $values, $handled < $limit );
	}

	/**
	 * Import one post.
	 *
	 * @param int  $post_id   Post ID.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 * @return int Number of meta values written.
	 */
	public function import_post( int $post_id, bool $overwrite ): int {
		$written  = 0;
		$written += $this->write_post( $post_id, Meta::TITLE, Placeholders::from_rank_math( $this->text( 'post', $post_id, 'rank_math_title' ) ), $overwrite );
		$written += $this->write_post( $post_id, Meta::DESCRIPTION, Placeholders::from_rank_math( $this->text( 'post', $post_id, 'rank_math_description' ) ), $overwrite );
		$written += $this->write_post( $post_id, Meta::CANONICAL, $this->text( 'post', $post_id, 'rank_math_canonical_url' ), $overwrite );
		$written += $this->write_post( $post_id, Meta::ROBOTS, Rank_Math_Values::robots( get_post_meta( $post_id, 'rank_math_robots', true ) ), $overwrite );
		$written += $this->import_image( $post_id, $overwrite );

		foreach ( get_object_taxonomies( (string) get_post_type( $post_id ), 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->public || ! $taxonomy->hierarchical ) {
				continue;
			}
			$id  = (int) $this->text( 'post', $post_id, self::PRIMARY_PREFIX . $taxonomy->name );
			$key = Primary_Term::key( $taxonomy->name );
			// Kept even when stale; Primary_Term::get() validates the assignment
			// before a saved value can affect breadcrumbs, titles or permalinks.
			if ( $id > 0 && ( $overwrite || ! get_post_meta( $post_id, $key, true ) ) ) {
				update_post_meta( $post_id, $key, $id );
				$written += (int) get_post_meta( $post_id, $key, true ) === $id ? 1 : 0;
			}
		}

		return $written;
	}

	/**
	 * The one social image Ostheimer SEO keeps per post.
	 *
	 * Rank Math prints `rank_math_facebook_image_id` and keeps the URL next
	 * to it; X uses the same image unless "Use Data from Facebook Tab" was
	 * switched off. The Facebook image wins, the X image is the fallback.
	 *
	 * @param int  $post_id   Post ID.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 */
	private function import_image( int $post_id, bool $overwrite ): int {
		// One image, two keys (see Social_Image).
		if ( Social_Image::is_protected( $post_id, $overwrite ) ) {
			return 0;
		}
		foreach ( array( 'facebook', 'twitter' ) as $network ) {
			$written = Social_Image::import(
				$post_id,
				(int) $this->text( 'post', $post_id, "rank_math_{$network}_image_id" ),
				$this->text( 'post', $post_id, "rank_math_{$network}_image" )
			);
			if ( null !== $written ) {
				return $written;
			}
		}

		return 0;
	}

	/**
	 * Import one term. Social images are not taken over: Ostheimer SEO prints
	 * no per-term image.
	 *
	 * @param int  $term_id   Term ID.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 * @return int Number of meta values written.
	 */
	public function import_term( int $term_id, bool $overwrite ): int {
		if ( ! get_term( $term_id ) instanceof \WP_Term ) {
			return 0;
		}

		$values = array(
			Meta::TITLE       => Placeholders::from_rank_math( $this->text( 'term', $term_id, 'rank_math_title' ) ),
			Meta::DESCRIPTION => Placeholders::from_rank_math( $this->text( 'term', $term_id, 'rank_math_description' ) ),
			Meta::CANONICAL   => $this->text( 'term', $term_id, 'rank_math_canonical_url' ),
			Meta::ROBOTS      => Rank_Math_Values::robots( get_term_meta( $term_id, 'rank_math_robots', true ) ),
		);

		$written = 0;
		foreach ( $values as $key => $value ) {
			if ( '' === $value || ( ! $overwrite && '' !== Term_Meta::get( $term_id, $key ) ) ) {
				continue;
			}
			if ( Term_Meta::set( $term_id, $key, $value ) ) {
				++$written;
			}
		}

		return $written;
	}

	/**
	 * Write one post value unless it is empty or must not overwrite an existing one.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $key       Ostheimer SEO meta key.
	 * @param mixed  $value     Value to store.
	 * @param bool   $overwrite Replace an existing value.
	 * @return int 1 when the field was imported, else 0.
	 */
	private function write_post( int $post_id, string $key, mixed $value, bool $overwrite ): int {
		if ( '' === $value || 0 === $value || null === $value ) {
			return 0;
		}
		if ( ! $overwrite && Meta::has( $post_id, $key ) ) {
			return 0;
		}

		return Meta::set( $post_id, $key, $value ) ? 1 : 0;
	}

	/**
	 * Read one scalar Rank Math value as a trimmed string.
	 *
	 * @param string $type `post` or `term`.
	 * @param int    $id   Object ID.
	 * @param string $key  Full meta key.
	 */
	private function text( string $type, int $id, string $key ): string {
		$value = get_metadata( $type, $id, $key, true );

		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/*
	 * Which objects carry data. Only the keys the importer reads make an
	 * object count: Rank Math also writes analysis rows
	 * (`rank_math_seo_score`, `rank_math_internal_links_processed`, …) on
	 * nearly every post, and those carry nothing to import. The key lists are
	 * written out in each prepare() call, so every value is a counted
	 * placeholder; keep the post lists and the term lists alike.
	 */

	/** Number of posts that carry importable Rank Math data. */
	private function post_count(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off admin query; WordPress has no API for "posts with any of these meta keys".
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT post_id ) FROM {$wpdb->postmeta} WHERE meta_key IN ( %s, %s, %s, %s, %s, %s, %s, %s ) OR meta_key LIKE %s",
				array( 'rank_math_title', 'rank_math_description', 'rank_math_canonical_url', 'rank_math_robots', 'rank_math_facebook_image', 'rank_math_facebook_image_id', 'rank_math_twitter_image', 'rank_math_twitter_image_id', $wpdb->esc_like( self::PRIMARY_PREFIX ) . '%' )
			)
		);
	}

	/** Number of terms that carry importable Rank Math data. */
	private function term_count(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off admin query; WordPress has no API for "terms with any of these meta keys".
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT term_id ) FROM {$wpdb->termmeta} WHERE meta_key IN ( %s, %s, %s, %s )",
				array( 'rank_math_title', 'rank_math_description', 'rank_math_canonical_url', 'rank_math_robots' )
			)
		);
	}

	/**
	 * IDs of objects with importable keys, in a stable order.
	 *
	 * Rank Math rows are never removed by the import, so offset paging is
	 * stable between batches (ADR 0006).
	 *
	 * @param string $type   `post` or `term`.
	 * @param int    $offset Offset.
	 * @param int    $limit  Batch size.
	 * @return int[]
	 */
	private function ids( string $type, int $offset, int $limit ): array {
		global $wpdb;

		if ( $limit <= 0 ) {
			return array();
		}

		if ( 'term' === $type ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off admin query; WordPress has no API for "terms with any of these meta keys".
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT term_id FROM {$wpdb->termmeta} WHERE meta_key IN ( %s, %s, %s, %s ) ORDER BY term_id ASC LIMIT %d, %d",
					array( 'rank_math_title', 'rank_math_description', 'rank_math_canonical_url', 'rank_math_robots', $offset, $limit )
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off admin query; WordPress has no API for "posts with any of these meta keys".
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ( %s, %s, %s, %s, %s, %s, %s, %s ) OR meta_key LIKE %s ORDER BY post_id ASC LIMIT %d, %d",
					array( 'rank_math_title', 'rank_math_description', 'rank_math_canonical_url', 'rank_math_robots', 'rank_math_facebook_image', 'rank_math_facebook_image_id', 'rank_math_twitter_image', 'rank_math_twitter_image_id', $wpdb->esc_like( self::PRIMARY_PREFIX ) . '%', $offset, $limit )
				)
			);
		}

		return array_map( 'intval', (array) $ids );
	}
}
