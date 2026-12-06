<?php
/**
 * Pure conversions of Rank Math SEO values.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

use Native_SEO\Meta;
use Native_SEO\Options;
use Native_SEO\Templates\Templates;

/**
 * Turns the shapes Rank Math SEO stores into the shapes Ostheimer SEO stores.
 *
 * No WordPress function is called here, so every conversion is covered by the
 * unit suite. The shapes are the ones Rank Math SEO 1.0.282 writes; ADR 0030
 * lists the source file each one was read from.
 */
final class Rank_Math_Values {

	/**
	 * Rank Math business types below a supported LocalBusiness subtype,
	 * mapped to that subtype.
	 *
	 * Ostheimer SEO offers LocalBusiness and its direct schema.org subtypes
	 * (ADR 0023). Rank Math offers the deeper ones too; a restaurant is
	 * still a FoodEstablishment, so it keeps its address and opening hours
	 * instead of falling back to a plain Organization. Where schema.org
	 * lists a type under two parents, the first parent in Rank Math's own
	 * list wins. Values are Rank Math's stored keys: the label without
	 * spaces (`Helper::choices_business_types()`).
	 */
	private const LOCAL_BUSINESS_SUBTYPES = array(
		'AutoBodyShop'         => 'AutomotiveBusiness',
		'AutoDealer'           => 'AutomotiveBusiness',
		'AutoPartsStore'       => 'AutomotiveBusiness',
		'AutoRental'           => 'AutomotiveBusiness',
		'AutoRepair'           => 'AutomotiveBusiness',
		'AutoWash'             => 'AutomotiveBusiness',
		'GasStation'           => 'AutomotiveBusiness',
		'MotorcycleDealer'     => 'AutomotiveBusiness',
		'MotorcycleRepair'     => 'AutomotiveBusiness',
		'FireStation'          => 'EmergencyService',
		'Hospital'             => 'EmergencyService',
		'PoliceStation'        => 'EmergencyService',
		'AdultEntertainment'   => 'EntertainmentBusiness',
		'AmusementPark'        => 'EntertainmentBusiness',
		'ArtGallery'           => 'EntertainmentBusiness',
		'Casino'               => 'EntertainmentBusiness',
		'ComedyClub'           => 'EntertainmentBusiness',
		'MovieTheater'         => 'EntertainmentBusiness',
		'NightClub'            => 'EntertainmentBusiness',
		'AccountingService'    => 'FinancialService',
		'AutomatedTeller'      => 'FinancialService',
		'BankOrCreditUnion'    => 'FinancialService',
		'InsuranceAgency'      => 'FinancialService',
		'Bakery'               => 'FoodEstablishment',
		'BarOrPub'             => 'FoodEstablishment',
		'Brewery'              => 'FoodEstablishment',
		'CafeOrCoffeeShop'     => 'FoodEstablishment',
		'Distillery'           => 'FoodEstablishment',
		'FastFoodRestaurant'   => 'FoodEstablishment',
		'IceCreamShop'         => 'FoodEstablishment',
		'Restaurant'           => 'FoodEstablishment',
		'Winery'               => 'FoodEstablishment',
		'PostOffice'           => 'GovernmentOffice',
		'BeautySalon'          => 'HealthAndBeautyBusiness',
		'DaySpa'               => 'HealthAndBeautyBusiness',
		'HairSalon'            => 'HealthAndBeautyBusiness',
		'HealthClub'           => 'HealthAndBeautyBusiness',
		'NailSalon'            => 'HealthAndBeautyBusiness',
		'TattooParlor'         => 'HealthAndBeautyBusiness',
		'Electrician'          => 'HomeAndConstructionBusiness',
		'GeneralContractor'    => 'HomeAndConstructionBusiness',
		'HVACBusiness'         => 'HomeAndConstructionBusiness',
		'HousePainter'         => 'HomeAndConstructionBusiness',
		'Locksmith'            => 'HomeAndConstructionBusiness',
		'MovingCompany'        => 'HomeAndConstructionBusiness',
		'Plumber'              => 'HomeAndConstructionBusiness',
		'RoofingContractor'    => 'HomeAndConstructionBusiness',
		'Notary'               => 'LegalService',
		'BedAndBreakfast'      => 'LodgingBusiness',
		'Campground'           => 'LodgingBusiness',
		'Hostel'               => 'LodgingBusiness',
		'Hotel'                => 'LodgingBusiness',
		'Motel'                => 'LodgingBusiness',
		'Resort'               => 'LodgingBusiness',
		'SkiResort'            => 'LodgingBusiness',
		'CommunityHealth'      => 'MedicalBusiness',
		'Dermatology'          => 'MedicalBusiness',
		'DietNutrition'        => 'MedicalBusiness',
		'Emergency'            => 'MedicalBusiness',
		'Geriatric'            => 'MedicalBusiness',
		'Gynecologic'          => 'MedicalBusiness',
		'MedicalClinic'        => 'MedicalBusiness',
		'Optician'             => 'MedicalBusiness',
		'Pharmacy'             => 'MedicalBusiness',
		'Physician'            => 'MedicalBusiness',
		'BowlingAlley'         => 'SportsActivityLocation',
		'ExerciseGym'          => 'SportsActivityLocation',
		'GolfCourse'           => 'SportsActivityLocation',
		'PublicSwimmingPool'   => 'SportsActivityLocation',
		'SportsClub'           => 'SportsActivityLocation',
		'StadiumOrArena'       => 'SportsActivityLocation',
		'TennisComplex'        => 'SportsActivityLocation',
		'BikeStore'            => 'Store',
		'BookStore'            => 'Store',
		'ClothingStore'        => 'Store',
		'ComputerStore'        => 'Store',
		'ConvenienceStore'     => 'Store',
		'DepartmentStore'      => 'Store',
		'ElectronicsStore'     => 'Store',
		'Florist'              => 'Store',
		'FurnitureStore'       => 'Store',
		'GardenStore'          => 'Store',
		'GroceryStore'         => 'Store',
		'HardwareStore'        => 'Store',
		'HobbyShop'            => 'Store',
		'HomeGoodsStore'       => 'Store',
		'JewelryStore'         => 'Store',
		'LiquorStore'          => 'Store',
		'MensClothingStore'    => 'Store',
		'MobilePhoneStore'     => 'Store',
		'MovieRentalStore'     => 'Store',
		'MusicStore'           => 'Store',
		'OfficeEquipmentStore' => 'Store',
		'OutletStore'          => 'Store',
		'PawnShop'             => 'Store',
		'PetStore'             => 'Store',
		'ShoeStore'            => 'Store',
		'SportingGoodsStore'   => 'Store',
		'TireShop'             => 'Store',
		'ToyStore'             => 'Store',
		'WholesaleStore'       => 'Store',
	);

