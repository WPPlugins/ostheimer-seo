<?php
/**
 * Per-post SEO data stored in postmeta.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/**
 * Meta keys, registration and typed accessors for the plugin's postmeta.
 *
 * Every key starts with {@see Meta::PREFIX} so that uninstall can remove all
 * of them with one query (ADR 0004).
 */
final class Meta {

	/**
	 * Prefix shared by every meta key the plugin writes.
	 */
	public const PREFIX = '_native_seo_';

	/**
	 * SEO title. May contain template placeholders such as `{title}` (ADR 0007).
	 */
	public const TITLE = '_native_seo_title';

	/**
	 * Meta description. May contain template placeholders.
	 */
	public const DESCRIPTION = '_native_seo_description';

	/**
	 * Canonical URL override.
	 */
	public const CANONICAL = '_native_seo_canonical';

	/**
	 * Comma-separated robots directives, e.g. `noindex,nofollow`.
	 * Empty means "inherit the site defaults".
	 */
	public const ROBOTS = '_native_seo_robots';

	/**
	 * Attachment ID of the Open Graph image.
	 */
	public const OG_IMAGE_ID = '_native_seo_og_image_id';

	/**
	 * URL of the Open Graph image when it is not a media library attachment.
	 */
	public const OG_IMAGE_URL = '_native_seo_og_image_url';

	/**
	 * Directives accepted in {@see Meta::ROBOTS}.
	 */
	public const ROBOTS_DIRECTIVES = array( 'index', 'noindex', 'nofollow', 'noarchive', 'noimageindex', 'nosnippet' );

	/**
	 * Every meta key with its registration arguments.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function keys(): array {
		return array(
			self::TITLE        => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			self::DESCRIPTION  => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
			),
			self::CANONICAL    => array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'sanitize_url' ),
			),
			self::ROBOTS       => array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'sanitize_robots' ),
			),
			self::OG_IMAGE_ID  => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			self::OG_IMAGE_URL => array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'sanitize_url' ),
			),
		);
	}

	/**
	 * Register the meta keys for every post type. Hooked to `init`.
	 */
	public static function register(): void {
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			add_post_type_support( $type, 'custom-fields' );
		}
		foreach ( self::keys() as $key => $args ) {
			register_post_meta(
				'',
				$key,
				array(
					'type'              => $args['type'],
					'single'            => true,
					'default'           => 'integer' === $args['type'] ? 0 : '',
					'sanitize_callback' => $args['sanitize_callback'],
					'auth_callback'     => array( self::class, 'can_edit' ),
					'show_in_rest'      => true,
				)
			);
		}
	}

	/**
	 * Meta auth callback: only users who may edit the post may edit its SEO data.
	 *
	 * @param bool   $allowed   Unused, WordPress passes the current decision.
	 * @param string $meta_key  Unused.
	 * @param int    $object_id Post ID.
	 */
	public static function can_edit( $allowed, $meta_key, $object_id ): bool {
		return current_user_can( 'edit_post', (int) $object_id );
	}

	/**
	 * Read one value.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     One of the class constants.
	 * @return string|int Empty string (or 0 for integer keys) when unset.
	 */
	public static function get( int $post_id, string $key ): string|int {
		$value = get_post_meta( $post_id, $key, true );

		if ( 'integer' === ( self::keys()[ $key ]['type'] ?? 'string' ) ) {
			return (int) $value;
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Write one value. Empty values delete the row instead of storing "".
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     One of the class constants.
	 * @param mixed  $value   Value to store.
	 * @return bool Whether the stored value now equals the requested one. True
	 *              also when it already did, so callers can count fields rather
	 *              than database writes.
	 */
	public static function set( int $post_id, string $key, mixed $value ): bool {
		$sanitize = self::keys()[ $key ]['sanitize_callback'] ?? 'sanitize_text_field';
		$value    = call_user_func( $sanitize, $value );

		if ( '' === $value || 0 === $value || null === $value ) {
			delete_post_meta( $post_id, $key );

			return true;
		}

		if ( self::get( $post_id, $key ) === $value ) {
			return true;
		}

		return (bool) update_post_meta( $post_id, $key, $value );
	}

	/**
	 * Whether the post has a value for the key.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     One of the class constants.
	 */
	public static function has( int $post_id, string $key ): bool {
		$value = self::get( $post_id, $key );

		return '' !== $value && 0 !== $value;
	}

	/**
	 * Keep only known robots directives, de-duplicated, in canonical order.
	 *
	 * @param mixed $value Comma-separated string or array of directives.
	 */
	public static function sanitize_robots( mixed $value ): string {
		$tokens = is_array( $value ) ? $value : explode( ',', (string) $value );
		$tokens = array_map( static fn( $token ): string => strtolower( trim( (string) $token ) ), $tokens );
		$tokens = array_values( array_intersect( self::ROBOTS_DIRECTIVES, $tokens ) );

		// "index" and "noindex" are mutually exclusive; the explicit noindex wins.
		if ( in_array( 'noindex', $tokens, true ) ) {
			$tokens = array_values( array_diff( $tokens, array( 'index' ) ) );
		}

		return implode( ',', $tokens );
	}

	/**
	 * Sanitize a URL for storage.
	 *
	 * @param mixed $value Raw URL.
	 */
	public static function sanitize_url( mixed $value ): string {
		return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
	}
}
