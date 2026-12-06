<?php
/**
 * Writing imported site settings into the main option row.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Options;
use Native_SEO\Templates\Templates;

/**
 * What every site-settings import shares: protect existing values unless
 * "Overwrite" is ticked, then store one sanitized option row (ADR 0004).
 */
final class Site_Settings {

	/**
	 * Merge imported settings into the stored row and save it.
	 *
	 * @param array<string, mixed> $candidate Imported values, in the shape of {@see Options::defaults()}.
	 * @param bool                 $overwrite Replace values Ostheimer SEO already has.
	 */
	public static function save( array $candidate, bool $overwrite ): void {
		$stored = get_option( Options::OPTION_NAME, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$merged = self::merge( $stored, $candidate, $overwrite );
		update_option( Options::OPTION_NAME, Options::sanitize( array_replace_recursive( Options::defaults(), $merged ) ) );
	}

	/**
	 * The template a fresh install uses for a slot, or '' when it has none.
	 *
	 * Both Yoast SEO and Rank Math SEO treat an empty stored title template
	 * as "use the generated default", whereas Ostheimer SEO treats it as
	 * "print nothing". The importers translate that distinction.
	 *
	 * @param string $slot Template slot, e.g. `front` or `post_type.post`.
	 * @param string $kind `title` or `description`.
	 */
	public static function default_template( string $slot, string $kind ): string {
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
	 * Whether Ostheimer SEO has a template slot for this kind at all.
	 *
	 * @param string $slot Template slot, e.g. `front` or `post_type.post`.
	 * @param string $kind `title` or `description`.
	 */
	public static function slot_exists( string $slot, string $kind ): bool {
		$value = Templates::defaults();
		foreach ( array_merge( explode( '.', $slot ), array( $kind ) ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return false;
			}
			$value = $value[ $segment ];
		}

		return is_string( $value );
	}

	/**
	 * Whether the source settings have at least one of the keys, empty or not.
	 *
	 * A setting the source has but leaves empty is a statement that "Overwrite"
	 * has to carry over (it clears the old value); only a setting the source
	 * lacks is left alone (review finding on PR #105, issue #107).
	 *
	 * @param array<string, mixed> $source Source settings.
	 * @param string[]             $keys   Keys to look for.
	 */
	public static function has_any( array $source, array $keys ): bool {
		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $source ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Put one template into the candidate tree, `post_type.post` as a path.
	 *
	 * @param array<string, mixed> $candidate Candidate settings, changed in place.
	 * @param string               $slot      Template slot.
	 * @param string               $kind      `title` or `description`.
	 * @param string               $value     Template.
	 */
	public static function add_template( array &$candidate, string $slot, string $kind, string $value ): void {
		$parts = explode( '.', $slot );
		if ( 2 === count( $parts ) ) {
			$candidate[ Templates::OPTION_KEY ][ $parts[0] ][ $parts[1] ][ $kind ] = $value;
		} else {
			$candidate[ Templates::OPTION_KEY ][ $slot ][ $kind ] = $value;
		}
	}

	/**
	 * Merge settings recursively, protecting existing scalar values.
	 *
	 * @param array $stored    Stored values.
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