	/**
	 * One robots directive string from Rank Math's `rank_math_robots` array.
	 *
	 * Rank Math stores the chosen directives as a list (`index` or
	 * `noindex`, plus `nofollow`, `noarchive`, `noimageindex`,
	 * `nosnippet`). The list is an override of the post type default, so an
	 * explicit `index` is kept, as the Yoast import keeps Yoast's explicit
	 * "index" (ADR 0006). A comma-separated string is accepted too.
	 *
	 * @param mixed $value Stored value.
	 */
	public static function robots( mixed $value ): string {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		if ( ! is_array( $value ) ) {
			return '';
		}

		return Meta::sanitize_robots( array_values( array_filter( $value, 'is_string' ) ) );
	}

	/**
	 * Whether a stored robots value contains `noindex`.
	 *
	 * @param mixed $value Stored list or comma-separated string.
	 */
	public static function has_noindex( mixed $value ): bool {
		return in_array( 'noindex', explode( ',', self::robots( $value ) ), true );
	}

	/**
	 * Whether a Rank Math switch is on.
	 *
	 * A fresh install stores `on` and `off` (`Installer`); once Rank Math's
	 * settings screen saved the row, the switches are booleans. Both shapes
	 * were seen in the sandbox with the real plugin.
	 *
	 * @param mixed $value Stored value.
	 */
	public static function is_on( mixed $value ): bool {
		return 'on' === $value || true === $value;
	}

