<?php
/**
 * Primary hierarchical taxonomy assignment.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/** Owns primary-term choices independently of the source SEO plugin. */
final class Primary_Term {

	/**
	 * Use the assigned primary category in WordPress's category permalink token.
	 *
	 * @param \WP_Term $category Core fallback category.
	 * @param array    $categories Assigned categories.
	 * @param \WP_Post $post Post whose permalink is being built.
	 */
	public static function permalink_category( \WP_Term $category, array $categories, \WP_Post $post ): \WP_Term {
		return self::get( $post->ID, 'category' ) ?? $category;
	}

	/** Register each public hierarchical taxonomy's primary-term field. */
	public static function register(): void {
		foreach ( get_taxonomies(
			array(
				'public'       => true,
				'hierarchical' => true,
			)
		) as $taxonomy ) {
			register_post_meta(
				'',
				self::key( $taxonomy ),
				array(
					'type'              => 'integer',
					'single'            => true,
					'default'           => 0,
					'sanitize_callback' => 'absint',
					'auth_callback'     => array( Meta::class, 'can_edit' ),
					'show_in_rest'      => true,
				)
			);
		}
	}

	/**
	 * Stable metadata key, preserving the registered taxonomy name.
	 *
	 * @param string $taxonomy Taxonomy name.
	 */
	public static function key( string $taxonomy ): string {
		return Meta::PREFIX . 'primary_' . $taxonomy;
	}

	/**
	 * Resolve only a primary term still assigned to this post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $taxonomy Taxonomy name.
	 */
	public static function get( int $post_id, string $taxonomy ): ?\WP_Term {
		$id = (int) get_post_meta( $post_id, self::key( $taxonomy ), true );
		if ( $id <= 0 || ! has_term( $id, $taxonomy, $post_id ) ) {
			return null;
		}
		$term = get_term( $id, $taxonomy );
		return $term instanceof \WP_Term ? $term : null;
	}
}
