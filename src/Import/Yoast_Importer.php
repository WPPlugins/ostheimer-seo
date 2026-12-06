<?php
/**
 * Yoast SEO importer.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Compatibility\Legacy_Sitemaps;
use Native_SEO\Meta;
use Native_SEO\Primary_Term;

/**
 * Copies per-post data from Yoast SEO's `_yoast_wpseo_*` postmeta.
 *
 * Imported: SEO title, meta description, canonical URL, robots directives,
 * Open Graph image. Yoast's rows are read only and never changed (ADR 0006).
 */
final class Yoast_Importer implements Importer {

	/**
	 * Prefix of every Yoast SEO postmeta key.
	 */
	public const META_PREFIX = '_yoast_wpseo_';

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'yoast';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'Yoast SEO';
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_source_active(): bool {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function count(): int {
		return $this->post_count() + count( Yoast_Terms::records() );
	}

	/** Number of source posts, before the term phase. */
	private function post_count(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off admin query; WordPress has no API for "posts with any meta key of this prefix".
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT post_id ) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( self::META_PREFIX ) . '%'
			)
		);

		return (int) $count;
	}

	/** Whether the source has site settings, even without per-post overrides. */
	public function has_site_settings(): bool {
		foreach ( array( 'wpseo_titles', 'wpseo_social', 'wpseo_taxonomy_meta' ) as $option ) {
			$value = get_option( $option, array() );
			if ( is_array( $value ) && ! empty( $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Import one batch of posts.
	 *
	 * @param int  $offset    Number of posts already handled.
	 * @param int  $limit     Batch size.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 */
	public function run( int $offset, int $limit, bool $overwrite ): Batch_Result {
		if ( 0 === $offset ) {
			Yoast_Settings::run( $overwrite );
			// The old sitemap URLs stay in search consoles for months; from
			// now on they redirect to the core index (ADR 0024).
			Legacy_Sitemaps::enable();
		}
		$post_ids = $this->post_ids( $offset, $limit );

		update_meta_cache( 'post', $post_ids );

		$values = 0;
		foreach ( $post_ids as $post_id ) {
			$values += $this->import_post( $post_id, $overwrite );
		}

		$handled = count( $post_ids );
		if ( $handled < $limit ) {
			$records = array_slice( Yoast_Terms::records(), max( 0, $offset - $this->post_count() ), $limit - $handled );
			foreach ( $records as $record ) {
				$values += Yoast_Terms::import( $record, $overwrite );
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
		$written = 0;

		$written += $this->write( $post_id, Meta::TITLE, Placeholders::from_yoast( $this->source( $post_id, 'title' ) ), $overwrite );
		$written += $this->write( $post_id, Meta::DESCRIPTION, Placeholders::from_yoast( $this->source( $post_id, 'metadesc' ) ), $overwrite );
		$written += $this->write( $post_id, Meta::CANONICAL, $this->source( $post_id, 'canonical' ), $overwrite );
		$written += $this->write( $post_id, Meta::ROBOTS, $this->robots( $post_id ), $overwrite );

		$written += $this->import_image( $post_id, $overwrite );

		foreach ( get_object_taxonomies( get_post_type( $post_id ), 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->public || ! $taxonomy->hierarchical ) {
				continue;
			}
			$id  = (int) $this->source( $post_id, 'primary_' . $taxonomy->name );
			$key = Primary_Term::key( $taxonomy->name );
			// Keep stale source choices too. Primary_Term::get() validates assignment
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
	 * Yoast stores the attachment ID (`opengraph-image-id`) and the URL
	 * (`opengraph-image`) side by side; the front end prefers the ID. One
	 * image in two keys on our side as well, see {@see Social_Image}.
	 *
	 * @param int  $post_id   Post ID.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 */
	private function import_image( int $post_id, bool $overwrite ): int {
		if ( Social_Image::is_protected( $post_id, $overwrite ) ) {
			return 0;
		}

		return (int) Social_Image::import( $post_id, (int) $this->source( $post_id, 'opengraph-image-id' ), $this->source( $post_id, 'opengraph-image' ) );
	}

	/**
	 * Translate Yoast's three robots fields into one directive string.
	 *
	 * Yoast stores noindex as `1`, an explicit index as `2`, nofollow as `1`,
	 * and the advanced directives as a comma-separated list.
	 *
	 * @param int $post_id Post ID.
	 */
	private function robots( int $post_id ): string {
		$directives = array();

		$noindex = $this->source( $post_id, 'meta-robots-noindex' );
		if ( '1' === $noindex ) {
			$directives[] = 'noindex';
		} elseif ( '2' === $noindex ) {
			$directives[] = 'index';
		}

		if ( '1' === $this->source( $post_id, 'meta-robots-nofollow' ) ) {
			$directives[] = 'nofollow';
		}

		foreach ( explode( ',', $this->source( $post_id, 'meta-robots-adv' ) ) as $token ) {
			$directives[] = trim( $token );
		}

		return Meta::sanitize_robots( $directives );
	}

	/**
	 * Write one value unless it is empty or must not overwrite an existing one.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $key       Ostheimer SEO meta key.
	 * @param mixed  $value     Value to store.
	 * @param bool   $overwrite Replace an existing value.
	 * @return int 1 when the field was imported, else 0.
	 */
	private function write( int $post_id, string $key, mixed $value, bool $overwrite ): int {
		if ( '' === $value || 0 === $value || null === $value ) {
			return 0;
		}

		if ( ! $overwrite && Meta::has( $post_id, $key ) ) {
			return 0;
		}

		return Meta::set( $post_id, $key, $value ) ? 1 : 0;
	}

	/**
	 * Read one Yoast meta value as a string.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $name    Key without the `_yoast_wpseo_` prefix.
	 */
	private function source( int $post_id, string $name ): string {
		$value = get_post_meta( $post_id, self::META_PREFIX . $name, true );

		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * IDs of posts that carry Yoast data, in a stable order.
	 *
	 * @param int $offset Offset.
	 * @param int $limit  Batch size.
	 * @return int[]
	 */
	private function post_ids( int $offset, int $limit ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off admin query; WordPress has no API for "posts with any meta key of this prefix".
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key LIKE %s ORDER BY post_id ASC LIMIT %d, %d",
				$wpdb->esc_like( self::META_PREFIX ) . '%',
				$offset,
				$limit
			)
		);

		return array_map( 'intval', (array) $ids );
	}
}
