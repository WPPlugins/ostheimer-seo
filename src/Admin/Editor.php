<?php
/**
 * SEO controls for the block and classic editors.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

use Native_SEO\Meta;
use Native_SEO\Templates\Renderer;
use Native_SEO\Templates\Templates;

/** Uses core editor packages and the shared PHP template renderer. */
final class Editor {
	/** Register editor and REST hooks. */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'boxes' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'classic_assets' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/** Register the classic fallback only for public content. */
	public function boxes(): void {
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			add_meta_box( 'native-seo', 'Ostheimer SEO', array( $this, 'box' ), $type, 'normal', 'default', array( '__back_compat_meta_box' => true ) );
		}
	}

	/**
	 * Render classic controls and a server-generated preview.
	 *
	 * @param \WP_Post $post Edited post.
	 */
	public function box( \WP_Post $post ): void {
		wp_nonce_field( 'native_seo_save', 'native_seo_nonce' );
		$preview  = self::preview_post( $post, array() );
		$defaults = self::preview_post(
			$post,
			array(
				'title'       => '',
				'description' => '',
			)
		);
		?>
		<div class="native-seo-editor" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
		<p class="native-seo-help"><?php esc_html_e( 'Ready automatically: your page title, content summary and featured image are used unless you customise them below.', 'ostheimer-seo' ); ?></p>
		<div class="native-seo-search" aria-live="polite">
			<small><?php esc_html_e( 'Search preview', 'ostheimer-seo' ); ?></small>
			<div class="native-seo-search-url"><?php echo esc_html( $preview['url'] ); ?></div>
			<div class="native-seo-search-title"><?php echo esc_html( $preview['title'] ); ?></div>
			<div class="native-seo-search-description"><?php echo esc_html( $preview['description'] ); ?></div>
		</div>
		<p class="native-seo-help"><?php esc_html_e( 'Approximate preview. Search engines may shorten or rewrite this text.', 'ostheimer-seo' ); ?></p>
		<div class="native-seo-ai-actions">
		<?php if ( \Native_SEO\AI\Generator::ready() ) : ?>
			<button type="button" class="button button-secondary native-seo-generate"><?php esc_html_e( 'Suggest title and description', 'ostheimer-seo' ); ?></button>
			<label><input type="checkbox" class="native-seo-ai-replace"> <?php esc_html_e( 'Replace existing SEO text', 'ostheimer-seo' ); ?></label>
			<small><?php echo \Native_SEO\AI\Backend::WORDPRESS === \Native_SEO\AI\Generator::backend() ? esc_html__( 'AI uses this article to suggest an SEO title and meta description through the AI provider set up in WordPress. Review the suggestions, then save the post.', 'ostheimer-seo' ) : esc_html__( 'AI uses this article to suggest an SEO title and meta description. Uses OpenRouter credit. Review the suggestions, then save the post.', 'ostheimer-seo' ); ?></small>
		<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=native-seo#native-seo-ai' ) ); ?>"><?php esc_html_e( 'Set up AI suggestions for titles and descriptions', 'ostheimer-seo' ); ?></a>
		<?php endif; ?>
		<span class="native-seo-ai-status" role="status"></span>
		</div>
		<div class="native-seo-fields">
		<?php
		foreach ( array(
			Meta::TITLE       => __( 'SEO title', 'ostheimer-seo' ),
			Meta::DESCRIPTION => __( 'Meta description', 'ostheimer-seo' ),
		) as $key => $label ) :
			?>
			<div><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( Meta::DESCRIPTION === $key ) : ?>
				<textarea rows="3" class="widefat" id="<?php echo esc_attr( $key ); ?>" name="native_seo_meta[<?php echo esc_attr( $key ); ?>]" placeholder="<?php echo esc_attr( $defaults['description'] ); ?>"><?php echo esc_textarea( (string) Meta::get( $post->ID, $key ) ); ?></textarea>
			<?php else : ?>
				<input class="widefat" id="<?php echo esc_attr( $key ); ?>" name="native_seo_meta[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) Meta::get( $post->ID, $key ) ); ?>" placeholder="<?php echo esc_attr( $defaults['title'] ); ?>">
			<?php endif; ?>
			<span class="native-seo-count" data-count-for="<?php echo esc_attr( $key ); ?>"></span>
			<p class="native-seo-help"><?php esc_html_e( 'Leave empty to use the automatic text shown above. Enter text only to customise it.', 'ostheimer-seo' ); ?></p></div>
		<?php endforeach; ?>
		</div>
		<h3><?php esc_html_e( 'Image when sharing', 'ostheimer-seo' ); ?></h3>
		<p class="native-seo-help"><?php esc_html_e( 'Uses the featured image automatically, then the default social image. Choose another image only for sharing this page.', 'ostheimer-seo' ); ?></p>
		<?php
		$image_id  = (int) Meta::get( $post->ID, Meta::OG_IMAGE_ID );
		$image_url = (string) Meta::get( $post->ID, Meta::OG_IMAGE_URL );
		?>
		<img class="native-seo-image-preview" src="<?php echo esc_url( $image_id ? (string) wp_get_attachment_image_url( $image_id, 'medium' ) : $image_url ); ?>" alt="" <?php echo $image_id || $image_url ? '' : 'hidden'; ?>>
		<input type="hidden" id="<?php echo esc_attr( Meta::OG_IMAGE_ID ); ?>" name="native_seo_meta[<?php echo esc_attr( Meta::OG_IMAGE_ID ); ?>]" value="<?php echo esc_attr( (string) $image_id ); ?>">
		<input type="hidden" id="<?php echo esc_attr( Meta::OG_IMAGE_URL ); ?>" name="native_seo_meta[<?php echo esc_attr( Meta::OG_IMAGE_URL ); ?>]" value="<?php echo esc_attr( $image_url ); ?>">
		<button type="button" class="button native-seo-image-choose"><?php esc_html_e( 'Choose social image', 'ostheimer-seo' ); ?></button>
		<button type="button" class="button native-seo-image-remove"><?php esc_html_e( 'Use automatic image', 'ostheimer-seo' ); ?></button>
		<details><summary><?php esc_html_e( 'Advanced settings', 'ostheimer-seo' ); ?></summary>
		<p><label for="<?php echo esc_attr( Meta::CANONICAL ); ?>"><?php esc_html_e( 'Original URL (canonical)', 'ostheimer-seo' ); ?></label>
		<input type="url" class="widefat" id="<?php echo esc_attr( Meta::CANONICAL ); ?>" name="native_seo_meta[<?php echo esc_attr( Meta::CANONICAL ); ?>]" value="<?php echo esc_attr( (string) Meta::get( $post->ID, Meta::CANONICAL ) ); ?>" placeholder="<?php echo esc_url( get_permalink( $post ) ); ?>"></p>
		<p class="native-seo-help"><?php esc_html_e( 'Normally leave this empty: this page is its own original. Only enter another URL if it contains the original version of the same content.', 'ostheimer-seo' ); ?></p>
		<div class="native-seo-robots"><p><?php esc_html_e( 'Leave all unchecked to use the site indexing settings.', 'ostheimer-seo' ); ?></p>
		<?php $robots = explode( ',', (string) Meta::get( $post->ID, Meta::ROBOTS ) ); foreach ( self::robot_labels() as $directive => $label ) : ?>
		<label><input type="checkbox" name="native_seo_meta[<?php echo esc_attr( Meta::ROBOTS ); ?>][]" value="<?php echo esc_attr( $directive ); ?>" <?php checked( in_array( $directive, $robots, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
		<?php endforeach; ?>
		</div></details></div>
		<?php
	}

	/** Human-readable labels for the supported indexing directives. */
	public static function robot_labels(): array {
		return array(
			'index'        => __( 'Allow this page in search results', 'ostheimer-seo' ),
			'noindex'      => __( 'Hide this page from search results', 'ostheimer-seo' ),
			'nofollow'     => __( 'Ask crawlers not to follow links on this page', 'ostheimer-seo' ),
			'noarchive'    => __( 'Request no cached copy (where supported)', 'ostheimer-seo' ),
			'noimageindex' => __( 'Ask search engines not to index images on this page', 'ostheimer-seo' ),
			'nosnippet'    => __( 'Hide text and video previews in search results', 'ostheimer-seo' ),
		);
	}

	/** Load assets only in the classic editor for viewable content. */
	public function classic_assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || ! is_post_type_viewable( $screen->post_type ) || $screen->is_block_editor() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'native-seo-admin', plugins_url( 'assets/css/admin.css', NATIVE_SEO_FILE ), array(), NATIVE_SEO_VERSION );
		wp_enqueue_script( 'native-seo-classic', plugins_url( 'assets/js/classic.js', NATIVE_SEO_FILE ), array( 'wp-api-fetch', 'wp-i18n' ), NATIVE_SEO_VERSION, true );
		wp_localize_script( 'native-seo-classic', 'nativeSeoEditor', self::config() );
		wp_set_script_translations( 'native-seo-classic', 'ostheimer-seo' );
	}

	/** Public editor configuration, never credentials. */
	public static function config(): array {
		return array(
			'ai'        => \Native_SEO\AI\Generator::ready(),
			'automatic' => (bool) \Native_SEO\AI\Generator::settings()['automatic'],
			'backend'   => \Native_SEO\AI\Generator::backend(),
			'robots'    => self::robot_labels(),
			'settings'  => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=native-seo#native-seo-ai' ) : '',
		);
	}

	/**
	 * Save classic fields with explicit nonce and capability checks.
	 *
	 * @param int $id Post ID.
	 */
	public function save( int $id ): void {
		if ( ! isset( $_POST['native_seo_nonce'] ) || ! is_string( $_POST['native_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['native_seo_nonce'] ) ), 'native_seo_save' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		$input = isset( $_POST['native_seo_meta'] ) && is_array( $_POST['native_seo_meta'] ) ? wp_unslash( $_POST['native_seo_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each allowed key is sanitized by Meta::set below.
		foreach ( Meta::keys() as $key => $args ) {
			$value = $input[ $key ] ?? '';
			if ( Meta::ROBOTS === $key && is_array( $value ) ) {
				$value = array_filter( $value, 'is_scalar' );
			} elseif ( ! is_scalar( $value ) ) {
				continue;
			}
			Meta::set( $id, $key, $value );
		}
	}

	/** Load readable JavaScript using WordPress-provided packages. */
	public function assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || ! is_post_type_viewable( $screen->post_type ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'native-seo-admin', plugins_url( 'assets/css/admin.css', NATIVE_SEO_FILE ), array(), NATIVE_SEO_VERSION );
		wp_enqueue_script( 'native-seo-editor', plugins_url( 'assets/js/editor.js', NATIVE_SEO_FILE ), array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-i18n', 'wp-block-editor' ), NATIVE_SEO_VERSION, true );
		wp_localize_script( 'native-seo-editor', 'nativeSeoEditor', self::config() );
		wp_set_script_translations( 'native-seo-editor', 'ostheimer-seo' );
	}

	/** Register an authenticated preview endpoint. */
	public function routes(): void {
		register_rest_route(
			'native-seo/v1',
			'/preview',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( $this, 'can_preview' ),
				'callback'            => array( $this, 'preview' ),
				'args'                => array(
					'post_title'  => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'content'     => array(
						'type'              => 'string',
						'sanitize_callback' => 'wp_kses_post',
					),
					'excerpt'     => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'id'          => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'title'       => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'description' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
					),
				),
			)
		);
	}

	/**
	 * Check access before exposing draft content.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function can_preview( \WP_REST_Request $request ): bool {
		return current_user_can( 'edit_post', (int) $request['id'] );
	}

	/**
	 * Render a preview without modifying postmeta.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function preview( \WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		return $post instanceof \WP_Post ? self::preview_post( $post, $request->get_params() ) : new \WP_Error( 'native_seo_missing_post', __( 'Post not found.', 'ostheimer-seo' ), array( 'status' => 404 ) );
	}

	/**
	 * Shared preview renderer for both editors.
	 *
	 * @param \WP_Post $post Post.
	 * @param array    $input Optional field overrides.
	 * @return array
	 */
	public static function preview_post( \WP_Post $post, array $input ): array {
		$post = clone $post;
		foreach ( array(
			'post_title' => 'post_title',
			'content'    => 'post_content',
			'excerpt'    => 'post_excerpt',
		) as $input_key => $property ) {
			if ( isset( $input[ $input_key ] ) ) {
				$post->$property = (string) $input[ $input_key ];
			}
		}
		$context = 'post_type.' . $post->post_type;
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID ) {
			$context = 'front';
		} elseif ( (int) get_option( 'page_for_posts' ) === $post->ID ) {
			$context = 'blog';
		}
		$result = array( 'url' => get_permalink( $post ) );
		foreach ( array(
			'title'       => Meta::TITLE,
			'description' => Meta::DESCRIPTION,
		) as $kind => $key ) {
			$template = (string) ( $input[ $kind ] ?? Meta::get( $post->ID, $key ) );
			if ( '' === $template ) {
				$template = Templates::get( $context, $kind );
			}
			$template        = (string) apply_filters( "native_seo_{$kind}_template", $template, $context, $post->ID );
			$result[ $kind ] = (string) apply_filters( "native_seo_{$kind}", Renderer::for_post( $post )->render( $template ), $context );
		}
		return $result;
	}
}
