<?php
/** Explicit AI connection and consent.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

use Native_SEO\AI\Backend;
use Native_SEO\AI\Generator;

/** Separate form prevents normal SEO saves from altering the secret. */
final class AI_Settings {
	/** Register the settings save action. */
	public function register(): void {
		add_action( 'admin_post_native_seo_ai_save', array( $this, 'save' ) );
	}
	/** Save consent and encrypted credentials for administrators only. */
	public function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage these settings.', 'ostheimer-seo' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'native_seo_ai_save' );
		$settings = Generator::settings();
		$key      = isset( $_POST['native_seo_ai_key'] ) && is_string( $_POST['native_seo_ai_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['native_seo_ai_key'] ) ) ) : '';
		if ( isset( $_POST['native_seo_ai_remove'] ) ) {
			$settings['secret'] = '';
		} elseif ( '' !== $key ) {
			$secret = Generator::encrypt( $key );
			if ( is_wp_error( $secret ) ) {
				wp_die( esc_html( $secret->get_error_message() ) );
			}
			$settings['secret'] = $secret;
		}
		$settings['backend'] = Backend::sanitize( isset( $_POST['native_seo_ai_backend'] ) && is_string( $_POST['native_seo_ai_backend'] ) ? sanitize_key( wp_unslash( $_POST['native_seo_ai_backend'] ) ) : '', Backend::wordpress_available(), $settings['backend'] ?? null );
		$settings['model']   = isset( $_POST['native_seo_ai_model'] ) && is_string( $_POST['native_seo_ai_model'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['native_seo_ai_model'] ) ), 0, 200 ) : '';
		// A model is required for OpenRouter only; the WordPress AI Client chooses its own.
		if ( ( '' !== $settings['model'] || ( isset( $_POST['native_seo_ai_enabled'] ) && Backend::OPENROUTER === $settings['backend'] ) ) && ! \Native_SEO\AI\Models::valid_id( $settings['model'] ) ) {
			wp_die( esc_html__( 'Enter a valid OpenRouter model ID.', 'ostheimer-seo' ), '', array( 'response' => 400 ) );
		}
		$settings['enabled']   = isset( $_POST['native_seo_ai_enabled'] );
		$settings['automatic'] = $settings['enabled'] && isset( $_POST['native_seo_ai_automatic'] );
		update_option( Generator::OPTION, $settings, false );
		wp_safe_redirect( admin_url( 'admin.php?page=native-seo&ai-saved=1#native-seo-ai' ) );
		exit;
	}
	/**
	 * Show setup and an honest connection state without a network request.
	 *
	 * @param int $number Position of the card on the settings page; 0 prints no number badge.
	 */
	public function render( int $number = 0 ): void {
		$settings  = Generator::settings();
		$providers = Backend::wordpress_providers();
		$wordpress = array() !== $providers;
		$backend   = Generator::backend();
		// A stored WordPress choice stays visible and selected while its provider is gone,
		// so saving the form never switches it to OpenRouter by itself.
		$choice     = $wordpress || Backend::WORDPRESS === $backend;
		$managed    = defined( 'NATIVE_SEO_OPENROUTER_KEY' );
		$has_key    = '' !== Generator::key();
		$key_status = __( 'No API key saved.', 'ostheimer-seo' );
		if ( $managed ) {
			$key_status = $has_key ? __( 'API key supplied by the server configuration.', 'ostheimer-seo' ) : __( 'The server-configured API key is empty. Ask your administrator to update it.', 'ostheimer-seo' );
		} elseif ( $has_key ) {
			$key_status = __( 'API key saved.', 'ostheimer-seo' );
		} elseif ( '' !== $settings['secret'] ) {
			$key_status = __( 'The saved API key could not be read. Enter it again.', 'ostheimer-seo' );
		}
		?>
		<section id="native-seo-ai" class="native-seo-card" tabindex="-1">
		<?php
		Card::header( $number, __( 'AI assistance', 'ostheimer-seo' ), $choice ? __( 'Optional drafts through WordPress or OpenRouter', 'ostheimer-seo' ) : __( 'Optional drafts through OpenRouter', 'ostheimer-seo' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only confirmation from the authenticated save redirect; no state change.
		if ( isset( $_GET['ai-saved'] ) ) {
			wp_admin_notice( esc_html__( 'AI settings saved.', 'ostheimer-seo' ), array( 'type' => 'success' ) );
		}
		?>
		<h3><?php esc_html_e( 'Draft SEO titles and descriptions', 'ostheimer-seo' ); ?></h3>
		<p><?php esc_html_e( 'Turn a post or page into a suggested SEO title and meta description in the language of your content. Use this when you want to rewrite the automatic search preview or fill missing SEO text.', 'ostheimer-seo' ); ?></p>
		<ol class="native-seo-ai-steps">
			<li><?php echo $choice ? esc_html__( 'Choose below where drafts are created: by the AI provider set up in WordPress, or through OpenRouter with a model you choose.', 'ostheimer-seo' ) : esc_html__( 'Connect OpenRouter below and choose a model.', 'ostheimer-seo' ); ?></li>
			<li><?php esc_html_e( 'Open a post or page. In the Ostheimer SEO panel, click “Suggest title and description”.', 'ostheimer-seo' ); ?></li>
			<li><?php esc_html_e( 'Review both suggestions, edit them if needed, then save or update the post to use them.', 'ostheimer-seo' ); ?></li>
		</ol>
		<p><?php esc_html_e( 'AI drafts only these two SEO fields. It does not write the article, research keywords or guarantee rankings. Search engines may show different text. Ordinary SEO templates work without AI.', 'ostheimer-seo' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php wp_nonce_field( 'native_seo_ai_save' ); ?>
			<input type="hidden" name="action" value="native_seo_ai_save">
			<?php if ( $choice ) : ?>
			<h3><?php esc_html_e( 'Choose where drafts are created', 'ostheimer-seo' ); ?></h3>
			<fieldset id="native-seo-ai-backend">
				<legend class="screen-reader-text"><?php esc_html_e( 'Where drafts are created', 'ostheimer-seo' ); ?></legend>
				<p><label><input type="radio" name="native_seo_ai_backend" value="<?php echo esc_attr( Backend::WORDPRESS ); ?>" <?php checked( Backend::WORDPRESS, $backend ); ?> aria-describedby="native-seo-ai-backend-wordpress"> <strong><?php esc_html_e( 'AI provider set up in WordPress', 'ostheimer-seo' ); ?></strong></label><br>
				<span id="native-seo-ai-backend-wordpress" class="description">
				<?php
				if ( $wordpress ) {
					/* translators: %s: names of the AI providers set up in WordPress, as a list. */
					echo esc_html( sprintf( _n( 'Set up in WordPress: %s. No API key is needed here; WordPress chooses a suitable model.', 'Set up in WordPress: %s. No API key is needed here; WordPress chooses a provider and a suitable model.', count( $providers ), 'ostheimer-seo' ), wp_sprintf_l( '%l', $providers ) ) );
				} else {
					esc_html_e( 'No AI provider is set up in WordPress right now. AI drafts are paused until one is set up again, or until you choose OpenRouter below.', 'ostheimer-seo' );
				}
				?>
				<a href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>"><?php esc_html_e( 'Manage AI providers under Settings → Connectors', 'ostheimer-seo' ); ?></a></span></p>
				<p><label><input type="radio" name="native_seo_ai_backend" value="<?php echo esc_attr( Backend::OPENROUTER ); ?>" <?php checked( Backend::OPENROUTER, $backend ); ?> aria-describedby="native-seo-ai-backend-openrouter"> <strong>OpenRouter</strong></label><br>
				<span id="native-seo-ai-backend-openrouter" class="description"><?php esc_html_e( 'Your own OpenRouter API key and a model you choose. OpenRouter bills usage separately.', 'ostheimer-seo' ); ?></span></p>
			</fieldset>
			<?php else : ?>
			<input type="hidden" name="native_seo_ai_backend" value="<?php echo esc_attr( Backend::OPENROUTER ); ?>">
			<?php endif; ?>
			<div id="native-seo-ai-openrouter" <?php echo Backend::WORDPRESS === $backend ? 'hidden' : ''; ?>>
			<h3><?php esc_html_e( 'Connect your account', 'ostheimer-seo' ); ?></h3>
			<p><?php esc_html_e( 'OpenRouter gives you access to models from different providers through one account. You need an OpenRouter API key and sufficient credit; a ChatGPT subscription does not cover this usage.', 'ostheimer-seo' ); ?></p>
			<p><label for="native-seo-ai-key"><strong><?php esc_html_e( 'OpenRouter API key', 'ostheimer-seo' ); ?></strong></label><br>
			<input type="password" autocomplete="new-password" class="regular-text" id="native-seo-ai-key" name="native_seo_ai_key" value="" maxlength="512" placeholder="<?php echo $has_key ? esc_attr__( 'Key available — enter a new key to replace it', 'ostheimer-seo' ) : esc_attr__( 'Paste an OpenRouter API key', 'ostheimer-seo' ); ?>" aria-describedby="native-seo-ai-key-state native-seo-ai-key-help" <?php disabled( $managed ); ?>></p>
			<p id="native-seo-ai-key-state"><strong><?php echo esc_html( $key_status ); ?></strong></p>
			<p id="native-seo-ai-key-help" class="description"><?php esc_html_e( 'The saved key is hidden for security. Leave this field blank to keep it, or enter a new key to replace it when you save.', 'ostheimer-seo' ); ?></p>
			<p><button type="button" class="button" id="native-seo-ai-test-key" aria-describedby="native-seo-ai-key-test-help"><?php esc_html_e( 'Test API key', 'ostheimer-seo' ); ?></button></p>
			<p id="native-seo-ai-key-test-help" class="description"><?php esc_html_e( 'Checks the entered key, or the saved key if this field is blank, with OpenRouter. No article content is sent, no text is generated and no changes are saved. A server-configured key takes priority.', 'ostheimer-seo' ); ?></p>
			<p id="native-seo-ai-key-test-status" role="status" aria-live="polite"></p>
			<?php
			if ( '' !== $settings['secret'] ) :
				?>
				<p><label><input type="checkbox" name="native_seo_ai_remove" value="1"> <?php esc_html_e( 'Remove stored API key', 'ostheimer-seo' ); ?></label></p><?php endif; ?>
			<p><a href="https://openrouter.ai/settings/keys" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create an OpenRouter key', 'ostheimer-seo' ); ?></a></p>
			<h3><?php esc_html_e( 'Choose a model', 'ostheimer-seo' ); ?></h3>
			<p><?php esc_html_e( 'Load the current catalogue, then search by model or provider. The list includes text models that support the required response format, with newer models first. Compare prices and try a lower-cost model for these short drafts.', 'ostheimer-seo' ); ?></p>
			<p><button type="button" class="button" id="native-seo-ai-load-models" aria-describedby="native-seo-ai-catalogue-consent"><?php esc_html_e( 'Load current models from OpenRouter', 'ostheimer-seo' ); ?></button></p>
			<p id="native-seo-ai-catalogue-consent" class="description"><?php esc_html_e( 'Clicking this button contacts OpenRouter from your server to fetch its public catalogue. No API key or article content is sent. It does not enable AI writing.', 'ostheimer-seo' ); ?></p>
			<p id="native-seo-ai-model-status" role="status"></p>
			<div id="native-seo-ai-catalogue" hidden>
				<p><label for="native-seo-ai-search"><?php esc_html_e( 'Search models or providers', 'ostheimer-seo' ); ?></label><br><input type="search" id="native-seo-ai-search" class="regular-text" autocomplete="off"></p>
				<p><label for="native-seo-ai-model-list"><?php esc_html_e( 'Available models', 'ostheimer-seo' ); ?></label><br><select id="native-seo-ai-model-list" size="7" aria-describedby="native-seo-ai-model-price"></select></p>
			</div>
			<p><label for="native-seo-ai-model"><strong><?php esc_html_e( 'Selected model (OpenRouter ID)', 'ostheimer-seo' ); ?></strong></label><br>
			<input type="text" class="regular-text" id="native-seo-ai-model" name="native_seo_ai_model" maxlength="200" value="<?php echo esc_attr( $settings['model'] ); ?>" aria-describedby="native-seo-ai-model-help native-seo-ai-model-price"></p>
			<p id="native-seo-ai-model-help" class="description"><?php esc_html_e( 'Select from the loaded list or paste a model ID from OpenRouter. Your saved model stays selected until you change it. Availability depends on your OpenRouter account and provider settings.', 'ostheimer-seo' ); ?></p>
			<p id="native-seo-ai-model-price" class="description" aria-live="polite"></p>
			<p class="description"><?php esc_html_e( 'Prices are in USD per million tokens (pieces of text), not per suggestion. Actual cost depends on the amount of text and any model reasoning. OpenRouter bills usage separately; set a spending limit on your key.', 'ostheimer-seo' ); ?> <a href="https://openrouter.ai/models" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Browse models and prices', 'ostheimer-seo' ); ?></a></p>
			</div>
			<h3><?php esc_html_e( 'Control when content is sent', 'ostheimer-seo' ); ?></h3>
			<p><strong><?php echo $settings['enabled'] ? esc_html__( 'AI suggestions are enabled.', 'ostheimer-seo' ) : esc_html__( 'AI suggestions are disabled.', 'ostheimer-seo' ); ?></strong></p>
			<p><label><input type="checkbox" name="native_seo_ai_enabled" value="1" <?php checked( $settings['enabled'] ); ?>> <?php echo $choice ? esc_html__( 'Enable AI suggestions: allow the title and up to 16,000 characters of article text, including unsaved drafts, to be sent to the service chosen above — through WordPress to the AI provider set up under Settings → Connectors, or to OpenRouter and the selected model provider. Password-protected posts are excluded.', 'ostheimer-seo' ) : esc_html__( 'Enable AI suggestions: allow the title and up to 16,000 characters of article text, including unsaved drafts, to be sent to OpenRouter and the selected model provider. Password-protected posts are excluded.', 'ostheimer-seo' ); ?></label></p>
			<p><?php echo $choice ? esc_html__( 'With the AI provider set up in WordPress, its own terms and privacy policy apply.', 'ostheimer-seo' ) . ' ' : ''; ?><a href="https://openrouter.ai/privacy"><?php esc_html_e( 'OpenRouter privacy policy', 'ostheimer-seo' ); ?></a> · <a href="https://openrouter.ai/terms"><?php esc_html_e( 'OpenRouter terms', 'ostheimer-seo' ); ?></a></p>
			<p><label><input type="checkbox" name="native_seo_ai_automatic" value="1" <?php checked( $settings['automatic'] ); ?>> <?php echo $choice ? esc_html__( 'Also suggest missing SEO text automatically in the editor (optional). Runs once per editor session when enough content is available and may cost credit with the chosen AI service. Existing text is preserved; review and save the post to apply suggestions.', 'ostheimer-seo' ) : esc_html__( 'Also suggest missing SEO text automatically in the editor (optional). Runs once per editor session when enough content is available and uses OpenRouter credit. Existing text is preserved; review and save the post to apply suggestions.', 'ostheimer-seo' ); ?></label></p>
			<p class="description"><?php esc_html_e( 'Leave automatic suggestions off to send content only when you click “Suggest title and description”.', 'ostheimer-seo' ); ?></p>
			<?php submit_button( __( 'Save AI settings', 'ostheimer-seo' ), 'secondary', 'submit', false ); ?>
		</form></section>
		<?php
	}
}
