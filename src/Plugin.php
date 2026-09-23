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

	/** Name of a known active SEO suite whose output should remain authoritative. */
	public static function conflicting_plugin(): string {
		foreach ( array(
			'WPSEO_VERSION'     => 'Yoast SEO',
			'RANK_MATH_VERSION' => 'Rank Math',
			'AIOSEO_VERSION'    => 'All in One SEO',
			'SEOPRESS_VERSION'  => 'SEOPress',
		) as $constant => $name ) {
			if ( defined( $constant ) ) {
				return $name;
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
