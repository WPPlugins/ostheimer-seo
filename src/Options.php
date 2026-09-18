<?php
/**
 * The plugin's single option row.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

use Native_SEO\Templates\Templates;

/**
 * Reads, sanitizes and defaults the one array stored in `wp_options`.
 *
 * Every site-wide setting lives in this array (ADR 0004). Per-post data lives
 * in postmeta, see {@see Meta}.
 */
final class Options {

	/**
	 * Option name in `wp_options`.
	 */
	public const OPTION_NAME = 'native_seo_settings';

	/**
	 * Settings API option group.
	 */
	public const GROUP = 'native_seo';

	/**
	 * Site entity type: the site is run by an organization.
	 */
	public const ENTITY_ORGANIZATION = 'organization';

	/**
	 * Site entity type: the site is run by a person.
	 */
	public const ENTITY_PERSON = 'person';

	/**
	 * Site entity type: the site is a local business.
	 */
	public const ENTITY_LOCAL_BUSINESS = 'local_business';

	/**
	 * Default values. Every key that may appear in the option is listed here;
	 * unknown keys are dropped on save.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'entity_type'              => self::ENTITY_ORGANIZATION,
			'entity_name'              => '',
			'local_business'           => self::local_business_defaults(),
			'same_as'                  => array(),
			'schema_enabled'           => true,
			'separator'                => Templates::DEFAULT_SEPARATOR,
			'templates'                => Templates::defaults(),
			'og_fallback_image'        => 0,
			'schema_logo'              => 0,
			'robots'                   => self::robots_defaults(),
			'noindex_post_types'       => array(),
			'noindex_taxonomies'       => array(),
			'indexnow_enabled'         => false,
			'indexnow_key'             => '',
			'legacy_sitemap_redirects' => false, // Off until the Yoast SEO import turns it on (ADR 0024).
		);
	}

	/**
	 * LocalBusiness and its direct schema.org subtypes supported by the UI.
	 *
	 * @return string[]
	 */
	public static function local_business_types(): array {
		return array(
			'LocalBusiness',
			'AnimalShelter',
			'ArchiveOrganization',
			'AutomotiveBusiness',
			'ChildCare',
			'Dentist',
			'DryCleaningOrLaundry',
			'EmergencyService',
			'EmploymentAgency',
			'EntertainmentBusiness',
			'FinancialService',
			'FoodEstablishment',
			'GovernmentOffice',
			'HealthAndBeautyBusiness',
			'HomeAndConstructionBusiness',
			'InternetCafe',
			'LegalService',
			'Library',
			'LodgingBusiness',
			'MedicalBusiness',
			'ProfessionalService',
			'RadioStation',
			'RealEstateAgent',
			'RecyclingCenter',
			'SelfStorage',
			'ShoppingCenter',
			'SportsActivityLocation',
			'Store',
			'TelevisionStation',
			'TouristInformationCenter',
			'TravelAgency',
		);
	}

	/**
	 * The days of the week in schema.org's `DayOfWeek` spelling, Monday first.
	 *
	 * The lower-cased name is the storage key under `opening_hours`; the
	 * spelling as it stands is the `dayOfWeek` value in the graph.
	 *
	 * @return string[]
	 */
	public static function weekdays(): array {
		return array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
	}

	/**
	 * Empty local-business details for non-local sites and partial forms.
	 *
	 * `opening_hours` holds one list per weekday of up to two
	 * `array( 'opens' => 'HH:MM', 'closes' => 'HH:MM' )` windows; an empty
	 * list means closed that day.
	 *
	 * @return array<string, mixed>
	 */
	private static function local_business_defaults(): array {
		return array(
			'type'             => 'LocalBusiness',
			'telephone'        => '',
			'email'            => '',
			'street_address'   => '',
			'address_locality' => '',
			'address_region'   => '',
			'postal_code'      => '',
			'address_country'  => '',
			'area_served'      => '',
			'opening_hours'    => self::opening_hours_defaults(),
		);
	}

	/**
	 * Every weekday closed.
	 *
	 * @return array<string, array<int, array{opens: string, closes: string}>>
	 */
	private static function opening_hours_defaults(): array {
		return array_fill_keys( array_map( 'strtolower', self::weekdays() ), array() );
	}

	/**
	 * Defaults of the archive noindex rules, chosen to match Yoast SEO's own
	 * defaults so that a site migrating from it keeps its indexing state
	 * (ADR 0012 has the source of every value).
	 *
	 * @return array<string, bool>
	 */
	private static function robots_defaults(): array {
		return array(
			'noindex_author'      => false,
			'noindex_date'        => true,
			'noindex_search'      => true,
			'noindex_paged'       => false,
			'noindex_attachment'  => false,
			'redirect_attachment' => true,
			'noindex_404'         => true,
		);
	}

