<?php
/**
 * Template placeholder conversion.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

/**
 * Converts other plugins' template variables into Ostheimer SEO placeholders.
 *
 * Ostheimer SEO uses `{name}` placeholders (ADR 0007). Yoast SEO uses `%%name%%`.
 */
final class Placeholders {

	/**
	 * Yoast SEO variable → Ostheimer SEO placeholder.
	 */
	private const YOAST = array(
		'%%title%%'            => '{title}',
		'%%sitename%%'         => '{sitename}',
		'%%sitedesc%%'         => '{tagline}',
		'%%sep%%'              => '{sep}',
		'%%excerpt%%'          => '{excerpt}',
		'%%excerpt_only%%'     => '{excerpt}',
		'%%page%%'             => '{page}',
		'%%date%%'             => '{date}',
		'%%modified%%'         => '{modified}',
		'%%name%%'             => '{author}',
		'%%category%%'         => '{category}',
		'%%primary_category%%' => '{category}',
		'%%term_title%%'       => '{term}',
		'%%searchphrase%%'     => '{search}',
		'%%currentyear%%'      => '{year}',
		'%%pt_single%%'        => '{post_type}',
		'%%pt_plural%%'        => '{post_type_plural}',
	);

	/**
	 * Convert a Yoast SEO template string.
	 *
	 * Known variables are mapped, unknown ones (custom fields, term
	 * descriptions, and so on) are dropped, and whitespace is collapsed.
	 *
	 * @param string $value Yoast template or plain text.
	 */
	public static function from_yoast( string $value ): string {
		$value = strtr( $value, self::YOAST );
		$value = preg_replace( '/%%[a-z0-9_-]+%%/i', '', $value ) ?? $value;
		$value = preg_replace( '/\s{2,}/u', ' ', $value ) ?? $value;

		return trim( $value );
	}
}
