<?php
/**
 * Opening hours as schema.org `OpeningHoursSpecification` nodes.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Schema;

use Native_SEO\Options;

/**
 * Turns the stored per-weekday time windows into the `openingHoursSpecification`
 * value of the LocalBusiness site entity (ADR 0023).
 *
 * Pure: no WordPress calls, so the unit suite covers it.
 */
final class Opening_Hours {

	/**
	 * Build the list of `OpeningHoursSpecification` nodes.
	 *
	 * Days that share the same window are grouped into one node whose
	 * `dayOfWeek` lists the days in Monday-first order, so "Monday to Friday
	 * 08:00–12:00 plus Monday to Wednesday 13:30–16:30" becomes two nodes
	 * rather than eight. Closed days produce nothing; an empty result means the
	 * property is left out of the entity.
	 *
	 * @param mixed $opening_hours Stored `opening_hours` group, see {@see Options::sanitize()}.
	 * @return array<int, array<string, mixed>>
	 */
	public static function specification( mixed $opening_hours ): array {
		if ( ! is_array( $opening_hours ) ) {
			return array();
		}

		$groups = array();

		foreach ( Options::weekdays() as $day ) {
			$windows = $opening_hours[ strtolower( $day ) ] ?? null;
			if ( ! is_array( $windows ) ) {
				continue;
			}

			foreach ( $windows as $window ) {
				if ( ! is_array( $window ) || ! is_string( $window['opens'] ?? null ) || ! is_string( $window['closes'] ?? null ) ) {
					continue;
				}
				$key = $window['opens'] . '-' . $window['closes'];
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'@type'     => 'OpeningHoursSpecification',
						'dayOfWeek' => array(),
						'opens'     => $window['opens'],
						'closes'    => $window['closes'],
					);
				}
				if ( ! in_array( $day, $groups[ $key ]['dayOfWeek'], true ) ) {
					$groups[ $key ]['dayOfWeek'][] = $day;
				}
			}
		}

		// Order the nodes by the first day and then by opening time, so the
		// output is stable whatever order the windows were stored in.
		$order = array_flip( Options::weekdays() );
		uasort(
			$groups,
			static function ( array $a, array $b ) use ( $order ): int {
				$by_day = $order[ $a['dayOfWeek'][0] ] <=> $order[ $b['dayOfWeek'][0] ];

				return 0 !== $by_day ? $by_day : strcmp( $a['opens'], $b['opens'] );
			}
		);

		return array_values( $groups );
	}
}
