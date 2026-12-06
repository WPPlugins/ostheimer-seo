<?php
/**
 * Runs importers from the settings page.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Admin;

use Native_SEO\Compatibility\Legacy_Sitemaps;
use Native_SEO\Import\Importer;
use Native_SEO\Plugin;

/**
 * Handles the `admin-post.php?action=native_seo_import` request.
 *
 * Large sites are processed in batches. Between batches the browser is sent
 * a tiny page that reloads itself, because a chain of HTTP redirects would hit
 * the browsers' redirect limit after roughly twenty hops (ADR 0006).
 */
final class Import_Controller {

	/**
	 * The admin-post action name.
	 */
	public const ACTION = 'native_seo_import';

	/**
	 * Nonce action for the "import finished" notice on the settings page.
	 */
	public const NOTICE_NONCE = 'native_seo_import_notice';

	/**
	 * Hook into admin-post.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Run one batch, then either continue or report back to the settings page.
	 */
	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to import SEO data on this site.', 'ostheimer-seo' ), 403 );
		}

		check_admin_referer( self::ACTION );

		$slug     = isset( $_REQUEST['importer'] ) ? sanitize_key( wp_unslash( $_REQUEST['importer'] ) ) : '';
		$importer = Plugin::importer( $slug );

		if ( ! $importer instanceof Importer ) {
			wp_die( esc_html__( 'Unknown importer.', 'ostheimer-seo' ), 400 );
		}

		$offset    = isset( $_REQUEST['offset'] ) ? absint( $_REQUEST['offset'] ) : 0;
		$posts     = isset( $_REQUEST['posts'] ) ? absint( $_REQUEST['posts'] ) : 0;
		$values    = isset( $_REQUEST['values'] ) ? absint( $_REQUEST['values'] ) : 0;
		$total     = isset( $_REQUEST['total'] ) ? absint( $_REQUEST['total'] ) : $importer->count();
		$overwrite = ! empty( $_REQUEST['overwrite'] );

		/**
		 * Filters how many posts one import request handles.
		 *
		 * @since 0.1.0
		 *
		 * @param int      $batch_size Default 200.
		 * @param Importer $importer   The importer.
		 */
		$batch_size = max( 1, (int) apply_filters( 'native_seo_import_batch_size', 200, $importer ) );

		$result  = $importer->run( $offset, $batch_size, $overwrite );
		$posts  += $result->posts;
		$values += $result->values;

		if ( ! $result->done ) {
			$next = add_query_arg(
				array(
					'action'    => self::ACTION,
					'importer'  => $importer->slug(),
					'offset'    => $offset + $batch_size,
					'posts'     => $posts,
					'values'    => $values,
					'total'     => $total,
					'overwrite' => $overwrite ? 1 : 0,
					'_wpnonce'  => wp_create_nonce( self::ACTION ),
				),
				admin_url( 'admin-post.php' )
			);
			$this->continue_page( $next, $importer->label(), $posts, $total );
		}

		// The source's sitemap rewrite rules may still be stored (ADR 0030).
		Legacy_Sitemaps::schedule_rebuild();

		$done = add_query_arg(
			array(
				'page'              => Settings_Page::SLUG,
				'native_seo_import' => $importer->slug(),
				'posts'             => $posts,
				'values'            => $values,
				'_wpnonce'          => wp_create_nonce( self::NOTICE_NONCE ),
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $done );
		exit;
	}

	/**
	 * Print a minimal page that loads the next batch, then stop.
	 *
	 * @param string $next_url URL of the next batch.
	 * @param string $label    Importer label.
	 * @param int    $done     Posts handled so far.
	 * @param int    $total    Posts in total.
	 */
	private function continue_page( string $next_url, string $label, int $done, int $total ): never {
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php echo esc_attr( get_option( 'blog_charset' ) ); ?>">
	<meta http-equiv="refresh" content="0;url=<?php echo esc_url( $next_url ); ?>">
	<title><?php esc_html_e( 'Importing…', 'ostheimer-seo' ); ?></title>
</head>
<body>
	<p>
		<?php
		printf(
			/* translators: 1: source plugin name, 2: items done, 3: posts in total. */
			esc_html__( 'Importing from %1$s: %2$s of %3$s items done.', 'ostheimer-seo' ),
			esc_html( $label ),
			esc_html( number_format_i18n( $done ) ),
			esc_html( number_format_i18n( $total ) )
		);
		?>
	</p>
	<p><a href="<?php echo esc_url( $next_url ); ?>"><?php esc_html_e( 'Continue', 'ostheimer-seo' ); ?></a></p>
</body>
</html>
		<?php
		exit;
	}
}
