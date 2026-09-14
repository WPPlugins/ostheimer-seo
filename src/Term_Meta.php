<?php
/**
 * SEO metadata owned by taxonomy terms.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/** Shares post field sanitizers without mixing post IDs and term IDs. */
final class Term_Meta {

	/** Register protected term fields through the WordPress metadata API. */
	public static function register(): void {
		foreach ( Meta::keys() as $key => $args ) {
			register_term_meta(
				'',
				$key,
				array(
					'type'              => $args['type'],
					'single'            => true,
					'sanitize_callback' => $args['sanitize_callback'],
					'auth_callback'     => array( self::class, 'can_edit' ),
					'show_in_rest'      => true,
				)
			);
		}
	}

	/**
	 * Authorize a term metadata change.
	 *
	 * @param bool   $allowed Prior decision.
	 * @param string $key Meta key.
	 * @param int    $id Term ID.
	 */
	public static function can_edit( $allowed, $key, $id ): bool {
		return current_user_can( 'edit_term', (int) $id );
	}

	/**
	 * Read a scalar field without falling back to Yoast.
	 *
	 * @param int    $id Term ID.
	 * @param string $key Meta key.
	 */
	public static function get( int $id, string $key ): string {
		$value = get_term_meta( $id, $key, true );
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Store a sanitized field, preserving the empty-means-inherit convention.
	 *
	 * @param int    $id Term ID.
	 * @param string $key Registered meta key.
	 * @param mixed  $value Value to save.
	 */
	public static function set( int $id, string $key, mixed $value ): bool {
		$fields = Meta::keys();
		if ( ! isset( $fields[ $key ] ) ) {
			return false;
		}
		$value = call_user_func( $fields[ $key ]['sanitize_callback'], $value );
		if ( '' === $value || 0 === $value ) {
			delete_term_meta( $id, $key );
			return true;
		}
		if ( self::get( $id, $key ) === (string) $value ) {
			return true;
		}
		$result = update_term_meta( $id, $key, wp_slash( $value ) );
		return ! is_wp_error( $result ) && false !== $result;
	}
}
