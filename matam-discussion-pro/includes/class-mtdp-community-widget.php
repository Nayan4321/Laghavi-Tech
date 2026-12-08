<?php
/**
 * Classic widget for the community lists (block themes use the "Community (Matam)" block instead).
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Community widget.
 */
class MTDP_Community_Widget extends WP_Widget {

	/**
	 * Set up.
	 */
	public function __construct() {
		parent::__construct(
			'mtdp_community',
			__( 'Community (Matam)', 'matam-discussion-pro' ),
			array( 'description' => __( 'Leaderboard, top commenters, most liked comments or trending discussions.', 'matam-discussion-pro' ) )
		);
	}

	/**
	 * Output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args(
			$instance,
			array(
				'show'   => 'leaderboard',
				'count'  => 5,
				'period' => 'month',
				'title'  => '',
			)
		);
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		echo MTDP_Community::render_block( $instance ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$i     = wp_parse_args(
			$instance,
			array(
				'show'   => 'leaderboard',
				'count'  => 5,
				'period' => 'month',
				'title'  => '',
			)
		);
		$shows = array(
			'leaderboard'    => __( 'Leaderboard', 'matam-discussion-pro' ),
			'top_commenters' => __( 'Top commenters', 'matam-discussion-pro' ),
			'most_liked'     => __( 'Most liked comments', 'matam-discussion-pro' ),
			'trending'       => __( 'Trending discussions', 'matam-discussion-pro' ),
		);
		?>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title (empty = default)', 'matam-discussion-pro' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $i['title'] ); ?>" /></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'show' ) ); ?>"><?php esc_html_e( 'Show', 'matam-discussion-pro' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'show' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show' ) ); ?>">
				<?php foreach ( $shows as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $i['show'], $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'period' ) ); ?>"><?php esc_html_e( 'Period', 'matam-discussion-pro' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'period' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'period' ) ); ?>">
				<option value="week" <?php selected( $i['period'], 'week' ); ?>><?php esc_html_e( 'Last 7 days', 'matam-discussion-pro' ); ?></option>
				<option value="month" <?php selected( $i['period'], 'month' ); ?>><?php esc_html_e( 'Last 30 days', 'matam-discussion-pro' ); ?></option>
				<option value="all" <?php selected( $i['period'], 'all' ); ?>><?php esc_html_e( 'All time', 'matam-discussion-pro' ); ?></option>
			</select></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( 'How many', 'matam-discussion-pro' ); ?></label>
			<input class="tiny-text" type="number" min="1" max="20" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" value="<?php echo esc_attr( $i['count'] ); ?>" /></p>
		<?php
		return '';
	}

	/**
	 * Save.
	 *
	 * @param array $new New.
	 * @param array $old Old.
	 * @return array
	 */
	public function update( $new, $old ) {
		unset( $old );
		return array(
			'title'  => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ),
			'show'   => in_array( isset( $new['show'] ) ? $new['show'] : '', array( 'leaderboard', 'top_commenters', 'most_liked', 'trending' ), true ) ? $new['show'] : 'leaderboard',
			'period' => in_array( isset( $new['period'] ) ? $new['period'] : '', array( 'week', 'month', 'all' ), true ) ? $new['period'] : 'month',
			'count'  => min( 20, max( 1, absint( isset( $new['count'] ) ? $new['count'] : 5 ) ) ),
		);
	}
}
