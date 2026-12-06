<?php
/**
 * Plugin bootstrap.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

use Native_SEO\Admin\Import_Controller;
use Native_SEO\Admin\Settings_Page;
use Native_SEO\Frontend\Open_Graph;
use Native_SEO\Frontend\Canonical;
use Native_SEO\Frontend\Robots;
use Native_SEO\Import\Importer;
use Native_SEO\Import\Rank_Math_Importer;
use Native_SEO\Import\Yoast_Importer;
use Native_SEO\Schema\Json_Ld;
use Native_SEO\Templates\Head;

/**
 * Wires the plugin's modules into WordPress. Runs once on `plugins_loaded`.
 */
final class Plugin {

	/**
	 * Guards against booting twice.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Boot the plugin.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( Meta::class, 'register' ), 20 );
		add_action( 'init', array( Term_Meta::class, 'register' ), 20 );
		add_action( 'init', array( Primary_Term::class, 'register' ), 20 );
		( new Admin\Taxonomy_Editor() )->register();
		( new Admin\Editor() )->register();
		( new Admin\Template_Preview() )->register();
		( new AI\Generator() )->register();
		( new AI\Models() )->register();
		( new AI\Connection() )->register();
		( new Indexing_Policy() )->register();
		// Also while another SEO suite is active: its deactivation is one of
		// the moments the stored rewrite rules are rebuilt (ADR 0030).
		Compatibility\Legacy_Sitemaps::register_rebuild_triggers();

		if ( '' === self::conflicting_plugin() ) {
			add_filter( 'post_link_category', array( Primary_Term::class, 'permalink_category' ), 10, 3 );
			( new Compatibility\AdSimple_Magazine() )->register();
			( new Compatibility\Legacy_Sitemaps() )->register();
			( new IndexNow() )->register();
			( new Head() )->register();
			( new Json_Ld() )->register();
			( new Open_Graph() )->register();
			( new Frontend\Sitemaps() )->register();
			( new Frontend\Breadcrumb_Output() )->register();

			$robots = new Robots();
			$robots->register();
			( new Canonical( $robots ) )->register();
		}

		if ( is_admin() ) {
			( new Settings_Page() )->register();
			( new Admin\AI_Settings() )->register();
			( new Import_Controller() )->register();
		}

		/**
		 * Fires after Ostheimer SEO has registered its hooks.
		 *
		 * @since 0.1.0
		 */
		do_action( 'native_seo_loaded' );
	}

	/**
	 * The SEO suites Ostheimer SEO steps aside for: the constant each defines
	 * while active, its name, and its wordpress.org directory slug (checked
	 * against the plugins API on 2026-11-12).
	 */
	public const SEO_SUITES = array(
		'WPSEO_VERSION'     => array( 'Yoast SEO', 'wordpress-seo' ),
		'RANK_MATH_VERSION' => array( 'Rank Math', 'seo-by-rank-math' ),
		'AIOSEO_VERSION'    => array( 'All in One SEO', 'all-in-one-seo-pack' ),
		'SEOPRESS_VERSION'  => array( 'SEOPress', 'wp-seopress' ),
	);

	/** Name of a known active SEO suite whose output should remain authoritative. */
	public static function conflicting_plugin(): string {
		foreach ( self::SEO_SUITES as $constant => $suite ) {
			if ( defined( $constant ) ) {
				return $suite[0];
			}
		}
		return '';
	}

	/**
	 * All registered importers, keyed by slug.
	 *
	 * @return array<string, Importer>
	 */
	public static function importers(): array {
		$importers = array(
			new Yoast_Importer(),
			new Rank_Math_Importer(),
		);

		/**
		 * Filters the list of available importers.
		 *
		 * @since 0.1.0
		 *
		 * @param Importer[] $importers Importer instances.
		 */
		$importers = apply_filters( 'native_seo_importers', $importers );

		$keyed = array();
		foreach ( $importers as $importer ) {
			if ( $importer instanceof Importer ) {
				$keyed[ $importer->slug() ] = $importer;
			}
		}

		return $keyed;
	}

	/**
	 * Look up one importer by slug.
	 *
	 * @param string $slug Importer slug, e.g. `yoast`.
	 */
	public static function importer( string $slug ): ?Importer {
		return self::importers()[ $slug ] ?? null;
	}
}
