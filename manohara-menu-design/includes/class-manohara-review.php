<?php
/**
 * Review request: a small card asking for a review on WordPress.org, shown 3 days after install.
 * "Maybe later" (or closing it) brings it back 7 days later; "Rate Manohara" or "I already did" hide it for good.
 *
 * @package ManoharaMenuDesign
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request.
 */
class Manohara_Review {

	const INSTALLED = 'manohara_installed';
	const META      = 'manohara_review';
	const FIRST     = 3 * DAY_IN_SECONDS;
	const WAIT      = 7 * DAY_IN_SECONDS;
	const URL       = 'https://wordpress.org/support/plugin/manohara-menu-design/reviews/#new-post';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( ! get_option( self::INSTALLED ) ) {
			update_option( self::INSTALLED, time(), false );
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render' ) );
		add_action( 'wp_ajax_manohara_review', array( __CLASS__, 'answer' ) );
	}

	/**
	 * Screens where the card may appear: Dashboard, Plugins and Manohara's own screen.
	 *
	 * @return bool
	 */
	private static function right_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || false !== strpos( (string) $screen->id, Manohara_Admin::PAGE );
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
		return (bool) apply_filters( 'manohara_show_review_request', $installed && time() >= $next );
	}

	/**
	 * Number of menu designs made, for the message.
	 *
	 * @return int
	 */
	private static function designs() {
		return class_exists( 'Manohara_Store' ) && method_exists( 'Manohara_Store', 'designs' ) ? count( (array) Manohara_Store::designs() ) : 0;
	}

	/**
	 * Style and script, only when the card shows.
	 */
	public static function assets() {
		if ( ! self::right_screen() || ! self::due() ) {
			return;
		}
		wp_enqueue_style( 'manohara-review', MANOHARA_URL . 'assets/css/review.css', array(), manohara_asset_version( 'assets/css/review.css' ) );
		wp_enqueue_script( 'manohara-review', MANOHARA_URL . 'assets/js/review.js', array(), manohara_asset_version( 'assets/js/review.js' ), true );
	}

	/**
	 * The card.
	 */
	public static function render() {
		if ( ! wp_script_is( 'manohara-review', 'enqueued' ) ) {
			return;
		}
		$count = self::designs();
		?>
		<div class="manohara-review" id="manohara-review" role="dialog" aria-labelledby="manohara-review-title" data-nonce="<?php echo esc_attr( wp_create_nonce( 'manohara_review' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<button type="button" class="manohara-review__close" data-answer="later" aria-label="<?php esc_attr_e( 'Close', 'manohara-menu-design' ); ?>">&times;</button>
			<div class="manohara-review__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
			<h2 id="manohara-review-title"><?php esc_html_e( 'Enjoying Manohara Menu Design?', 'manohara-menu-design' ); ?></h2>
			<p>
				<?php
				if ( $count > 0 ) {
					/* translators: %s: number of menu designs. */
					echo esc_html( sprintf( _n( 'Your site has %s menu design made with Manohara.', 'Your site has %s menu designs made with Manohara.', $count, 'manohara-menu-design' ), number_format_i18n( $count ) ) ) . ' ';
				}
				esc_html_e( 'A 5-star review on WordPress.org takes a minute and helps others find a better menu for their site. Thank you!', 'manohara-menu-design' );
				?>
			</p>
			<p class="manohara-review__actions">
				<a class="button button-primary" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener" data-answer="done"><?php esc_html_e( 'Rate Manohara on WordPress.org', 'manohara-menu-design' ); ?></a>
				<button type="button" class="button" data-answer="later"><?php esc_html_e( 'Maybe later', 'manohara-menu-design' ); ?></button>
				<button type="button" class="button-link" data-answer="done"><?php esc_html_e( 'I already did', 'manohara-menu-design' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * Save the answer.
	 */
	public static function answer() {
		check_ajax_referer( 'manohara_review' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$answer = isset( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '';
		update_user_meta( get_current_user_id(), self::META, 'done' === $answer ? 'done' : (string) ( time() + self::WAIT ) );
		wp_send_json_success();
	}
}