	/**
	 * The title separator, when the settings page offers it.
	 *
	 * Rank Math stores its choices as HTML entities (`&raquo;`) and also
	 * accepts a custom string; only a character the settings page offers is
	 * taken over.
	 *
	 * @param mixed $value Stored `title_separator`.
	 */
	public static function separator( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

		return in_array( $value, Templates::separators(), true ) ? $value : '';
	}

	/**
	 * The supported LocalBusiness type for a Rank Math business type, or ''
	 * when the type is no LocalBusiness (Organization, Corporation, NGO,
	 * MedicalOrganization and the other non-local branches).
	 *
	 * @param mixed $value Stored `local_business_type`.
	 */
	public static function business_type( mixed $value ): string {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}
		if ( in_array( $value, Options::local_business_types(), true ) ) {
			return $value;
		}

		return self::LOCAL_BUSINESS_SUBTYPES[ $value ] ?? '';
	}

	/**
	 * Opening hours by lower-cased weekday, from Rank Math's day/time rows.
	 *
	 * Rank Math stores one row per window (`day` `Monday`, `time`
	 * `09:00-17:00`) and allows several per day. Rows are kept in their
	 * order; {@see Options::sanitize()} afterwards keeps at most two valid,
	 * non-overlapping windows per day, the limit of the settings page.
	 *
	 * @param mixed $rows Stored `opening_hours`.
	 * @return array<string, array<int, array{opens: string, closes: string}>>
	 */
	public static function opening_hours( mixed $rows ): array {
		$hours = array_fill_keys( array_map( 'strtolower', Options::weekdays() ), array() );
		if ( ! is_array( $rows ) ) {
			return $hours;
		}
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! is_string( $row['day'] ?? null ) || ! is_string( $row['time'] ?? null ) ) {
				continue;
			}
			$day = strtolower( $row['day'] );
			if ( ! isset( $hours[ $day ] ) || ! preg_match( '/^\s*(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})\s*$/', $row['time'], $match ) ) {
				continue;
			}
			$hours[ $day ][] = array(
				'opens'  => $match[1],
				'closes' => $match[2],
			);
		}

		return $hours;
	}

	/**
	 * Social profile URLs: Facebook, the X handle, then the additional lines.
	 *
	 * Rank Math stores the Facebook page as a URL, the X account as a bare
	 * username, and further profiles as one URL per line.
	 *
	 * @param array<string, mixed> $titles The `rank-math-options-titles` array.
	 * @return string[]
	 */
	public static function profiles( array $titles ): array {
		$profiles = array();
		if ( is_string( $titles['social_url_facebook'] ?? null ) && '' !== trim( $titles['social_url_facebook'] ) ) {
			$profiles[] = trim( $titles['social_url_facebook'] );
		}
		$handle = is_string( $titles['twitter_author_names'] ?? null ) ? ltrim( trim( $titles['twitter_author_names'] ), '@' ) : '';
		if ( '' !== $handle ) {
			$profiles[] = 'https://x.com/' . rawurlencode( $handle );
		}
		$more = $titles['social_additional_profiles'] ?? '';
		$more = is_array( $more ) ? $more : preg_split( '/[\r\n]+/', is_string( $more ) ? $more : '' );
		foreach ( (array) $more as $line ) {
			if ( is_string( $line ) && '' !== trim( $line ) ) {
				$profiles[] = trim( $line );
			}
		}

		return $profiles;
	}
}