	/**
	 * The stored settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults = self::defaults();
		$all      = array_merge( $defaults, array_intersect_key( $stored, $defaults ) );

		// The templates are a tree, and it grows: a post type registered after
		// the settings were last saved has no stored slot. array_merge() would
		// hand back the stored tree as it is and leave that slot missing, so
		// this one key is merged slot by slot.
		$all[ Templates::OPTION_KEY ] = Templates::merge(
			$defaults[ Templates::OPTION_KEY ],
			$stored[ Templates::OPTION_KEY ] ?? array()
		);

		// Same reasoning as the templates above: a robots key added after the
		// row was last saved (an option row from before WP-03 has none of
		// them at all) must still come back with its default, not be missing.
		$all['robots'] = array_merge(
			$defaults['robots'],
			array_intersect_key( is_array( $stored['robots'] ?? null ) ? $stored['robots'] : array(), $defaults['robots'] )
		);

		$all['local_business'] = array_merge(
			$defaults['local_business'],
			array_intersect_key( is_array( $stored['local_business'] ?? null ) ? $stored['local_business'] : array(), $defaults['local_business'] )
		);

		return $all;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed Null for unknown keys.
	 */
	public static function get( string $key ): mixed {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Name of the site entity, falling back to the site title.
	 */
	public static function entity_name(): string {
		$name = (string) self::get( 'entity_name' );

		return '' !== $name ? $name : (string) get_bloginfo( 'name' );
	}

	/**
	 * Sanitize the raw form input. Registered as the Settings API callback.
	 *
	 * @param mixed $input Raw value from the form.
	 * @return array<string, mixed>
	 */
	public static function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = self::defaults();

		$type                    = isset( $input['entity_type'] ) && is_scalar( $input['entity_type'] ) ? (string) $input['entity_type'] : '';
		$clean['entity_type']    = in_array( $type, array( self::ENTITY_ORGANIZATION, self::ENTITY_PERSON, self::ENTITY_LOCAL_BUSINESS ), true )
			? $type
			: self::ENTITY_ORGANIZATION;
		$clean['local_business'] = self::sanitize_local_business( $input['local_business'] ?? array() );

		foreach ( array(
			'noindex_post_types' => Indexing_Policy::post_types(),
			'noindex_taxonomies' => Indexing_Policy::taxonomies(),
		) as $key => $known ) {
			$values        = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? array_filter( $input[ $key ], 'is_string' ) : array();
			$clean[ $key ] = array_values( array_intersect( $known, $values ) );
		}
		$clean['indexnow_enabled'] = ! empty( $input['indexnow_enabled'] );
		$stored                    = get_option( self::OPTION_NAME, array() );
		$key                       = is_array( $stored ) && is_string( $stored['indexnow_key'] ?? null ) ? $stored['indexnow_key'] : '';
		$clean['indexnow_key']     = $key;
		if ( $clean['indexnow_enabled'] && ! preg_match( '/^[a-zA-Z0-9-]{8,128}$/', $key ) ) {
			$clean['indexnow_key'] = wp_generate_password( 32, false, false );
		}

		$clean['entity_name']    = isset( $input['entity_name'] ) && is_scalar( $input['entity_name'] ) ? sanitize_text_field( (string) $input['entity_name'] ) : '';
		$clean['same_as']        = self::sanitize_url_list( $input['same_as'] ?? '' );
		$clean['schema_enabled'] = ! empty( $input['schema_enabled'] );

		$separator                  = is_scalar( $input['separator'] ?? null ) ? (string) $input['separator'] : '';
		$clean['separator']         = in_array( $separator, Templates::separators(), true ) ? $separator : Templates::DEFAULT_SEPARATOR;
		$clean['templates']         = Templates::sanitize( $input[ Templates::OPTION_KEY ] ?? array() );
		$clean['robots']            = self::sanitize_robots( is_array( $input['robots'] ?? null ) ? $input['robots'] : array() );
		$clean['schema_logo']       = self::sanitize_image_id( $input['schema_logo'] ?? self::get( 'schema_logo' ) );
		$clean['og_fallback_image'] = self::sanitize_image_id( $input['og_fallback_image'] ?? 0 );

		$clean['legacy_sitemap_redirects'] = ! empty( $input['legacy_sitemap_redirects'] );

		return $clean;
	}

	/**
	 * Keep only supported LocalBusiness details and schema types.
	 *
	 * @param mixed $input Raw local-business field group.
	 * @return array<string, mixed>
	 */
	private static function sanitize_local_business( mixed $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = self::local_business_defaults();
		$type  = is_scalar( $input['type'] ?? null ) ? (string) $input['type'] : '';

		if ( in_array( $type, self::local_business_types(), true ) ) {
			$clean['type'] = $type;
		}

		foreach ( array( 'telephone', 'street_address', 'address_locality', 'address_region', 'postal_code', 'area_served' ) as $key ) {
			$clean[ $key ] = is_scalar( $input[ $key ] ?? null ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
		}

		$clean['email'] = is_scalar( $input['email'] ?? null ) ? sanitize_email( (string) $input['email'] ) : '';

		$country = is_scalar( $input['address_country'] ?? null ) ? strtoupper( sanitize_text_field( (string) $input['address_country'] ) ) : '';
		if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
			$clean['address_country'] = $country;
		}

		$clean['opening_hours'] = self::sanitize_opening_hours( $input['opening_hours'] ?? array() );

		return $clean;
	}

