<?php
/**
 * Settings → Ostheimer SEO.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

use Native_SEO\Options;
use Native_SEO\Plugin;
use Native_SEO\Templates\Templates;

/**
 * The plugin's only admin screen, built on the Settings API.
 */
final class Settings_Page {

	/**
	 * Menu slug and Settings API page.
	 */
	public const SLUG = 'native-seo';

	/**
	 * Hook suffix `add_menu_page()` returns, so assets load only here.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Hook into the admin.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'legacy_url' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the page under Settings.
	 */
	public function add_menu(): void {
		$this->hook_suffix = (string) add_menu_page(
			__( 'Ostheimer SEO', 'ostheimer-seo' ),
			__( 'Ostheimer SEO', 'ostheimer-seo' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-search',
			80
		);
	}

	/** Keep existing bookmarks working after moving to the main menu. */
	public function legacy_url(): void {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation, not a settings change.
		if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || 'native-seo' !== $_GET['page'] ) {
			return;
		}
		$args = array( 'page' => 'native-seo' );
		foreach ( array( 'settings-updated', 'native_seo_import', '_wpnonce', 'posts', 'values' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve only escaped navigation parameters; the destination verifies notices separately.
			if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This does not authorize any action.
				$args[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
			}
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Load the media picker only on this screen (WP-04): the settings page is
	 * the only admin screen the plugin adds anything to, and this is its only
	 * script.
	 *
	 * @param string $hook_suffix The current admin screen.
	 */
	public function enqueue_assets( $hook_suffix ): void {
		if ( '' === $this->hook_suffix || ! in_array( $hook_suffix, array( $this->hook_suffix, 'admin_page_native-seo', 'settings_page_native-seo' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'native-seo-admin', plugins_url( 'assets/css/admin.css', NATIVE_SEO_FILE ), array(), NATIVE_SEO_VERSION );
		wp_enqueue_script( 'native-seo-settings', plugins_url( 'assets/js/settings.js', NATIVE_SEO_FILE ), array( 'wp-api-fetch' ), NATIVE_SEO_VERSION, true );
		wp_enqueue_script( 'native-seo-ai-settings', plugins_url( 'assets/js/ai-settings.js', NATIVE_SEO_FILE ), array( 'wp-api-fetch', 'wp-i18n' ), NATIVE_SEO_VERSION, true );
		wp_set_script_translations( 'native-seo-ai-settings', 'ostheimer-seo' );
		wp_enqueue_media();

		wp_enqueue_script(
			'native-seo-settings-media',
			plugins_url( 'assets/js/settings-media.js', NATIVE_SEO_FILE ),
			array(),
			NATIVE_SEO_VERSION,
			true
		);
	}

	/**
	 * Register the option, its sections and fields.
	 */
	public function register_settings(): void {
		register_setting(
			Options::GROUP,
			Options::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Options::class, 'sanitize' ),
				'default'           => Options::defaults(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			'native_seo_site',
			__( 'Site representation', 'ostheimer-seo' ),
			array( $this, 'section_site' ),
			self::SLUG
		);

		add_settings_field(
			'entity_type',
			__( 'This site represents', 'ostheimer-seo' ),
			array( $this, 'field_entity_type' ),
			self::SLUG,
			'native_seo_site'
		);

		add_settings_field(
			'entity_name',
			__( 'Name', 'ostheimer-seo' ),
			array( $this, 'field_entity_name' ),
			self::SLUG,
			'native_seo_site',
			array( 'label_for' => 'native_seo_entity_name' )
		);

		add_settings_field(
			'local_business',
			__( 'Local business details', 'ostheimer-seo' ),
			array( $this, 'field_local_business' ),
			self::SLUG,
			'native_seo_site'
		);

		add_settings_field(
			'same_as',
			__( 'Profiles', 'ostheimer-seo' ),
			array( $this, 'field_same_as' ),
			self::SLUG,
			'native_seo_site',
			array( 'label_for' => 'native_seo_same_as' )
		);

		add_settings_section(
			'native_seo_templates',
			__( 'Titles and descriptions', 'ostheimer-seo' ),
			array( $this, 'section_templates' ),
			self::SLUG
		);

		add_settings_field(
			'separator',
			__( 'Separator', 'ostheimer-seo' ),
			array( $this, 'field_separator' ),
			self::SLUG,
			'native_seo_templates',
			array( 'label_for' => 'native_seo_separator' )
		);

		add_settings_field(
			'templates',
			__( 'Templates', 'ostheimer-seo' ),
			array( $this, 'field_templates' ),
			self::SLUG,
			'native_seo_templates'
		);

		add_settings_section(
			'native_seo_output',
			__( 'Output', 'ostheimer-seo' ),
			'__return_null',
			self::SLUG
		);

		add_settings_field(
			'schema_enabled',
			__( 'Structured data', 'ostheimer-seo' ),
			array( $this, 'field_schema_enabled' ),
			self::SLUG,
			'native_seo_output'
		);

		add_settings_field(
			'og_fallback_image',
			__( 'Fallback social image', 'ostheimer-seo' ),
			array( $this, 'field_og_fallback_image' ),
			self::SLUG,
			'native_seo_output'
		);

		add_settings_section(
			'native_seo_indexing',
			__( 'Indexing', 'ostheimer-seo' ),
			array( $this, 'section_indexing' ),
			self::SLUG
		);

		add_settings_field(
			'robots_author',
			__( 'Author archives', 'ostheimer-seo' ),
			array( $this, 'field_robots_author' ),
			self::SLUG,
			'native_seo_indexing'
		);

		add_settings_field(
			'robots_date',
			__( 'Date archives', 'ostheimer-seo' ),
			array( $this, 'field_robots_date' ),
			self::SLUG,
			'native_seo_indexing'
		);

		add_settings_field(
			'robots_search',
			__( 'Search results', 'ostheimer-seo' ),
			array( $this, 'field_robots_search' ),
			self::SLUG,
			'native_seo_indexing'
		);

		add_settings_field(
			'robots_paged',
			__( 'Paged archives', 'ostheimer-seo' ),
			array( $this, 'field_robots_paged' ),
			self::SLUG,
			'native_seo_indexing'
		);

		add_settings_field(
			'robots_attachment',
			__( 'Attachment pages', 'ostheimer-seo' ),
			array( $this, 'field_robots_attachment' ),
			self::SLUG,
			'native_seo_indexing'
		);

		add_settings_field(
			'robots_404',
			__( 'Not found (404)', 'ostheimer-seo' ),
			array( $this, 'field_robots_404' ),
			self::SLUG,
			'native_seo_indexing'
		);

		add_settings_field(
			'legacy_sitemap_redirects',
			__( 'Old sitemap URLs', 'ostheimer-seo' ),
			array( $this, 'field_legacy_sitemap_redirects' ),
			self::SLUG,
			'native_seo_indexing'
		);
	}

	/**
	 * Anchor and one-line subtitle of each section this class registers.
	 *
	 * The anchors are targets of the section navigation and of bookmarks;
	 * like `#native-seo-import` and `#native-seo-ai` (which the editors link
	 * to), they never change.
	 *
	 * @return array<string, array{anchor: string, subtitle: string}> Section ID => card details.
	 */
	private function section_cards(): array {
		return array(
			'native_seo_site'      => array(
				'anchor'   => 'native-seo-site',
				'subtitle' => __( 'Who is behind this website', 'ostheimer-seo' ),
			),
			'native_seo_templates' => array(
				'anchor'   => 'native-seo-templates',
				'subtitle' => __( 'Titles and meta descriptions for every kind of page', 'ostheimer-seo' ),
			),
			'native_seo_output'    => array(
				'anchor'   => 'native-seo-output',
				'subtitle' => __( 'Structured data and social sharing', 'ostheimer-seo' ),
			),
			'native_seo_indexing'  => array(
				'anchor'   => 'native-seo-indexing',
				'subtitle' => __( 'What search engines may index', 'ostheimer-seo' ),
			),
		);
	}

	/**
	 * Every Settings API section registered for this page, in registration
	 * order, including sections other components add later.
	 *
	 * @return array<string, array<string, mixed>> Section ID => section.
	 */
	private function sections(): array {
		global $wp_settings_sections;

		$sections = $wp_settings_sections[ self::SLUG ] ?? array();

		return is_array( $sections ) ? $sections : array();
	}

	/**
	 * Anchor of a section's card: the fixed one for the plugin's own sections,
	 * one derived from the section ID for any other.
	 *
	 * @param string $section_id Settings API section ID.
	 */
	private function section_anchor( string $section_id ): string {
		$cards = $this->section_cards();
		if ( isset( $cards[ $section_id ] ) ) {
			return $cards[ $section_id ]['anchor'];
		}

		return 'native-seo-' . str_replace( '_', '-', sanitize_key( (string) preg_replace( '/^native_seo_/', '', $section_id ) ) );
	}

	/**
	 * Render the page.
	 *
	 * Layout (ADR 0027): brand bar with the one `h1`, a compact header, a
	 * status strip of facts, the section navigation, then numbered cards with
	 * a fact column beside them. Each registered Settings API section is
	 * rendered into its own card with `do_settings_fields()`, so a field or a
	 * section added later appears without changes here. The settings form,
	 * the import forms and the AI form stay separate forms.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$sections  = $this->sections();
		$importers = $this->importer_summaries();
		$number    = 0;
		?>
		<div class="wrap native-seo-settings native-seo-app">
			<div class="native-seo-topbar">
				<h1 class="native-seo-brand">
					<span class="native-seo-mark" aria-hidden="true"><svg viewBox="0 0 256 256" width="42" height="42" focusable="false"><rect width="256" height="256" rx="72" fill="#071525"/><path d="M58 190 L58 78 L138 190 L138 78 L200 128" stroke="#6d38e8" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" fill="none"/><g fill="#6d38e8"><circle cx="58" cy="190" r="17"/><circle cx="58" cy="78" r="17"/><circle cx="138" cy="190" r="17"/><circle cx="138" cy="78" r="17"/></g><circle cx="200" cy="128" r="20" fill="#f45f4a"/></svg></span>
					<span class="native-seo-wordmark"><span class="native-seo-wordmark__company">Ostheimer</span> <span class="native-seo-wordmark__product">SEO</span></span>
				</h1>
				<span class="native-seo-chip">
					<?php
					/* translators: %s: plugin version number, e.g. 1.4.1. */
					echo esc_html( sprintf( __( 'Version %s', 'ostheimer-seo' ), NATIVE_SEO_VERSION ) );
					?>
				</span>
			</div>

			<div class="native-seo-hero">
				<div class="native-seo-hero__copy">
					<p class="native-seo-eyebrow"><?php esc_html_e( 'Technical SEO and AI visibility', 'ostheimer-seo' ); ?></p>
					<p class="native-seo-hero__headline">
						<?php esc_html_e( 'Your search appearance, automatically.', 'ostheimer-seo' ); ?>
						<span><?php esc_html_e( 'Templates for the site, the editor for single pages.', 'ostheimer-seo' ); ?></span>
					</p>
				</div>
				<ul class="native-seo-hero__facts">
					<li><?php esc_html_e( 'No account required', 'ostheimer-seo' ); ?></li>
					<li><?php esc_html_e( 'No tracking', 'ostheimer-seo' ); ?></li>
					<li><?php esc_html_e( 'External services only with consent', 'ostheimer-seo' ); ?></li>
				</ul>
			</div>
			<hr class="wp-header-end">

			<?php $this->render_status(); ?>
			<?php if ( '' !== Plugin::conflicting_plugin() ) : ?>
				<p class="native-seo-callout"><?php esc_html_e( 'Another SEO plugin is active. Ostheimer SEO keeps its frontend output paused to prevent duplicate tags. Import your data, then deactivate the other SEO plugin.', 'ostheimer-seo' ); ?></p>
			<?php endif; ?>
			<?php $this->import_notice(); ?>

			<nav class="native-seo-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'ostheimer-seo' ); ?>">
				<?php foreach ( $sections as $section_id => $section ) : ?>
					<a href="#<?php echo esc_attr( $this->section_anchor( (string) $section_id ) ); ?>"><?php echo esc_html( (string) ( $section['title'] ?? '' ) ); ?></a>
				<?php endforeach; ?>
				<a href="#native-seo-import"><?php esc_html_e( 'Import', 'ostheimer-seo' ); ?></a>
				<a href="#native-seo-ai"><?php esc_html_e( 'AI assistance', 'ostheimer-seo' ); ?></a>
			</nav>

			<div class="native-seo-layout">
				<div class="native-seo-main">
					<form action="options.php" method="post" class="native-seo-form">
						<?php
						settings_fields( Options::GROUP );
						foreach ( $sections as $section ) {
							$this->render_section_card( $section, ++$number );
						}
						?>
						<div class="native-seo-form-footer">
							<p><?php esc_html_e( 'Saves the settings above. Import and AI assistance have their own buttons.', 'ostheimer-seo' ); ?></p>
							<?php submit_button(); ?>
						</div>
					</form>

					<section id="native-seo-import" class="native-seo-card" tabindex="-1">
						<?php Card::header( ++$number, __( 'Import', 'ostheimer-seo' ), __( 'Copy SEO data from another plugin', 'ostheimer-seo' ) ); ?>
						<?php $this->render_importers( $importers ); ?>
					</section>

					<?php ( new AI_Settings() )->render( ++$number ); ?>
				</div>

				<?php $this->render_glance( $importers ); ?>
			</div>

			<div class="native-seo-footer">
				<span>Ostheimer SEO <b><?php echo esc_html( NATIVE_SEO_VERSION ); ?></b></span>
				<span>
					<?php
					// The one review line (ADR 0031): a plain sentence with a link, only on this page.
					printf(
						/* translators: 1: opening link tag to the plugin's review form on WordPress.org, 2: closing link tag. */
						esc_html__( 'Is Ostheimer SEO useful to you? %1$sA review on WordPress.org%2$s helps others find it.', 'ostheimer-seo' ),
						'<a href="' . esc_url( 'https://wordpress.org/support/plugin/ostheimer-seo/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">',
						'</a>'
					);
					?>
				</span>
			</div>
		</div>
		<?php
	}

	/**
	 * One registered Settings API section as a numbered card.
	 *
	 * The same parts `do_settings_sections()` prints — title, the section's
	 * callback, its fields in a form table — inside the card markup.
	 *
	 * @param array<string, mixed> $section Section as stored by `add_settings_section()`.
	 * @param int                  $number  Position of the card on the page.
	 */
	private function render_section_card( array $section, int $number ): void {
		global $wp_settings_fields;

		$id    = (string) ( $section['id'] ?? '' );
		$cards = $this->section_cards();
		?>
		<section id="<?php echo esc_attr( $this->section_anchor( $id ) ); ?>" class="native-seo-card native-seo-settings-section" tabindex="-1">
			<?php Card::header( $number, (string) ( $section['title'] ?? '' ), $cards[ $id ]['subtitle'] ?? '' ); ?>
			<div class="native-seo-card__intro"><?php $this->section_intro( $section ); ?></div>
			<?php if ( ! empty( $wp_settings_fields[ self::SLUG ][ $id ] ) ) : ?>
				<table class="form-table" role="presentation">
					<?php do_settings_fields( self::SLUG, $id ); ?>
				</table>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * The section's own intro, printed by its Settings API callback exactly
	 * as `do_settings_sections()` would. Prints nothing for `__return_null`,
	 * which leaves the wrapper empty and hidden by CSS.
	 *
	 * @param array<string, mixed> $section Section as stored by `add_settings_section()`.
	 */
	private function section_intro( array $section ): void {
		$callback = $section['callback'] ?? null;
		if ( is_callable( $callback ) ) {
			call_user_func( $callback, $section );
		}
	}

	/**
	 * The status strip: what WordPress itself does about indexing and the XML
	 * sitemap on this site. Facts only, no rating.
	 */
	private function render_status(): void {
		$sitemap = wp_sitemaps_get_server()->sitemaps_enabled() ? get_sitemap_url( 'index' ) : false;
		?>
		<dl class="native-seo-status">
			<div class="native-seo-status__item">
				<dt><?php esc_html_e( 'Search engines', 'ostheimer-seo' ); ?></dt>
				<dd>
					<?php if ( (bool) get_option( 'blog_public' ) ) : ?>
						<?php esc_html_e( 'WordPress allows search engines to index this site.', 'ostheimer-seo' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'WordPress asks search engines not to index this site.', 'ostheimer-seo' ); ?>
						<a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Change this in Settings → Reading', 'ostheimer-seo' ); ?></a>
					<?php endif; ?>
				</dd>
			</div>
			<div class="native-seo-status__item">
				<dt><?php esc_html_e( 'XML sitemap', 'ostheimer-seo' ); ?></dt>
				<dd>
					<?php
					if ( is_string( $sitemap ) && '' !== $sitemap ) :
						printf(
							/* translators: %s: link to the sitemap index, showing its path, e.g. /wp-sitemap.xml. */
							esc_html__( 'WordPress publishes the sitemap index at %s.', 'ostheimer-seo' ),
							'<a href="' . esc_url( $sitemap ) . '">' . esc_html( wp_make_link_relative( $sitemap ) ) . '</a>'
						);
						?>
					<?php else : ?>
						<?php esc_html_e( 'WordPress publishes no XML sitemap on this site.', 'ostheimer-seo' ); ?>
					<?php endif; ?>
				</dd>
			</div>
		</dl>
		<?php
	}

	/**
	 * The fact column: saved settings the page already knows, and what the
	 * import card found. Reads options only; the importer counts are the
	 * ones the import card prints, computed once.
	 *
	 * @param array<int, array{importer: \Native_SEO\Import\Importer, count: int, site_settings: bool}> $importers Importer summaries.
	 */
	private function render_glance( array $importers ): void {
		$on       = _x( 'On', 'setting state', 'ostheimer-seo' );
		$off      = _x( 'Off', 'setting state', 'ostheimer-seo' );
		$entities = array(
			Options::ENTITY_ORGANIZATION   => __( 'An organization', 'ostheimer-seo' ),
			Options::ENTITY_LOCAL_BUSINESS => __( 'A local business', 'ostheimer-seo' ),
			Options::ENTITY_PERSON         => __( 'A person', 'ostheimer-seo' ),
		);
		$facts    = array(
			array( __( 'This site represents', 'ostheimer-seo' ), $entities[ (string) Options::get( 'entity_type' ) ] ?? $entities[ Options::ENTITY_ORGANIZATION ] ),
			array( __( 'Structured data', 'ostheimer-seo' ), Options::get( 'schema_enabled' ) ? $on : $off ),
			array( __( 'Old sitemap URLs', 'ostheimer-seo' ), Options::get( 'legacy_sitemap_redirects' ) ? __( 'Redirected', 'ostheimer-seo' ) : __( 'Not redirected', 'ostheimer-seo' ) ),
			array( 'IndexNow', Options::get( 'indexnow_enabled' ) ? $on : $off ),
			array( __( 'AI suggestions', 'ostheimer-seo' ), \Native_SEO\AI\Generator::settings()['enabled'] ? $on : $off ),
		);
		foreach ( $importers as $summary ) {
			if ( $summary['count'] > 0 ) {
				/* translators: %s: number of posts and terms. */
				$found = sprintf( _n( '%s item', '%s items', $summary['count'], 'ostheimer-seo' ), number_format_i18n( $summary['count'] ) );
			} else {
				$found = $summary['site_settings'] ? __( 'Site settings only', 'ostheimer-seo' ) : __( 'None found', 'ostheimer-seo' );
			}
			/* translators: %s: source plugin name, e.g. Yoast SEO. */
			$facts[] = array( sprintf( __( '%s data', 'ostheimer-seo' ), $summary['importer']->label() ), $found );
		}
		$sitemap = wp_sitemaps_get_server()->sitemaps_enabled() ? get_sitemap_url( 'index' ) : false;
		?>
		<aside class="native-seo-aside" aria-labelledby="native-seo-glance-title">
			<div class="native-seo-card native-seo-glance">
				<h2 id="native-seo-glance-title"><?php esc_html_e( 'At a glance', 'ostheimer-seo' ); ?></h2>
				<p class="native-seo-card__subtitle"><?php esc_html_e( 'Your saved settings', 'ostheimer-seo' ); ?></p>
				<dl class="native-seo-facts">
					<?php foreach ( $facts as $fact ) : ?>
						<div>
							<dt><?php echo esc_html( $fact[0] ); ?></dt>
							<dd><?php echo esc_html( $fact[1] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
				<ul class="native-seo-glance__links">
					<?php if ( is_string( $sitemap ) && '' !== $sitemap ) : ?>
						<li><a href="<?php echo esc_url( $sitemap ); ?>"><?php esc_html_e( 'View XML sitemap', 'ostheimer-seo' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>">robots.txt</a></li>
				</ul>
			</div>
		</aside>
		<?php
	}

	/**
	 * Intro text of the "Site representation" section.
	 */
	public function section_site(): void {
		echo '<p>' . esc_html__( 'Tell search engines and AI systems who is behind this website. Use your business name or your own name.', 'ostheimer-seo' ) . '</p>';
	}

	/** Explain the shared indexing/sitemap policy and link to core's sitemap. */
	public function section_indexing(): void {
		$sitemap_url = get_sitemap_url( 'index' );
		if ( ! is_string( $sitemap_url ) || '' === $sitemap_url ) {
			$sitemap_url = home_url( '/wp-sitemap.xml' );
		}
		?>
		<p>
			<?php esc_html_e( 'Selected content types and taxonomies are excluded from both search engine indexing and the WordPress XML sitemap.', 'ostheimer-seo' ); ?>
			<a href="<?php echo esc_url( $sitemap_url ); ?>"><?php esc_html_e( 'View XML sitemap', 'ostheimer-seo' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Organization / local business / person radio buttons.
	 */
	public function field_entity_type(): void {
		$current = Options::get( 'entity_type' );
		$name    = Options::OPTION_NAME . '[entity_type]';
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'This site represents', 'ostheimer-seo' ); ?></legend>
			<label>
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( Options::ENTITY_ORGANIZATION ); ?>" <?php checked( $current, Options::ENTITY_ORGANIZATION ); ?>>
				<?php esc_html_e( 'An organization', 'ostheimer-seo' ); ?>
			</label>
			<br>
			<label>
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( Options::ENTITY_LOCAL_BUSINESS ); ?>" <?php checked( $current, Options::ENTITY_LOCAL_BUSINESS ); ?>>
				<?php esc_html_e( 'A local business', 'ostheimer-seo' ); ?>
			</label>
			<br>
			<label>
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( Options::ENTITY_PERSON ); ?>" <?php checked( $current, Options::ENTITY_PERSON ); ?>>
				<?php esc_html_e( 'A person', 'ostheimer-seo' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'The logo comes from Appearance → Customize → Site Identity: the site logo, falling back to the site icon.', 'ostheimer-seo' ); ?>
			</p>
		</fieldset>
		<?php
	}

	/**
	 * LocalBusiness subtype, contact details, postal address and service area.
	 */
	public function field_local_business(): void {
		$values = Options::get( 'local_business' );
		$values = is_array( $values ) ? $values : array();
		$prefix = Options::OPTION_NAME . '[local_business]';
		$type   = is_string( $values['type'] ?? null ) ? $values['type'] : 'LocalBusiness';
		?>
		<fieldset class="native-seo-local-business">
			<legend class="screen-reader-text"><?php esc_html_e( 'Local business details', 'ostheimer-seo' ); ?></legend>
			<p class="description">
				<?php esc_html_e( 'Used only when “A local business” is selected. Empty optional fields are omitted from the structured data.', 'ostheimer-seo' ); ?>
			</p>
			<p>
				<label for="native_seo_local_business_type"><?php esc_html_e( 'Business type', 'ostheimer-seo' ); ?></label><br>
				<select id="native_seo_local_business_type" name="<?php echo esc_attr( $prefix . '[type]' ); ?>">
					<?php foreach ( Options::local_business_types() as $schema_type ) : ?>
						<option value="<?php echo esc_attr( $schema_type ); ?>" <?php selected( $type, $schema_type ); ?>><?php echo esc_html( $schema_type ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="description">
				<?php esc_html_e( 'Keep LocalBusiness unless a supported schema.org subtype clearly describes the business.', 'ostheimer-seo' ); ?>
			</p>
			<?php
			$this->local_business_input( $prefix, $values, 'telephone', 'tel', __( 'Telephone', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'email', 'email', __( 'Email', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'street_address', 'text', __( 'Street address', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'address_locality', 'text', __( 'City or locality', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'address_region', 'text', __( 'State or region', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'postal_code', 'text', __( 'Postal code', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'address_country', 'text', __( 'Country code', 'ostheimer-seo' ), __( 'Two-letter ISO code, for example AT or DE.', 'ostheimer-seo' ) );
			$this->local_business_input( $prefix, $values, 'area_served', 'text', __( 'Service area', 'ostheimer-seo' ), __( 'A plain-language area, for example “Gänserndorf and surroundings”.', 'ostheimer-seo' ) );
			$this->opening_hours_table( $prefix . '[opening_hours]', is_array( $values['opening_hours'] ?? null ) ? $values['opening_hours'] : array() );
			?>
		</fieldset>
		<?php
	}

	/**
	 * Weekday labels in schema.org order, Monday first.
	 *
	 * @return array<string, string> Storage key => translated label.
	 */
	private function weekday_labels(): array {
		return array(
			'monday'    => __( 'Monday', 'ostheimer-seo' ),
			'tuesday'   => __( 'Tuesday', 'ostheimer-seo' ),
			'wednesday' => __( 'Wednesday', 'ostheimer-seo' ),
			'thursday'  => __( 'Thursday', 'ostheimer-seo' ),
			'friday'    => __( 'Friday', 'ostheimer-seo' ),
			'saturday'  => __( 'Saturday', 'ostheimer-seo' ),
			'sunday'    => __( 'Sunday', 'ostheimer-seo' ),
		);
	}

	/**
	 * Opening hours: one row per weekday with two optional time windows.
	 *
	 * @param string               $prefix Nested option name of the `opening_hours` group.
	 * @param array<string, mixed> $hours  Stored windows keyed by weekday.
	 */
	private function opening_hours_table( string $prefix, array $hours ): void {
		?>
		<p><strong><?php esc_html_e( 'Opening hours', 'ostheimer-seo' ); ?></strong></p>
		<p class="description">
			<?php esc_html_e( 'Up to two time windows per day, for example 08:00–12:00 and 13:30–16:30. Leave a day empty when the business is closed.', 'ostheimer-seo' ); ?>
		</p>
		<table class="native-seo-opening-hours">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Day', 'ostheimer-seo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Opens', 'ostheimer-seo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Closes', 'ostheimer-seo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Opens', 'ostheimer-seo' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Closes', 'ostheimer-seo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $this->weekday_labels() as $day => $label ) : ?>
					<?php $windows = is_array( $hours[ $day ] ?? null ) ? array_values( $hours[ $day ] ) : array(); ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<?php for ( $slot = 0; $slot < 2; $slot++ ) : ?>
							<?php foreach ( array( 'opens', 'closes' ) as $bound ) : ?>
								<?php
								$value = is_string( $windows[ $slot ][ $bound ] ?? null ) ? $windows[ $slot ][ $bound ] : '';
								$id    = 'native_seo_opening_hours_' . $day . '_' . $slot . '_' . $bound;
								$name  = $prefix . '[' . $day . '][' . $slot . '][' . $bound . ']';
								/* translators: 1: weekday, 2: window number (1 or 2), 3: "opens" or "closes". */
								$aria = sprintf( __( '%1$s, window %2$d, %3$s', 'ostheimer-seo' ), $label, $slot + 1, 'opens' === $bound ? __( 'opens', 'ostheimer-seo' ) : __( 'closes', 'ostheimer-seo' ) );
								?>
								<td>
									<input type="time" step="60"
										id="<?php echo esc_attr( $id ); ?>"
										name="<?php echo esc_attr( $name ); ?>"
										value="<?php echo esc_attr( $value ); ?>"
										aria-label="<?php echo esc_attr( $aria ); ?>">
								</td>
							<?php endforeach; ?>
						<?php endfor; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render one local-business text input.
	 *
	 * @param string               $prefix      Nested option name before the key.
	 * @param array<string, mixed> $values      Stored local-business settings.
	 * @param string               $key         Setting key and input ID suffix.
	 * @param string               $type        HTML input type.
	 * @param string               $label       Visible field label.
	 * @param string               $description Optional explanatory text.
	 */
	private function local_business_input( string $prefix, array $values, string $key, string $type, string $label, string $description = '' ): void {
		$value = is_string( $values[ $key ] ?? null ) ? $values[ $key ] : '';
		?>
		<p>
			<label for="native_seo_local_business_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><br>
			<input type="<?php echo esc_attr( $type ); ?>" class="regular-text"
				id="native_seo_local_business_<?php echo esc_attr( $key ); ?>"
				name="<?php echo esc_attr( $prefix . '[' . $key . ']' ); ?>"
				value="<?php echo esc_attr( $value ); ?>">
			<?php if ( '' !== $description ) : ?>
				<span class="description"><?php echo esc_html( $description ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * Entity name text field.
	 */
	public function field_entity_name(): void {
		?>
		<input type="text" class="regular-text" id="native_seo_entity_name"
			name="<?php echo esc_attr( Options::OPTION_NAME . '[entity_name]' ); ?>"
			value="<?php echo esc_attr( (string) Options::get( 'entity_name' ) ); ?>"
			placeholder="<?php echo esc_attr( (string) get_bloginfo( 'name' ) ); ?>">
		<p class="description"><?php esc_html_e( 'Leave empty to use the site title.', 'ostheimer-seo' ); ?></p>
		<?php
	}

	/**
	 * The sameAs textarea.
	 */
	public function field_same_as(): void {
		$urls = Options::get( 'same_as' );
		?>
		<textarea class="large-text code" rows="4" id="native_seo_same_as"
			name="<?php echo esc_attr( Options::OPTION_NAME . '[same_as]' ); ?>"
			placeholder="https://"><?php echo esc_textarea( implode( "\n", is_array( $urls ) ? $urls : array() ) ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Add links to your official profiles, one per line. For example: Instagram, LinkedIn or Wikipedia. These help search engines and AI systems recognise the same person or organisation across websites.', 'ostheimer-seo' ); ?></p>
		<?php
	}

	/**
	 * JSON-LD on/off checkbox.
	 */
	public function field_schema_enabled(): void {
		?>
		<label>
			<input type="checkbox" value="1"
				name="<?php echo esc_attr( Options::OPTION_NAME . '[schema_enabled]' ); ?>"
				<?php checked( (bool) Options::get( 'schema_enabled' ) ); ?>>
			<?php esc_html_e( 'Help search engines and AI systems understand your website, its authors and its articles using structured data.', 'ostheimer-seo' ); ?>
		</label>
		<?php
	}

	/**
	 * Media picker for the fallback Open Graph / X card image.
	 *
	 * Used when a page has no featured image, no per-post Open Graph image
	 * and (for content pages) no override, and for every non-singular
	 * request. `wp.media` needs {@see self::enqueue_assets()}'s script; without
	 * it the "Choose image" and "Remove" buttons do nothing, but the hidden
	 * input still submits whatever value it already has, like any other media
	 * field in WordPress core.
	 */
	public function field_og_fallback_image(): void {
		$id  = absint( Options::get( 'og_fallback_image' ) );
		$url = $id > 0 ? wp_get_attachment_image_url( $id, 'medium' ) : false;
		?>
		<div class="native-seo-og-fallback-image">
			<p>
				<img
					class="native-seo-og-fallback-image__preview"
					src="<?php echo $url ? esc_url( $url ) : ''; ?>"
					style="max-width:200px;height:auto;<?php echo $url ? '' : 'display:none;'; ?>"
					alt="">
			</p>
			<input type="hidden" class="native-seo-og-fallback-image__id"
				name="<?php echo esc_attr( Options::OPTION_NAME . '[og_fallback_image]' ); ?>"
				value="<?php echo esc_attr( (string) $id ); ?>">
			<button type="button" class="button native-seo-og-fallback-image__choose">
				<?php esc_html_e( 'Choose image', 'ostheimer-seo' ); ?>
			</button>
			<button type="button" class="button native-seo-og-fallback-image__remove" <?php echo $id > 0 ? '' : 'style="display:none;"'; ?>>
				<?php esc_html_e( 'Remove', 'ostheimer-seo' ); ?>
			</button>
			<p class="description">
				<?php esc_html_e( 'Used for Open Graph and X card images when a page has no image of its own: pages, archives, the front page.', 'ostheimer-seo' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * One robots checkbox.
	 *
	 * @param string $key         Key inside `native_seo_settings['robots']`.
	 * @param string $label       The visible checkbox label.
	 * @param string $description One sentence explaining the effect.
	 */
	private function field_robots_checkbox( string $key, string $label, string $description ): void {
		$robots = (array) Options::get( 'robots' );
		?>
		<label>
			<input type="checkbox" value="1"
				name="<?php echo esc_attr( Options::OPTION_NAME . '[robots][' . $key . ']' ); ?>"
				<?php checked( ! empty( $robots[ $key ] ) ); ?>>
			<?php echo esc_html( $label ); ?>
		</label>
		<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php
	}

	/**
	 * Noindex toggle for author archives. Off by default: matches Yoast SEO's
	 * own default (ADR 0012).
	 */
	public function field_robots_author(): void {
		$this->field_robots_checkbox(
			'noindex_author',
			__( 'Hide author archives from search results', 'ostheimer-seo' ),
			__( 'Useful on a site with a single author, where the author archive only repeats the blog index.', 'ostheimer-seo' )
		);
	}

	/**
	 * Noindex toggle for date archives. On by default (ADR 0012).
	 */
	public function field_robots_date(): void {
		$this->field_robots_checkbox(
			'noindex_date',
			__( 'Hide date archives from search results', 'ostheimer-seo' ),
			__( 'Date archives rarely add anything a search engine should index separately from the posts they list.', 'ostheimer-seo' )
		);
	}

	/**
	 * Noindex toggle for internal search results. On by default (ADR 0012).
	 */
	public function field_robots_search(): void {
		$this->field_robots_checkbox(
			'noindex_search',
			__( 'Hide search result pages from search results', 'ostheimer-seo' ),
			__( 'A search engine result page is not something another search engine should index.', 'ostheimer-seo' )
		);
	}

	/**
	 * Noindex toggle for page 2 and later of any archive. Off by default:
	 * Google asks every page of a paginated series to stay indexable and
	 * canonicalize to itself (ADR 0012).
	 */
	public function field_robots_paged(): void {
		$this->field_robots_checkbox(
			'noindex_paged',
			__( 'Hide page 2 and later of archives from search results', 'ostheimer-seo' ),
			__( 'Not recommended by Google: leave archives indexable on every page unless there is a specific reason not to.', 'ostheimer-seo' )
		);
	}

	/**
	 * The two attachment-page toggles: redirect, and a noindex fallback for
	 * when the redirect is off.
	 */
	public function field_robots_attachment(): void {
		$this->field_robots_checkbox(
			'redirect_attachment',
			__( 'Redirect attachment pages to the file, or to the post they belong to', 'ostheimer-seo' ),
			__( 'Matches Yoast SEO\'s default: an attachment page rarely has content of its own.', 'ostheimer-seo' )
		);
		$this->field_robots_checkbox(
			'noindex_attachment',
			__( 'Hide attachment pages from search results', 'ostheimer-seo' ),
			__( 'Only relevant while the redirect above is off; a redirected page cannot be indexed either way.', 'ostheimer-seo' )
		);
	}

	/**
	 * Noindex toggle for the 404 page. On by default (ADR 0012).
	 */
	public function field_robots_404(): void {
		$this->field_robots_checkbox(
			'noindex_404',
			__( 'Hide the "not found" page from search results', 'ostheimer-seo' ),
			__( 'A 404 already answers with an HTTP error; the tag says the same thing to a crawler that ignores the status code.', 'ostheimer-seo' )
		);
	}

	/**
	 * Redirect toggle for the sitemap URLs a site had under Yoast SEO. Off
	 * until the Yoast import turns it on; has no effect while another SEO
	 * plugin is active (ADR 0024).
	 */
	public function field_legacy_sitemap_redirects(): void {
		?>
		<label>
			<input type="checkbox" value="1"
				name="<?php echo esc_attr( Options::OPTION_NAME . '[legacy_sitemap_redirects]' ); ?>"
				<?php checked( (bool) Options::get( 'legacy_sitemap_redirects' ) ); ?>>
			<?php esc_html_e( 'Redirect the old Yoast SEO and Rank Math SEO sitemap URLs to the WordPress sitemap', 'ostheimer-seo' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Search engines keep requesting sitemap_index.xml and the per-type sitemaps long after a migration. With this on, each of them answers with a permanent redirect to wp-sitemap.xml instead of an error. The Yoast SEO and Rank Math SEO imports turn it on; it has no effect while another SEO plugin is active.', 'ostheimer-seo' ); ?>
		</p>
		<?php
	}

	/**
	 * Intro text of the "Titles and descriptions" section: what a template is
	 * and which placeholders it may use.
	 */
	public function section_templates(): void {
		echo '<p>' . esc_html__( 'What goes into the title element and the meta description of each kind of page. The defaults produce the titles WordPress prints on its own, so nothing changes until you edit one.', 'ostheimer-seo' ) . '</p>';
		echo '<p>' . esc_html__( 'A placeholder that has no value on a page — a category on a post that has none — disappears, and the separator next to it disappears with it.', 'ostheimer-seo' ) . '</p>';

		echo '<details><summary>' . esc_html__( 'All available placeholders', 'ostheimer-seo' ) . '</summary><ul class="native-seo-placeholders">';
		foreach ( $this->placeholder_help() as $placeholder => $meaning ) {
			printf(
				'<li><code>%1$s</code> — %2$s</li>',
				esc_html( $placeholder ),
				esc_html( $meaning )
			);
		}
		echo '</ul></details>';
	}

	/**
	 * The placeholder list shown once above the fields (ADR 0007).
	 *
	 * @return array<string, string>
	 */
	private function placeholder_help(): array {
		return array(
			'{title}'            => __( 'Post, page or term title', 'ostheimer-seo' ),
			'{sitename}'         => __( 'Site title', 'ostheimer-seo' ),
			'{tagline}'          => __( 'Site tagline', 'ostheimer-seo' ),
			'{sep}'              => __( 'The separator chosen above', 'ostheimer-seo' ),
			'{excerpt}'          => __( 'Manual excerpt, or the first words of the content', 'ostheimer-seo' ),
			'{page}'             => __( 'Page number, on page two and later', 'ostheimer-seo' ),
			'{date}'             => __( 'Publication date, or the date an archive covers', 'ostheimer-seo' ),
			'{modified}'         => __( 'Date of the last change', 'ostheimer-seo' ),
			'{author}'           => __( 'Author name', 'ostheimer-seo' ),
			'{category}'         => __( 'First category of the post', 'ostheimer-seo' ),
			'{term}'             => __( 'Term name on a term archive', 'ostheimer-seo' ),
			'{search}'           => __( 'Search phrase', 'ostheimer-seo' ),
			'{year}'             => __( 'Current year', 'ostheimer-seo' ),
			'{post_type}'        => __( 'Post type, singular', 'ostheimer-seo' ),
			'{post_type_plural}' => __( 'Post type, plural', 'ostheimer-seo' ),
		);
	}

	/**
	 * The separator drop-down.
	 */
	public function field_separator(): void {
		$current = (string) Options::get( 'separator' );
		?>
		<select id="native_seo_separator" name="<?php echo esc_attr( Options::OPTION_NAME . '[separator]' ); ?>">
			<?php foreach ( Templates::separators() as $separator ) : ?>
				<option value="<?php echo esc_attr( $separator ); ?>" <?php selected( $current, $separator ); ?>>
					<?php echo esc_html( $separator ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Separates the page title from the website name. The previews below update immediately.', 'ostheimer-seo' ); ?></p>
		<?php
	}

	/**
	 * Every template, grouped: one details element per post type, per
	 * taxonomy, and one for the pages that exist only once.
	 */
	public function field_templates(): void {
		foreach ( Templates::post_types() as $post_type ) {
			$object = get_post_type_object( $post_type );

			if ( ! $object instanceof \WP_Post_Type ) {
				continue;
			}

			$rows = array(
				array(
					'path'        => array( Templates::GROUP_POST_TYPE, $post_type ),
					'label'       => __( 'Single item', 'ostheimer-seo' ),
					'description' => true,
				),
			);
			if ( $object->has_archive ) {
				$rows[] = array(
					'path'        => array( Templates::CONTEXT_POST_TYPE_ARCHIVE, $post_type ),
					'label'       => __( 'Post type archive', 'ostheimer-seo' ),
					'description' => true,
				);
			}
			$this->template_group( (string) $object->labels->name, $rows );
		}

		foreach ( Templates::taxonomies() as $taxonomy ) {
			$object = get_taxonomy( $taxonomy );

			if ( ! $object instanceof \WP_Taxonomy ) {
				continue;
			}

			$this->template_group(
				(string) $object->labels->name,
				array(
					array(
						'path'        => array( Templates::GROUP_TAXONOMY, $taxonomy ),
						'label'       => __( 'Term archive', 'ostheimer-seo' ),
						'description' => true,
					),
				)
			);
		}

		$rows = array();
		foreach ( Templates::special_slots() as $slot => $label ) {
			$rows[] = array(
				'path'        => array( $slot ),
				'label'       => $label,
				'description' => Templates::CONTEXT_NOT_FOUND !== $slot,
			);
		}

		$this->template_group( __( 'Special pages', 'ostheimer-seo' ), $rows );
	}

	/**
	 * One collapsible group of template fields.
	 *
	 * @param string                                                              $label Group heading.
	 * @param array<int, array{path: string[], label: string, description: bool}> $rows  The slots in the group.
	 */
	private function template_group( string $label, array $rows ): void {
		?>
		<details class="native-seo-templates">
			<summary><strong><?php echo esc_html( $label ); ?></strong></summary>
			<table class="form-table" role="presentation">
				<tbody>
					<?php
					foreach ( $rows as $row ) {
						$this->template_row( $row['path'], (string) $row['label'], __( 'Title', 'ostheimer-seo' ), 'title' );

						if ( ! empty( $row['description'] ) ) {
							$this->template_row( $row['path'], (string) $row['label'], __( 'Description', 'ostheimer-seo' ), 'description' );
						}
					}
					?>
				</tbody>
			</table>
		</details>
		<?php
	}

	/**
	 * One template text field.
	 *
	 * @param string[] $path  Path into the templates array, e.g. `array( 'post_type', 'post' )`.
	 * @param string   $label Label of the slot, e.g. "Single item".
	 * @param string   $kind_label Translated name of the kind, e.g. "Title".
	 * @param string   $kind  `title` or `description`.
	 */
	private function template_row( array $path, string $label, string $kind_label, string $kind ): void {
		$context = implode( '.', $path );
		$name    = Options::OPTION_NAME . '[' . Templates::OPTION_KEY . ']';
		foreach ( array_merge( $path, array( $kind ) ) as $segment ) {
			$name .= '[' . $segment . ']';
		}

		$id = 'native_seo_template_' . sanitize_key( $context . '_' . $kind );
		?>
		<tr>
			<th scope="row">
				<label for="<?php echo esc_attr( $id ); ?>">
					<?php
					printf(
						/* translators: 1: slot name such as "Single item", 2: "Title" or "Description". */
						esc_html__( '%1$s: %2$s', 'ostheimer-seo' ),
						esc_html( $label ),
						esc_html( $kind_label )
					);
					?>
				</label>
			</th>
			<td>
				<input type="text" class="large-text code" id="<?php echo esc_attr( $id ); ?>"
					name="<?php echo esc_attr( $name ); ?>"
					value="<?php echo esc_attr( Templates::get( $context, $kind ) ); ?>" data-native-context="<?php echo esc_attr( $context ); ?>" data-native-kind="<?php echo esc_attr( $kind ); ?>">
				<div class="native-seo-tokens">
				<?php
				foreach ( array(
					'{title}'    => __( 'Page title', 'ostheimer-seo' ),
					'{sep}'      => __( 'Separator', 'ostheimer-seo' ),
					'{sitename}' => __( 'Site title', 'ostheimer-seo' ),
					'{excerpt}'  => __( 'Content summary', 'ostheimer-seo' ),
				) as $token => $token_label ) :
					?>
								<button type="button" class="button button-small" data-native-token="<?php echo esc_attr( $token ); ?>"><?php echo esc_html( $token_label ); ?></button> <?php endforeach; ?></div>
				<div class="native-seo-template-preview native-seo-search" aria-live="polite"><small><?php esc_html_e( 'Example preview', 'ostheimer-seo' ); ?></small><p class="native-seo-preview-value"><?php echo esc_html( Template_Preview::render( $context, Templates::get( $context, $kind ), (string) Options::get( 'separator' ) ) ); ?></p><small class="native-seo-preview-status"></small></div>
			</td>
		</tr>
		<?php
	}

	/**
	 * What every importer found, counted once per page view for both the
	 * import card and the fact column.
	 *
	 * @return array<int, array{importer: \Native_SEO\Import\Importer, count: int, site_settings: bool}>
	 */
	private function importer_summaries(): array {
		$summaries = array();
		foreach ( Plugin::importers() as $importer ) {
			$count       = $importer->count();
			$summaries[] = array(
				'importer'      => $importer,
				'count'         => $count,
				'site_settings' => 0 === $count && $importer->has_site_settings(),
			);
		}

		return $summaries;
	}

	/**
	 * One block per importer.
	 *
	 * @param array<int, array{importer: \Native_SEO\Import\Importer, count: int, site_settings: bool}> $summaries Importer summaries.
	 */
	private function render_importers( array $summaries ): void {
		foreach ( $summaries as $summary ) {
			$importer = $summary['importer'];
			$count    = $summary['count'];
			?>
			<h3><?php echo esc_html( $importer->label() ); ?></h3>
			<?php if ( 0 === $count && ! $summary['site_settings'] ) : ?>
				<p>
					<?php
					/* translators: %s: source plugin name. */
					printf( esc_html__( 'No %s data found on this site.', 'ostheimer-seo' ), esc_html( $importer->label() ) );
					?>
				</p>
				<?php
				continue;
			endif;
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="<?php echo esc_attr( 'native-seo-import-' . $importer->slug() ); ?>">
				<?php wp_nonce_field( Import_Controller::ACTION ); ?>
				<input type="hidden" name="action" value="<?php echo esc_attr( Import_Controller::ACTION ); ?>">
				<input type="hidden" name="importer" value="<?php echo esc_attr( $importer->slug() ); ?>">
				<p>
					<?php
					printf(
						/* translators: 1: source plugin name, 2: number of posts. */
						esc_html( _n( 'Found %1$s data on %2$s item.', 'Found %1$s data on %2$s items.', $count, 'ostheimer-seo' ) ),
						esc_html( $importer->label() ),
						esc_html( number_format_i18n( $count ) )
					);
					echo ' ';
					esc_html_e( 'Imports post SEO data and supported site templates, social profiles and identity settings. The source data is left untouched.', 'ostheimer-seo' );
					?>
				</p>
				<?php if ( method_exists( $importer, 'not_imported' ) ) : ?>
					<p class="description">
						<?php
						printf(
							/* translators: 1: source plugin name, e.g. Rank Math SEO, 2: list of what is not imported. */
							esc_html__( 'Not imported from %1$s: %2$s', 'ostheimer-seo' ),
							esc_html( $importer->label() ),
							esc_html( (string) $importer->not_imported() )
						);
						?>
					</p>
				<?php endif; ?>
				<?php if ( $importer->is_source_active() ) : ?>
					<p class="description">
						<?php
						/* translators: %s: source plugin name. */
						printf( esc_html__( '%s is still active. Deactivate it after the import to avoid duplicate meta tags and structured data.', 'ostheimer-seo' ), esc_html( $importer->label() ) );
						?>
					</p>
				<?php endif; ?>
				<p>
					<label>
						<input type="checkbox" name="overwrite" value="1">
						<?php esc_html_e( 'Overwrite values Ostheimer SEO already has', 'ostheimer-seo' ); ?>
					</label>
				</p>
				<?php
				submit_button(
					/* translators: %s: source plugin name. */
					sprintf( __( 'Import from %s', 'ostheimer-seo' ), $importer->label() ),
					'secondary',
					'submit',
					false
				);
				?>
			</form>
			<?php
		}
	}

	/**
	 * Show the result of a finished import, on this page only.
	 */
	private function import_notice(): void {
		if ( ! isset( $_GET['native_seo_import'], $_GET['_wpnonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), Import_Controller::NOTICE_NONCE ) ) {
			return;
		}

		$importer = Plugin::importer( sanitize_key( wp_unslash( $_GET['native_seo_import'] ) ) );
		if ( null === $importer ) {
			return;
		}

		$posts  = isset( $_GET['posts'] ) ? absint( $_GET['posts'] ) : 0;
		$values = isset( $_GET['values'] ) ? absint( $_GET['values'] ) : 0;

		wp_admin_notice(
			sprintf(
				/* translators: 1: source plugin name, 2: number of posts, 3: number of values. */
				__( 'Import from %1$s finished: %2$s items checked, %3$s values imported.', 'ostheimer-seo' ),
				$importer->label(),
				number_format_i18n( $posts ),
				number_format_i18n( $values )
			),
			array(
				'type'        => 'success',
				'dismissible' => true,
			)
		);
	}
}
