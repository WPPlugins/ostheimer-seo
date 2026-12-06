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
 * Ostheimer SEO uses `{name}` placeholders (ADR 0007). Yoast SEO uses
 * `%%name%%`, Rank Math SEO `%name%` and `%name(arguments)%`.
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
	 * Rank Math SEO variable → Ostheimer SEO placeholder.
	 *
	 * Rank Math replaces `%seo_title%` and `%seo_description%` inside its
	 * templates by `%title%` and `%excerpt%` before it renders them
	 * (`Paper::get_from_options()`), so they map the same way here.
	 */
	private const RANK_MATH = array(
		'%title%'                  => '{title}',
		'%seo_title%'              => '{title}',
		'%sitename%'               => '{sitename}',
		'%sitedesc%'               => '{tagline}',
		'%sep%'                    => '{sep}',
		'%excerpt%'                => '{excerpt}',
		'%excerpt_only%'           => '{excerpt}',
		'%seo_description%'        => '{excerpt}',
		'%page%'                   => '{page}',
		'%date%'                   => '{date}',
		'%modified%'               => '{modified}',
		'%name%'                   => '{author}',
		'%post_author%'            => '{author}',
		'%category%'               => '{category}',
		'%primary_taxonomy_terms%' => '{category}',
		'%term%'                   => '{term}',
		'%search_query%'           => '{search}',
		'%currentyear%'            => '{year}',
		'%pt_single%'              => '{post_type}',
		'%pt_plural%'              => '{post_type_plural}',
	);

	/**
	 * Convert a Rank Math SEO template string.
	 *
	 * Known variables are mapped. Unknown ones — custom fields, term
	 * descriptions, focus keywords and the argument forms such as
	 * `%date(Y)%` or `%customfield(name)%` — are dropped, as the Yoast import
	 * drops its unknown variables (ADR 0007). A percent sign that does not
	 * open a variable name (`50% off`) stays.
	 *
	 * @param string $value Rank Math template or plain text.
	 */
	public static function from_rank_math( string $value ): string {
		$value = strtr( $value, self::RANK_MATH );
		$value = preg_replace( '/%[a-z][a-z0-9_-]*(?:\([^)%]*\))?%/i', '', $value ) ?? $value;
		$value = preg_replace( '/\s{2,}/u', ' ', $value ) ?? $value;

		return trim( $value );
	}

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