	/**
	 * Keep up to two valid time windows per weekday, ordered by opening time.
	 *
	 * A window is kept only when both times are `HH:MM` on a 24-hour clock and
	 * the closing time is later than the opening time; a half-filled row is a
	 * closed slot, not an error. Windows that overlap an earlier one are
	 * dropped, so the stored day is always a sorted, non-overlapping list.
	 *
	 * @param mixed $input Raw `opening_hours` array from the form.
	 * @return array<string, array<int, array{opens: string, closes: string}>>
	 */
	private static function sanitize_opening_hours( mixed $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = self::opening_hours_defaults();

		foreach ( array_keys( $clean ) as $day ) {
			$rows    = is_array( $input[ $day ] ?? null ) ? array_slice( array_values( $input[ $day ] ), 0, 2 ) : array();
			$windows = array();

			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$opens  = self::sanitize_time( $row['opens'] ?? null );
				$closes = self::sanitize_time( $row['closes'] ?? null );
				if ( '' === $opens || '' === $closes || $opens >= $closes ) {
					continue;
				}
				$windows[] = array(
					'opens'  => $opens,
					'closes' => $closes,
				);
			}

			usort( $windows, static fn( array $a, array $b ): int => strcmp( $a['opens'], $b['opens'] ) );

			$kept = array();
			foreach ( $windows as $window ) {
				$previous = end( $kept );
				if ( false !== $previous && $window['opens'] < $previous['closes'] ) {
					continue;
				}
				$kept[] = $window;
			}

			$clean[ $day ] = $kept;
		}

		return $clean;
	}

	/**
	 * A time of day as `HH:MM`, or empty when the value is not one.
	 *
	 * Browsers send `HH:MM` from a time input; a hand-typed `8:00` or a value
	 * with seconds (`08:00:00`, which some browsers send when the step allows
	 * it) is normalised rather than rejected.
	 *
	 * @param mixed $value Raw time.
	 */
	private static function sanitize_time( mixed $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $value, $match ) ) {
			return '';
		}

		return sprintf( '%02d:%s', (int) $match[1], $match[2] );
	}

	/**
	 * Keep only the known robots toggles, each coerced to a checkbox boolean.
	 *
	 * @param array<string, mixed> $input Raw `robots` array from the form.
	 * @return array<string, bool>
	 */
	private static function sanitize_robots( array $input ): array {
		$clean = array();

		foreach ( array_keys( self::robots_defaults() ) as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}

		return $clean;
	}

	/**
	 * Keep an attachment ID only when it points at an existing image.
	 *
	 * WP-04: the fallback Open Graph image. A stale or deleted attachment
	 * (the media library item was removed after the setting was saved) falls
	 * back to "no fallback" rather than storing a dangling ID.
	 *
	 * @param mixed $value Raw attachment ID.
	 */
	private static function sanitize_image_id( mixed $value ): int {
		$id = is_scalar( $value ) ? absint( $value ) : 0;

		if ( $id <= 0 ) {
			return 0;
		}

		if ( 'attachment' !== get_post_type( $id ) ) {
			return 0;
		}

		$mime = get_post_mime_type( $id );

		return is_string( $mime ) && str_starts_with( $mime, 'image/' ) ? $id : 0;
	}

	/**
	 * Turn a newline-separated string (or an array) into a list of clean URLs.
	 *
	 * Lines without a scheme are accepted when they look like a domain and are
	 * upgraded to https. Everything else is dropped: on its own,
	 * `esc_url_raw()` would turn the line "not a url" into
	 * "http://not%20a%20url" rather than reject it.
	 *
	 * @param mixed $raw Textarea contents or an array of URLs.
	 * @return string[]
	 */
	private static function sanitize_url_list( mixed $raw ): array {
		$lines = is_array( $raw ) ? $raw : preg_split( '/[\r\n]+/', (string) $raw );
		$urls  = array();

		foreach ( (array) $lines as $line ) {
			$line = trim( (string) $line );

			if ( '' === $line ) {
				continue;
			}

			if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $line ) ) {
				if ( ! preg_match( '#^[a-z0-9-]+(?:\.[a-z0-9-]+)+(?:[/?\#]|$)#i', $line ) ) {
					continue;
				}
				$line = 'https://' . $line;
			}

			$url = esc_url_raw( $line, array( 'http', 'https' ) );

			if ( '' === $url || ! is_string( wp_parse_url( $url, PHP_URL_HOST ) ) ) {
				continue;
			}

			$urls[] = $url;
		}

		return array_values( array_unique( $urls ) );
	}
}
