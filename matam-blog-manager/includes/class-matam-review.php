<?php
/**
 * Review request: a small card asking for a review on WordPress.org, shown 3 days after install.
 * "Maybe later" (or closing it) brings it back 7 days later; "Rate Matam" or "I already did" hide it for good.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request.
 */
class Matam_Review {

	const INSTALLED = 'matam_installed';
	const META      = 'matam_review';
	const FIRST     = 3 * DAY_IN_SECONDS;
	const WAIT      = 7 * DAY_IN_SECONDS;
	const URL       = 'https://wordpress.org/support/plugin/matam-blog-manager/reviews/#new-post';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( ! get_option( self::INSTALLED ) ) {
			update_option( self::INSTALLED, time(), false );
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_matam_review', array( __CLASS__, 'answer' ) );
	}

	/**
	 * Screens where the card may appear: Dashboard, Plugins and Matam's dashboard.
	 *
	 * @return bool
	 */
	private static function right_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || 'toplevel_page_' . Matam_Admin::SLUG === $screen->id;
	}

	/**
	 * Should the card show for this user now?
	 *
	 * @return bool
	 */
	public static function due() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$state = get_user_meta( get_current_user_id(), self::META, true );
		if ( 'done' === $state ) {
			return false;
		}
		$installed = (int) get_option( self::INSTALLED );
		$next      = is_numeric( $state ) ? (int) $state : $installed + self::FIRST;
		/**
		 * Show the review request (return false to never show it).
		 *
		 * @param bool $show Whether it is due.
		 */
		return (bool) apply_filters( 'matam_show_review_request', $installed && time() >= $next );
	}

	/**
	 * Number of changes Matam has logged, for the message.
	 *
	 * @return int
	 */
	private static function designs() {
		$log = Matam_Activity::query( array( 'per_page' => 1 ) );
		return (int) $log['total'];
	}

	/**
	 * Style and script, only when the card shows.
	 */
	public static function assets() {
		if ( ! self::right_screen() || ! self::due() ) {
			return;
		}
		wp_enqueue_style( 'matam-review', MATAM_URL . 'assets/css/review.css', array(), matam_asset_version( 'assets/css/review.css' ) );
		wp_enqueue_script( 'matam-review', MATAM_URL . 'assets/js/review.js', array(), matam_asset_version( 'assets/js/review.js' ), true );
	}

	/**
	 * The card.
	 */
	public static function render() {
		if ( ! wp_script_is( 'matam-review', 'enqueued' ) ) {
			return;
		}
		$count = self::designs();
		?>
		<div class="matam-review" id="matam-review" role="dialog" aria-labelledby="matam-review-title" data-nonce="<?php echo esc_attr( wp_create_nonce( 'matam_review' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<button type="button" class="matam-review__close" data-answer="later" aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">&times;</button>
			<div class="matam-review__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
			<h2 id="matam-review-title"><?php esc_html_e( 'Enjoying Matam Blog Manager?', 'matam-blog-manager' ); ?></h2>
			<p>
				<?php
				if ( $count > 0 ) {
					/* translators: %s: number of changes. */
					echo esc_html( sprintf( _n( 'Matam has helped with %s change to your posts so far.', 'Matam has helped with %s changes to your posts so far.', $count, 'matam-blog-manager' ), number_format_i18n( $count ) ) ) . ' ';
				}
				esc_html_e( 'A 5-star review on WordPress.org takes a minute and helps other bloggers find it. Thank you!', 'matam-blog-manager' );
				?>
			</p>
			<p class="matam-review__actions">
				<a class="button button-primary" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener" data-answer="done"><?php esc_html_e( 'Rate Matam on WordPress.org', 'matam-blog-manager' ); ?></a>
				<button type="button" class="button" data-answer="later"><?php esc_html_e( 'Maybe later', 'matam-blog-manager' ); ?></button>
				<button type="button" class="button-link" data-answer="done"><?php esc_html_e( 'I already did', 'matam-blog-manager' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the answer.
	 */
	public static function answer() {
		check_ajax_referer( 'matam_review' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$answer = isset( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '';
		update_user_meta( get_current_user_id(), self::META, 'done' === $answer ? 'done' : (string) ( time() + self::WAIT ) );
		wp_send_json_success();
	}
}
