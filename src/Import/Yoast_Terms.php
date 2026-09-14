<?php
/**
 * Read-only Yoast taxonomy import.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Meta;
use Native_SEO\Term_Meta;

/** Iterates the legacy serialized source in a stable taxonomy/ID order. */
final class Yoast_Terms {

	/**
	 * Existing terms that have source data. Loading the serialized source is unavoidable.
	 *
	 * @return array<int,array{id:int,values:array}>
	 */
	public static function records(): array {
		$source = get_option( 'wpseo_taxonomy_meta', array() );
		$rows   = array();
		if ( ! is_array( $source ) ) {
			return $rows;
		}
		ksort( $source );
		foreach ( $source as $taxonomy => $terms ) {
			if ( ! is_string( $taxonomy ) || ! taxonomy_exists( $taxonomy ) || ! is_array( $terms ) ) {
				continue;
			}
			ksort( $terms, SORT_NUMERIC );
			foreach ( $terms as $id => $values ) {
				if ( is_array( $values ) && get_term( (int) $id, $taxonomy ) instanceof \WP_Term ) {
					$rows[] = array(
						'id'     => (int) $id,
						'values' => $values,
					);
				}
			}
		}
		return $rows;
	}

	/**
	 * Import one term, retaining existing destination edits unless overwrite is explicit.
	 *
	 * @param array $record Source record.
	 * @param bool  $overwrite Replace existing destination values.
	 */
	public static function import( array $record, bool $overwrite ): int {
		$written = 0;
		foreach ( array(
			'wpseo_title'     => Meta::TITLE,
			'wpseo_desc'      => Meta::DESCRIPTION,
			'wpseo_canonical' => Meta::CANONICAL,
			'wpseo_noindex'   => Meta::ROBOTS,
		) as $source => $key ) {
			$value = $record['values'][ $source ] ?? '';
			if ( ! is_scalar( $value ) || '' === (string) $value || ( ! $overwrite && '' !== Term_Meta::get( $record['id'], $key ) ) ) {
				continue;
			}
			$value = (string) $value;
			if ( Meta::ROBOTS === $key ) {
				$value = array(
					'noindex' => 'noindex',
					'index'   => 'index',
				)[ $value ] ?? '';
			} elseif ( Meta::TITLE === $key || Meta::DESCRIPTION === $key ) {
				$value = Placeholders::from_yoast( $value );
			}
			if ( '' !== $value && Term_Meta::set( $record['id'], $key, $value ) ) {
				++$written;
			}
		}
		return $written;
	}
}
