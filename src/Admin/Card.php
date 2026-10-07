<?php
/**
 * Shared markup of the settings page cards.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

/**
 * The numbered header every card on the settings page starts with (ADR 0027).
 *
 * Kept in one place so the Settings API sections, the import card and the AI
 * card cannot drift apart.
 */
final class Card {

	/**
	 * Print the header of one card: number badge, heading, one-line subtitle.
	 *
	 * @param int    $number   Position of the card on the page, 1-based; 0 prints no badge.
	 * @param string $title    Heading text, already translated.
	 * @param string $subtitle One line under the heading, already translated; may be empty.
	 */
	public static function header( int $number, string $title, string $subtitle = '' ): void {
		?>
		<div class="native-seo-card__header">
			<?php if ( $number > 0 ) : ?>
				<span class="native-seo-card__number" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $number ) ); ?></span>
			<?php endif; ?>
			<div>
				<h2><?php echo esc_html( $title ); ?></h2>
				<?php if ( '' !== $subtitle ) : ?>
					<p class="native-seo-card__subtitle"><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
