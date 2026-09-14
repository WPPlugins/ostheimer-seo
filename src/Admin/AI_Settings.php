<?php
/** Explicit AI connection and consent.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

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
		$settings['model']     = isset( $_POST['native_seo_ai_model'] ) && is_string( $_POST['native_seo_ai_model'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['native_seo_ai_model'] ) ), 0, 200 ) : '';
		$settings['enabled']   = isset( $_POST['native_seo_ai_enabled'] );
		$settings['automatic'] = $settings['enabled'] && isset( $_POST['native_seo_ai_automatic'] );
		update_option( Generator::OPTION, $settings, false );
		wp_safe_redirect( admin_url( 'admin.php?page=native-seo&ai-saved=1#native-seo-ai' ) );
		exit;
	}
	/** Show setup and an honest connection state without a network request. */
	public function render(): void {
		$settings = Generator::settings();
		?>
		<section id="native-seo-ai" tabindex="-1">
		<h2><?php esc_html_e( 'AI assistance', 'ostheimer-seo' ); ?></h2>
		<p><?php esc_html_e( 'Generate titles and descriptions from your content with your own OpenRouter key. Ordinary SEO templates work without AI or an account.', 'ostheimer-seo' ); ?></p>
		<p><strong><?php echo Generator::ready() ? esc_html__( 'Configured. The next generation will test the connection.', 'ostheimer-seo' ) : esc_html__( 'AI is not connected.', 'ostheimer-seo' ); ?></strong></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php wp_nonce_field( 'native_seo_ai_save' ); ?>
			<input type="hidden" name="action" value="native_seo_ai_save">
			<p><label for="native-seo-ai-key"><strong><?php esc_html_e( 'OpenRouter API key', 'ostheimer-seo' ); ?></strong></label><br>
			<input type="password" autocomplete="new-password" class="regular-text" id="native-seo-ai-key" name="native_seo_ai_key" value="" <?php disabled( defined( 'NATIVE_SEO_OPENROUTER_KEY' ) ); ?>></p>
			<p class="description"><?php esc_html_e( 'Stored encrypted on your server and never sent to the browser. Leave blank to keep the current key. A key configured in wp-config.php takes priority.', 'ostheimer-seo' ); ?></p>
			<?php
			if ( '' !== $settings['secret'] ) :
				?>
				<p><label><input type="checkbox" name="native_seo_ai_remove" value="1"> <?php esc_html_e( 'Remove stored API key', 'ostheimer-seo' ); ?></label></p><?php endif; ?>
			<p><a href="https://openrouter.ai/settings/keys" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create an OpenRouter key', 'ostheimer-seo' ); ?></a></p>
			<p><label for="native-seo-ai-model"><strong><?php esc_html_e( 'AI model', 'ostheimer-seo' ); ?></strong></label><br>
			<select id="native-seo-ai-model" name="native_seo_ai_model">
			<?php
			$models = array(
				'openai/gpt-4.1-mini' => 'GPT-4.1 Mini',
				'openai/gpt-4o-mini'  => 'GPT-4o Mini',
			);
			if ( ! isset( $models[ $settings['model'] ] ) && '' !== $settings['model'] ) {
				$models[ $settings['model'] ] = $settings['model']; } foreach ( $models as $id => $label ) :
				?>
			<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['model'], $id ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?></select></p>
			<p class="description"><?php esc_html_e( 'Choose a text model with JSON output support. Usage is billed by OpenRouter; set a spending limit on your key there.', 'ostheimer-seo' ); ?> <a href="https://openrouter.ai/models" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Browse models and prices', 'ostheimer-seo' ); ?></a></p>
			<p><label><input type="checkbox" name="native_seo_ai_enabled" value="1" <?php checked( $settings['enabled'] ); ?>> <?php esc_html_e( 'Enable AI: allow article titles and text, including drafts, to be sent to OpenRouter and its selected model provider for generation.', 'ostheimer-seo' ); ?></label></p>
			<p><a href="https://openrouter.ai/privacy"><?php esc_html_e( 'OpenRouter privacy policy', 'ostheimer-seo' ); ?></a> · <a href="https://openrouter.ai/terms"><?php esc_html_e( 'OpenRouter terms', 'ostheimer-seo' ); ?></a></p>
			<p><label><input type="checkbox" name="native_seo_ai_automatic" value="1" <?php checked( $settings['automatic'] ); ?>> <?php esc_html_e( 'Automatically fill missing SEO text when the editor opens. Uses API credit. Existing text is preserved; save the post to publish the generated text.', 'ostheimer-seo' ); ?></label></p>
			<?php submit_button( __( 'Save AI settings', 'ostheimer-seo' ), 'secondary', 'submit', false ); ?>
		</form></section>
		<?php
	}
}
