<?php
/**
 * The Matam Dashboard (first screen) and the Health screen (article scores and broken links).
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Health.
 */
class Matam_Health {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Screens.
	 */
	public static function pages() {
		Matam_Admin::add_page( 'matam', __( 'Matam Blog Manager', 'matam-blog-manager' ), __( 'Dashboard', 'matam-blog-manager' ), '', array( __CLASS__, 'dashboard' ), 0 );
		Matam_Admin::add_page( 'matam-health', __( 'Article health', 'matam-blog-manager' ), __( 'Health', 'matam-blog-manager' ), '', array( __CLASS__, 'health_page' ), 40 );
	}

	/**
	 * Assets on the two screens.
	 */
	public static function assets() {
		if ( Matam_Admin::is_screen( array( 'matam', 'matam-health' ) ) ) {
			Matam_Freshness::enqueue();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Figures                                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * SQL list of placeholders + values for the Matam post types.
	 *
	 * @return array [ string placeholders, string[] types ]
	 */
	private static function types_in() {
		$types = Matam_Settings::post_types();
		return array( implode( ',', array_fill( 0, count( $types ), '%s' ) ), $types );
	}

	/**
	 * Site-wide health figures for published posts.
	 *
	 * @return array
	 */
	public static function stats() {
		global $wpdb;
		list( $in, $types ) = self::types_in();
		$counts = array(
			'publish' => 0,
			'draft'   => 0,
			'future'  => 0,
			'pending' => 0,
		);
		foreach ( $types as $t ) {
			$c = wp_count_posts( $t );
			foreach ( $counts as $k => $v ) {
				$counts[ $k ] += isset( $c->$k ) ? (int) $c->$k : 0;
			}
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Placeholders built from the list; figures change all the time.
		$scores = $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_status = 'publish' AND p.post_type IN ({$in})", array_merge( array( Matam_Freshness::META ), $types ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is placeholders only.
		$issues = $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_status = 'publish' AND p.post_type IN ({$in})", array_merge( array( Matam_Freshness::ISSUES ), $types ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is placeholders only.
		$new30  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ({$in}) AND post_date_gmt >= %s", array_merge( $types, array( gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is placeholders only.
		$upd30  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ({$in}) AND post_modified_gmt >= %s AND post_date_gmt < %s", array_merge( $types, array( gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is placeholders only.
		// phpcs:enable
		$bands = array(
			'good' => 0,
			'fair' => 0,
			'poor' => 0,
		);
		$sum   = 0;
		foreach ( $scores as $s ) {
			$sum += (int) $s;
			++$bands[ Matam_Freshness::band( (int) $s ) ];
		}
		$issue_counts = array();
		foreach ( $issues as $raw ) {
			$list = maybe_unserialize( $raw );
			foreach ( is_array( $list ) ? array_keys( $list ) : array() as $key ) {
				$issue_counts[ $key ] = isset( $issue_counts[ $key ] ) ? $issue_counts[ $key ] + 1 : 1;
			}
		}
		arsort( $issue_counts );
		return array(
			'counts'   => $counts,
			'scored'   => count( $scores ),
			'unscored' => max( 0, $counts['publish'] - count( $scores ) ),
			'average'  => $scores ? (int) round( $sum / count( $scores ) ) : null,
			'bands'    => $bands,
			'issues'   => $issue_counts,
			'new30'    => $new30,
			'upd30'    => $upd30,
			'links'    => Matam_Links::counts(),
		);
	}

	/**
	 * Published posts per week for the last 12 weeks (oldest first).
	 *
	 * @return array[] { start (Unix), count }
	 */
	public static function weekly() {
		global $wpdb;
		list( $in, $types ) = self::types_in();
		$start_of_week = (int) get_option( 'start_of_week', 1 );
		$today         = strtotime( current_time( 'Y-m-d' ) . ' 00:00:00' );
		$dow           = (int) gmdate( 'w', $today );
		$week0         = $today - ( ( $dow - $start_of_week + 7 ) % 7 ) * DAY_IN_SECONDS - 11 * WEEK_IN_SECONDS;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built from the list.
		$dates = $wpdb->get_col( $wpdb->prepare( "SELECT post_date FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ({$in}) AND post_date >= %s", array_merge( $types, array( gmdate( 'Y-m-d H:i:s', $week0 ) ) ) ) );
		$weeks = array();
		for ( $i = 0; $i < 12; $i++ ) {
			$weeks[] = array(
				'start' => $week0 + $i * WEEK_IN_SECONDS,
				'count' => 0,
			);
		}
		foreach ( $dates as $d ) {
			$i = (int) floor( ( strtotime( $d ) - $week0 ) / WEEK_IN_SECONDS );
			if ( $i >= 0 && $i < 12 ) {
				++$weeks[ $i ]['count'];
			}
		}
		return $weeks;
	}

	/**
	 * Published posts, for lists on the dashboard.
	 *
	 * @param array $args Extra WP_Query args.
	 * @return WP_Post[]
	 */
	private static function posts( $args ) {
		$q = new WP_Query(
			array_merge(
				array(
					'post_type'              => Matam_Settings::post_types(),
					'post_status'            => 'publish',
					'posts_per_page'         => 6,
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_term_cache' => false,
				),
				$args
			)
		);
		return $q->posts;
	}

	/**
	 * Address of the Health list with filters.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=matam-health' ) );
	}

	/**
	 * Issue badges.
	 *
	 * @param int $post_id Post.
	 * @param int $max     How many to show.
	 * @return string
	 */
	public static function badges( $post_id, $max = 3 ) {
		$issues = Matam_Freshness::issues( $post_id );
		if ( ! $issues && '' === get_post_meta( $post_id, Matam_Freshness::META, true ) ) {
			return '<span class="matam-badge">' . esc_html__( 'Not scored yet', 'matam-blog-manager' ) . '</span>';
		}
		if ( ! $issues ) {
			return '<span class="matam-badge matam-badge--ok">' . esc_html__( 'No issues', 'matam-blog-manager' ) . '</span>';
		}
		$map  = array(
			'bad'  => 'bad',
			'warn' => 'warn',
			'info' => '',
		);
		$html = '';
		$i    = 0;
		foreach ( $issues as $key => $is ) {
			if ( $i++ >= $max ) {
				break;
			}
			$mod   = isset( $map[ $is[1] ] ) && $map[ $is[1] ] ? ' matam-badge--' . $map[ $is[1] ] : '';
			$html .= '<a class="matam-badge' . esc_attr( $mod ) . '" href="' . esc_url( self::url( array( 'issue' => $key ) ) ) . '" title="' . esc_attr( $is[2] ) . '">' . esc_html( $is[0] ) . '</a> ';
		}
		if ( count( $issues ) > $max ) {
			/* translators: %d: number of other issues. */
			$html .= '<span class="matam-badge">' . esc_html( sprintf( __( '+%d more', 'matam-blog-manager' ), count( $issues ) - $max ) ) . '</span>';
		}
		return $html;
	}

	/**
	 * Score of a post (null when not scored).
	 *
	 * @param int $post_id Post.
	 * @return int|null
	 */
	private static function score( $post_id ) {
		$s = get_post_meta( $post_id, Matam_Freshness::META, true );
		return '' === $s ? null : (int) $s;
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * The Matam Dashboard.
	 */
	public static function dashboard() {
		$st      = self::stats();
		$bands   = Matam_Freshness::bands();
		$types   = Matam_Freshness::issue_types();
		$lc      = $st['links'];
		$need    = $st['bands']['fair'] + $st['bands']['poor'];
		$stale   = isset( $st['issues']['stale'] ) ? $st['issues']['stale'] : 0;
		$new_url = admin_url( 'post-new.php' );
		$actions = '<a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Article health', 'matam-blog-manager' ) . '</a> <a class="button button-primary" href="' . esc_url( $new_url ) . '">' . esc_html__( 'Write a post', 'matam-blog-manager' ) . '</a>';
		?>
		<div class="wrap matam-wrap matam-dash">
			<?php Matam_Admin::header( __( 'Dashboard', 'matam-blog-manager' ), __( 'How your blog is doing, and what to look at next.', 'matam-blog-manager' ), $actions ); ?>

			<div class="matam-dash__hero matam-card">
				<div class="matam-dash__score">
					<?php echo Matam_Freshness::ring( $st['average'], 'xl' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in ring(). ?>
					<div>
						<div class="matam-stat__label"><?php esc_html_e( 'Average article health', 'matam-blog-manager' ); ?></div>
						<p class="matam-dash__headline">
							<?php
							if ( null === $st['average'] ) {
								esc_html_e( 'Scores are being calculated. Check back in a few minutes, or calculate them now.', 'matam-blog-manager' );
							} elseif ( $need ) {
								/* translators: %s: number of articles. */
								echo esc_html( sprintf( _n( '%s article needs your attention.', '%s articles need your attention.', $need, 'matam-blog-manager' ), number_format_i18n( $need ) ) );
							} else {
								esc_html_e( 'All your articles are in good shape. Nice work!', 'matam-blog-manager' );
							}
							?>
						</p>
						<?php if ( $st['unscored'] ) : ?>
							<p class="matam-muted">
								<?php
								/* translators: %s: number of posts. */
								echo esc_html( sprintf( _n( '%s published post has no score yet.', '%s published posts have no score yet.', $st['unscored'], 'matam-blog-manager' ), number_format_i18n( $st['unscored'] ) ) );
								?>
								<button type="button" class="button-link" data-matam-recalc><?php esc_html_e( 'Calculate now', 'matam-blog-manager' ); ?></button>
							</p>
						<?php endif; ?>
						<div class="matam-recalc-progress" hidden><div class="matam-bar"><span style="width:0"></span></div><span class="matam-muted matam-recalc-text"></span></div>
					</div>
				</div>
				<div class="matam-dash__bands">
					<?php
					$total = max( 1, array_sum( $st['bands'] ) );
					echo '<div class="matam-seg" role="img" aria-label="' . esc_attr__( 'Articles by health', 'matam-blog-manager' ) . '">';
					foreach ( $st['bands'] as $k => $n ) {
						if ( $n ) {
							echo '<a href="' . esc_url( self::url( array( 'band' => $k ) ) ) . '" style="flex:' . esc_attr( $n ) . ';background:' . esc_attr( $bands[ $k ][3] ) . '" title="' . esc_attr( $bands[ $k ][0] . ': ' . $n ) . '"></a>';
						}
					}
					if ( ! array_sum( $st['bands'] ) ) {
						echo '<span style="flex:1;background:#eaecf0"></span>';
					}
					echo '</div><ul class="matam-legend">';
					foreach ( $st['bands'] as $k => $n ) {
						echo '<li><a href="' . esc_url( self::url( array( 'band' => $k ) ) ) . '"><i style="background:' . esc_attr( $bands[ $k ][3] ) . '"></i>' . esc_html( $bands[ $k ][0] ) . ' <strong>' . esc_html( number_format_i18n( $n ) ) . '</strong> <span class="matam-muted">' . esc_html( round( 100 * $n / $total ) . '%' ) . '</span></a></li>';
					}
					echo '</ul>';
					?>
				</div>
			</div>

			<div class="matam-grid matam-grid--5 matam-dash__stats">
				<a class="matam-stat" href="<?php echo esc_url( admin_url( 'admin.php?page=matam-posts' ) ); ?>">
					<div class="matam-stat__label"><?php esc_html_e( 'Published', 'matam-blog-manager' ); ?></div>
					<div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $st['counts']['publish'] ) ); ?></div>
					<div class="matam-stat__note">
						<?php
						/* translators: %s: number of posts. */
						echo esc_html( sprintf( __( '%s new in the last 30 days', 'matam-blog-manager' ), number_format_i18n( $st['new30'] ) ) );
						?>
					</div>
				</a>
				<a class="matam-stat" href="<?php echo esc_url( admin_url( 'admin.php?page=matam-posts&status=draft' ) ); ?>">
					<div class="matam-stat__label"><?php esc_html_e( 'In the works', 'matam-blog-manager' ); ?></div>
					<div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $st['counts']['draft'] + $st['counts']['pending'] ) ); ?></div>
					<div class="matam-stat__note">
						<?php
						/* translators: %s: number of posts. */
						echo esc_html( sprintf( __( '%s scheduled', 'matam-blog-manager' ), number_format_i18n( $st['counts']['future'] ) ) );
						?>
					</div>
				</a>
				<a class="matam-stat" href="<?php echo esc_url( self::url( array( 'issue' => 'stale' ) ) ); ?>">
					<div class="matam-stat__label"><?php esc_html_e( 'Need a review', 'matam-blog-manager' ); ?></div>
					<div class="matam-stat__value<?php echo $stale ? ' is-warn' : ''; ?>"><?php echo esc_html( number_format_i18n( $stale ) ); ?></div>
					<div class="matam-stat__note">
						<?php
						/* translators: %s: number of days. */
						echo esc_html( sprintf( __( 'Not updated or checked in %s days', 'matam-blog-manager' ), number_format_i18n( (int) Matam_Settings::get( 'stale_days', 365 ) ) ) );
						?>
					</div>
				</a>
				<a class="matam-stat" href="<?php echo esc_url( self::url( array( 'tab' => 'links' ) ) ); ?>">
					<div class="matam-stat__label"><?php esc_html_e( 'Broken links', 'matam-blog-manager' ); ?></div>
					<div class="matam-stat__value<?php echo $lc['broken_urls'] ? ' is-bad' : ''; ?>"><?php echo esc_html( number_format_i18n( $lc['broken_urls'] ) ); ?></div>
					<div class="matam-stat__note">
						<?php
						/* translators: %s: number of posts. */
						echo esc_html( sprintf( _n( 'In %s post', 'In %s posts', $lc['posts_with_broken'], 'matam-blog-manager' ), number_format_i18n( $lc['posts_with_broken'] ) ) );
						?>
					</div>
				</a>
				<div class="matam-stat">
					<div class="matam-stat__label"><?php esc_html_e( 'Kept fresh', 'matam-blog-manager' ); ?></div>
					<div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $st['upd30'] ) ); ?></div>
					<div class="matam-stat__note"><?php esc_html_e( 'Older posts updated in the last 30 days', 'matam-blog-manager' ); ?></div>
				</div>
			</div>

			<div class="matam-dash__cols">
				<div class="matam-dash__main">
					<div class="matam-card matam-card--flush">
						<div class="matam-card__head">
							<h2 class="matam-card__title"><?php esc_html_e( 'Posts that need attention', 'matam-blog-manager' ); ?></h2>
							<a href="<?php echo esc_url( self::url( array( 'orderby' => 'score', 'order' => 'asc' ) ) ); ?>"><?php esc_html_e( 'See all', 'matam-blog-manager' ); ?></a>
						</div>
						<?php
						$low = self::posts(
							array(
								'meta_key' => Matam_Freshness::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sort by score.
								'orderby'  => 'meta_value_num',
								'order'    => 'ASC',
								'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only posts below the good band.
									array(
										'key'     => Matam_Freshness::META,
										'value'   => 80,
										'compare' => '<',
										'type'    => 'NUMERIC',
									),
								),
							)
						);
						self::post_rows( $low, __( 'Nothing needs your attention right now.', 'matam-blog-manager' ) );
						?>
					</div>

					<div class="matam-grid matam-grid--2">
						<div class="matam-card">
							<div class="matam-card__head matam-card__head--plain">
								<h2 class="matam-card__title"><?php esc_html_e( 'Most common issues', 'matam-blog-manager' ); ?></h2>
							</div>
							<?php if ( $st['issues'] ) : ?>
								<ul class="matam-issues">
									<?php
									$top = max( 1, (int) reset( $st['issues'] ) );
									$i   = 0;
									foreach ( $st['issues'] as $key => $n ) :
										if ( $i++ >= 7 ) {
											break;
										}
										$label = isset( $types[ $key ] ) ? $types[ $key ][0] : $key;
										$sev   = isset( $types[ $key ] ) ? $types[ $key ][1] : 'info';
										?>
										<li>
											<a href="<?php echo esc_url( self::url( array( 'issue' => $key ) ) ); ?>">
												<span class="matam-issues__name"><i class="matam-dot matam-dot--<?php echo esc_attr( $sev ); ?>"></i><?php echo esc_html( $label ); ?></span>
												<strong><?php echo esc_html( number_format_i18n( $n ) ); ?></strong>
											</a>
											<div class="matam-hbar"><span style="width:<?php echo esc_attr( round( 100 * $n / $top ) ); ?>%"></span></div>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php else : ?>
								<p class="matam-empty"><?php esc_html_e( 'No issues found.', 'matam-blog-manager' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="matam-card">
							<div class="matam-card__head matam-card__head--plain">
								<h2 class="matam-card__title"><?php esc_html_e( 'Publishing, last 12 weeks', 'matam-blog-manager' ); ?></h2>
							</div>
							<?php self::weekly_chart(); ?>
						</div>
					</div>

					<div class="matam-grid matam-grid--2">
						<div class="matam-card matam-card--flush">
							<div class="matam-card__head">
								<h2 class="matam-card__title"><?php esc_html_e( 'Oldest articles', 'matam-blog-manager' ); ?></h2>
								<a href="<?php echo esc_url( self::url( array( 'orderby' => 'modified', 'order' => 'asc' ) ) ); ?>"><?php esc_html_e( 'See all', 'matam-blog-manager' ); ?></a>
							</div>
							<?php
							self::mini_rows(
								self::posts(
									array(
										'orderby'        => 'modified',
										'order'          => 'ASC',
										'posts_per_page' => 5,
									)
								),
								'modified'
							);
							?>
						</div>
						<div class="matam-card matam-card--flush">
							<div class="matam-card__head">
								<h2 class="matam-card__title"><?php esc_html_e( 'Broken links', 'matam-blog-manager' ); ?></h2>
								<a href="<?php echo esc_url( self::url( array( 'tab' => 'links' ) ) ); ?>"><?php esc_html_e( 'Fix them', 'matam-blog-manager' ); ?></a>
							</div>
							<?php self::broken_mini( $lc ); ?>
						</div>
					</div>
					<?php
					/**
					 * More cards in the main column of the Matam Dashboard.
					 *
					 * @param array $st Health figures.
					 */
					do_action( 'matam_dashboard_cards', $st );
					?>
				</div>

				<div class="matam-dash__side">
					<div class="matam-card">
						<h2 class="matam-card__title"><?php esc_html_e( 'Quick actions', 'matam-blog-manager' ); ?></h2>
						<div class="matam-quick">
							<?php
							$quick = array(
								array( 'dashicons-edit', __( 'Write a post', 'matam-blog-manager' ), $new_url ),
								array( 'dashicons-list-view', __( 'Manage posts', 'matam-blog-manager' ), admin_url( 'admin.php?page=matam-posts' ) ),
								array( 'dashicons-heart', __( 'Article health', 'matam-blog-manager' ), self::url() ),
								array( 'dashicons-admin-links', __( 'Broken links', 'matam-blog-manager' ), self::url( array( 'tab' => 'links' ) ) ),
								array( 'dashicons-layout', __( 'Blog layouts', 'matam-blog-manager' ), admin_url( 'admin.php?page=matam-layouts' ) ),
								array( 'dashicons-migrate', __( 'Move posts', 'matam-blog-manager' ), admin_url( 'admin.php?page=matam-transfer' ) ),
							);
							/**
							 * Quick action buttons on the Matam Dashboard: [ dashicon, label, url ].
							 *
							 * @param array $quick Buttons.
							 */
							$quick = (array) apply_filters( 'matam_dashboard_quick_actions', $quick );
							foreach ( $quick as $q ) {
								echo '<a href="' . esc_url( $q[2] ) . '"><span class="dashicons ' . esc_attr( $q[0] ) . '" aria-hidden="true"></span>' . esc_html( $q[1] ) . '</a>';
							}
							?>
						</div>
					</div>

					<div class="matam-card matam-card--flush">
						<div class="matam-card__head"><h2 class="matam-card__title"><?php esc_html_e( 'Coming up', 'matam-blog-manager' ); ?></h2></div>
						<?php
						$next = self::posts(
							array(
								'post_status'    => 'future',
								'orderby'        => 'date',
								'order'          => 'ASC',
								'posts_per_page' => 4,
							)
						);
						$drafts = self::posts(
							array(
								'post_status'    => array( 'draft', 'pending' ),
								'orderby'        => 'modified',
								'order'          => 'DESC',
								'posts_per_page' => max( 2, 5 - count( $next ) ),
							)
						);
						if ( ! $next && ! $drafts ) {
							echo '<p class="matam-empty">' . esc_html__( 'No drafts or scheduled posts.', 'matam-blog-manager' ) . '</p>';
						} else {
							echo '<ul class="matam-mini">';
							foreach ( array_merge( $next, $drafts ) as $p ) {
								$is_future = 'future' === $p->post_status;
								echo '<li><a href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'matam-blog-manager' ) ) . '</a><span class="matam-mini__meta">';
								if ( $is_future ) {
									echo '<span class="matam-badge matam-badge--brand">' . esc_html( get_the_date( '', $p ) . ' ' . get_the_time( '', $p ) ) . '</span>';
								} else {
									/* translators: %s: time, like "2 days". */
									echo '<span class="matam-badge">' . esc_html( get_post_status_object( $p->post_status ) ? get_post_status_object( $p->post_status )->label : $p->post_status ) . '</span> ' . esc_html( sprintf( __( 'edited %s ago', 'matam-blog-manager' ), human_time_diff( Matam_Freshness::modified_time( $p ), time() ) ) );
								}
								echo '</span></li>';
							}
							echo '</ul>';
						}
						?>
					</div>

					<div class="matam-card matam-card--flush">
						<div class="matam-card__head">
							<h2 class="matam-card__title"><?php esc_html_e( 'Recent changes', 'matam-blog-manager' ); ?></h2>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=matam-activity' ) ); ?>"><?php esc_html_e( 'Activity log', 'matam-blog-manager' ); ?></a>
						</div>
						<?php self::recent_changes(); ?>
					</div>

					<div class="matam-card matam-dash__links">
						<h2 class="matam-card__title"><?php esc_html_e( 'Link checker', 'matam-blog-manager' ); ?></h2>
						<?php if ( Matam_Links::enabled() ) : ?>
							<p>
								<?php
								/* translators: 1: number of links, 2: number of different addresses. */
								echo esc_html( sprintf( __( '%1$s links to %2$s addresses.', 'matam-blog-manager' ), number_format_i18n( $lc['links'] ), number_format_i18n( $lc['urls'] ) ) );
								?>
								<br />
								<?php
								/* translators: %s: number of links. */
								echo esc_html( sprintf( __( '%s waiting to be checked.', 'matam-blog-manager' ), number_format_i18n( $lc['waiting'] ) ) );
								?>
							</p>
							<p class="matam-muted">
								<?php
								echo esc_html(
									$lc['last_check']
										/* translators: %s: time, like "5 mins". */
										? sprintf( __( 'Last check %s ago. A few links are checked every few minutes, so your site stays fast.', 'matam-blog-manager' ), human_time_diff( $lc['last_check'], time() ) )
										: __( 'A few links are checked every few minutes, so your site stays fast.', 'matam-blog-manager' )
								);
								?>
							</p>
						<?php else : ?>
							<p class="matam-muted"><?php esc_html_e( 'The link checker is off.', 'matam-blog-manager' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=matam-settings' ) ); ?>"><?php esc_html_e( 'Turn it on', 'matam-blog-manager' ); ?></a></p>
						<?php endif; ?>
					</div>
					<?php
					/**
					 * More cards in the side column of the Matam Dashboard.
					 *
					 * @param array $st Health figures.
					 */
					do_action( 'matam_dashboard_side', $st );
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Rows of posts with score and issues (dashboard).
	 *
	 * @param WP_Post[] $posts Posts.
	 * @param string    $empty Text when empty.
	 */
	private static function post_rows( $posts, $empty ) {
		if ( ! $posts ) {
			echo '<p class="matam-empty">' . esc_html( $empty ) . '</p>';
			return;
		}
		echo '<ul class="matam-plist">';
		foreach ( $posts as $p ) {
			echo '<li>' . Matam_Freshness::ring( self::score( $p->ID ), 'sm' ) . '<div class="matam-plist__main"><a class="matam-plist__title" href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'matam-blog-manager' ) ) . '</a><div class="matam-plist__badges">' . self::badges( $p->ID, 3 ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in ring() and badges().
			echo '<button type="button" class="button button-small" data-matam-factcheck="' . esc_attr( $p->ID ) . '">' . esc_html__( 'Fact-checked', 'matam-blog-manager' ) . '</button></li>';
		}
		echo '</ul>';
	}

	/**
	 * Short post rows with a date.
	 *
	 * @param WP_Post[] $posts Posts.
	 * @param string    $which modified|date.
	 */
	private static function mini_rows( $posts, $which ) {
		if ( ! $posts ) {
			echo '<p class="matam-empty">' . esc_html__( 'No posts yet.', 'matam-blog-manager' ) . '</p>';
			return;
		}
		echo '<ul class="matam-mini">';
		foreach ( $posts as $p ) {
			$t = 'modified' === $which ? Matam_Freshness::modified_time( $p ) : get_post_time( 'U', true, $p );
			/* translators: %s: time, like "2 years". */
			echo '<li><a href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'matam-blog-manager' ) ) . '</a><span class="matam-mini__meta">' . esc_html( sprintf( __( 'updated %s ago', 'matam-blog-manager' ), human_time_diff( (int) $t, time() ) ) ) . '</span></li>';
		}
		echo '</ul>';
	}

	/**
	 * A few broken links (dashboard).
	 *
	 * @param array $lc Link counts.
	 */
	private static function broken_mini( $lc ) {
		$res = Matam_Links::query(
			array(
				'show'     => 'broken',
				'per_page' => 5,
			)
		);
		if ( ! $res['rows'] ) {
			echo '<p class="matam-empty">';
			echo esc_html( $lc['links'] ? __( 'No broken links found.', 'matam-blog-manager' ) : __( 'No links found yet.', 'matam-blog-manager' ) );
			echo '</p>';
			return;
		}
		echo '<ul class="matam-mini">';
		foreach ( $res['rows'] as $l ) {
			echo '<li><a href="' . esc_url( self::url( array( 'tab' => 'links' ) ) ) . '" class="matam-url" title="' . esc_attr( $l->url ) . '">' . esc_html( preg_replace( '#^https?://#', '', $l->url ) ) . '</a><span class="matam-mini__meta"><span class="matam-badge matam-badge--bad">' . esc_html( Matam_Links::status_label( $l->status ) ) . '</span> ' . esc_html( get_the_title( (int) $l->post_id ) ) . '</span></li>';
		}
		echo '</ul>';
	}

	/**
	 * Recent changes: from the activity log, or recently edited posts.
	 */
	private static function recent_changes() {
		$rows = Matam_Activity::query(
			array(
				'object_type' => 'post',
				'per_page'    => 7,
			)
		);
		$labels = array(
			'created'            => __( 'created', 'matam-blog-manager' ),
			'updated'            => __( 'updated', 'matam-blog-manager' ),
			'published'          => __( 'published', 'matam-blog-manager' ),
			'unpublished'        => __( 'unpublished', 'matam-blog-manager' ),
			'scheduled'          => __( 'scheduled', 'matam-blog-manager' ),
			'trashed'            => __( 'moved to trash', 'matam-blog-manager' ),
			'restored'           => __( 'restored', 'matam-blog-manager' ),
			'deleted'            => __( 'deleted', 'matam-blog-manager' ),
			'duplicated'         => __( 'duplicated', 'matam-blog-manager' ),
			'fact_checked'       => __( 'fact-checked', 'matam-blog-manager' ),
			'fact_check_removed' => __( 'fact-check removed', 'matam-blog-manager' ),
			'link_removed'       => __( 'link removed', 'matam-blog-manager' ),
			'link_replaced'      => __( 'link replaced', 'matam-blog-manager' ),
			'imported'           => __( 'imported', 'matam-blog-manager' ),
			'replaced'           => __( 'text replaced', 'matam-blog-manager' ),
			'layout'             => __( 'layout changed', 'matam-blog-manager' ),
			'expired'            => __( 'expired', 'matam-blog-manager' ),
		);
		echo '<ul class="matam-mini">';
		if ( $rows['rows'] ) {
			foreach ( $rows['rows'] as $r ) {
				$user  = $r->user_id ? get_userdata( (int) $r->user_id ) : null;
				$title = get_the_title( (int) $r->object_id );
				$link  = get_edit_post_link( (int) $r->object_id );
				$what  = isset( $labels[ $r->action ] ) ? $labels[ $r->action ] : str_replace( '_', ' ', $r->action );
				echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ? $title : '#' . $r->object_id ) . '</a>' : '<span>' . esc_html( $title ? $title : '#' . $r->object_id ) . '</span>' );
				/* translators: 1: what happened, 2: who, 3: time ago. */
				echo '<span class="matam-mini__meta">' . esc_html( sprintf( __( '%1$s by %2$s, %3$s ago', 'matam-blog-manager' ), $what, $user ? $user->display_name : __( 'the system', 'matam-blog-manager' ), human_time_diff( strtotime( $r->created . ' UTC' ), time() ) ) ) . '</span></li>';
			}
		} else {
			foreach ( self::posts(
				array(
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'orderby'        => 'modified',
					'order'          => 'DESC',
					'posts_per_page' => 6,
				)
			) as $p ) {
				$user = get_userdata( (int) get_post_meta( $p->ID, '_edit_last', true ) );
				/* translators: 1: who, 2: time ago. */
				echo '<li><a href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'matam-blog-manager' ) ) . '</a><span class="matam-mini__meta">' . esc_html( sprintf( __( 'edited by %1$s, %2$s ago', 'matam-blog-manager' ), $user ? $user->display_name : get_the_author_meta( 'display_name', (int) $p->post_author ), human_time_diff( Matam_Freshness::modified_time( $p ), time() ) ) ) . '</span></li>';
			}
		}
		echo '</ul>';
	}

	/**
	 * Column chart of posts published per week (SVG, with a table for screen readers).
	 */
	private static function weekly_chart() {
		$weeks = self::weekly();
		$max   = 1;
		$total = 0;
		foreach ( $weeks as $w ) {
			$max    = max( $max, $w['count'] );
			$total += $w['count'];
		}
		$w_svg = 360;
		$h_svg = 150;
		$base  = 128;
		$slot  = $w_svg / 12;
		$bar   = $slot - 8;
		echo '<div class="matam-wchart">';
		echo '<svg viewBox="0 0 ' . esc_attr( $w_svg ) . ' ' . esc_attr( $h_svg ) . '" class="matam-wchart__svg" aria-hidden="true" focusable="false">';
		echo '<line x1="0" x2="' . esc_attr( $w_svg ) . '" y1="' . esc_attr( $base + 0.5 ) . '" y2="' . esc_attr( $base + 0.5 ) . '" stroke="#d0d5dd" />';
		foreach ( $weeks as $i => $w ) {
			$h     = $w['count'] ? max( 4, round( ( $base - 18 ) * $w['count'] / $max ) ) : 0;
			$x     = round( $i * $slot + 4, 1 );
			$label = sprintf(
				/* translators: 1: week start date, 2: number of posts. */
				_n( 'Week of %1$s: %2$s post', 'Week of %1$s: %2$s posts', $w['count'], 'matam-blog-manager' ),
				date_i18n( get_option( 'date_format' ), $w['start'] ),
				number_format_i18n( $w['count'] )
			);
			echo '<g class="matam-wchart__col"><title>' . esc_html( $label ) . '</title><rect class="matam-wchart__hit" x="' . esc_attr( $i * $slot ) . '" y="0" width="' . esc_attr( $slot ) . '" height="' . esc_attr( $h_svg ) . '" fill="transparent" />';
			if ( $h ) {
				echo '<path d="M' . esc_attr( $x ) . ' ' . esc_attr( $base ) . ' V' . esc_attr( $base - $h + 4 ) . ' q0 -4 4 -4 h' . esc_attr( $bar - 8 ) . ' q4 0 4 4 V' . esc_attr( $base ) . ' Z" class="matam-wchart__bar" />';
			}
			if ( $w['count'] && $w['count'] === $max ) {
				echo '<text x="' . esc_attr( $x + $bar / 2 ) . '" y="' . esc_attr( $base - $h - 5 ) . '" text-anchor="middle" class="matam-wchart__val">' . esc_html( number_format_i18n( $w['count'] ) ) . '</text>';
			}
			if ( 0 === $i % 3 || 11 === $i ) {
				echo '<text x="' . esc_attr( $x + $bar / 2 ) . '" y="' . esc_attr( $h_svg - 4 ) . '" text-anchor="middle" class="matam-wchart__axis">' . esc_html( date_i18n( 'M j', $w['start'] ) ) . '</text>';
			}
			echo '</g>';
		}
		echo '</svg>';
		echo '<table class="screen-reader-text"><caption>' . esc_html__( 'Posts published per week', 'matam-blog-manager' ) . '</caption><tbody>';
		foreach ( $weeks as $w ) {
			echo '<tr><th scope="row">' . esc_html( date_i18n( get_option( 'date_format' ), $w['start'] ) ) . '</th><td>' . esc_html( number_format_i18n( $w['count'] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		/* translators: 1: number of posts, 2: average per week. */
		echo '<p class="matam-muted matam-wchart__sum">' . esc_html( sprintf( __( '%1$s posts in 12 weeks, about %2$s a week.', 'matam-blog-manager' ), number_format_i18n( $total ), number_format_i18n( $total / 12, 1 ) ) ) . '</p>';
		echo '</div>';
	}

	/* ------------------------------------------------------------------ */
	/* Health screen                                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Read a GET value.
	 *
	 * @param string $key     Key.
	 * @param string $default Fallback.
	 * @return string
	 */
	private static function get( $key, $default = '' ) {
		return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
	}

	/**
	 * Health screen: tabs Articles | Broken links (+ add-on tabs).
	 */
	public static function health_page() {
		/**
		 * Tabs of the Health screen: key => label. Print an added tab with the "matam_health_tab_{key}" action.
		 *
		 * @param array $tabs Tabs.
		 */
		$tabs = (array) apply_filters(
			'matam_health_tabs',
			array(
				'articles' => __( 'Articles', 'matam-blog-manager' ),
				'links'    => __( 'Broken links', 'matam-blog-manager' ),
			)
		);
		$tab  = sanitize_key( self::get( 'tab', 'articles' ) );
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'articles';
		}
		$actions = '<button type="button" class="button" data-matam-recalc>' . esc_html__( 'Recalculate all scores', 'matam-blog-manager' ) . '</button>';
		?>
		<div class="wrap matam-wrap matam-health">
			<?php Matam_Admin::header( __( 'Article health', 'matam-blog-manager' ), __( 'Freshness scores, missing information and broken links, post by post.', 'matam-blog-manager' ), $actions ); ?>
			<div class="matam-recalc-progress" hidden><div class="matam-bar"><span style="width:0"></span></div><span class="matam-muted matam-recalc-text"></span></div>
			<nav class="matam-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( self::url( array( 'tab' => $k ) ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'articles' === $tab ) {
				self::articles_tab();
			} elseif ( 'links' === $tab ) {
				self::links_tab();
			} else {
				do_action( 'matam_health_tab_' . $tab );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Articles list.
	 */
	private static function articles_tab() {
		$band    = sanitize_key( self::get( 'band' ) );
		$issue   = sanitize_key( self::get( 'issue' ) );
		$type    = sanitize_key( self::get( 'type' ) );
		$status  = sanitize_key( self::get( 'status', 'publish' ) );
		$cat     = absint( self::get( 'cat' ) );
		$search  = self::get( 's' );
		$orderby = sanitize_key( self::get( 'orderby', 'score' ) );
		$order   = 'desc' === strtolower( self::get( 'order', 'asc' ) ) ? 'DESC' : 'ASC';
		$paged   = max( 1, absint( self::get( 'paged', '1' ) ) );
		$types   = Matam_Settings::post_types();
		$itypes  = Matam_Freshness::issue_types();
		$bands   = Matam_Freshness::bands();

		$meta = array( 'relation' => 'AND' );
		if ( isset( $bands[ $band ] ) ) {
			$meta[] = array(
				'key'     => Matam_Freshness::META,
				'value'   => array( $bands[ $band ][1], $bands[ $band ][2] ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
		} elseif ( 'none' === $band ) {
			$meta[] = array(
				'key'     => Matam_Freshness::META,
				'compare' => 'NOT EXISTS',
			);
		}
		if ( '' !== $issue ) {
			$meta[] = array(
				'key'     => Matam_Freshness::ISSUES,
				'value'   => '"' . $issue . '"',
				'compare' => 'LIKE',
			);
		}
		if ( ! in_array( $orderby, array( 'score', 'title', 'modified', 'checked' ), true ) ) {
			$orderby = 'score';
		}
		$args  = array(
			'post_type'           => in_array( $type, $types, true ) ? $type : $types,
			'post_status'         => 'any' === $status ? array( 'publish', 'future', 'draft', 'pending', 'private' ) : ( in_array( $status, array( 'publish', 'draft', 'future', 'pending', 'private' ), true ) ? $status : 'publish' ),
			'posts_per_page'      => 25,
			'paged'               => $paged,
			'meta_query'          => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filter and sort by score.
			'orderby'             => in_array( $orderby, array( 'title', 'modified' ), true ) ? $orderby : 'ID',
			'order'               => $order,
			'matam_health_sort'   => in_array( $orderby, array( 'score', 'checked' ), true ) ? $orderby : '',
			'ignore_sticky_posts' => true,
		);
		if ( $cat ) {
			$args['cat'] = $cat;
		}
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		add_filter( 'posts_clauses', array( __CLASS__, 'sort_clauses' ), 10, 2 );
		$q = new WP_Query( $args );
		remove_filter( 'posts_clauses', array( __CLASS__, 'sort_clauses' ), 10 );
		// Score listed posts that have no score yet (cheap, at most one page).
		foreach ( $q->posts as $p ) {
			if ( '' === get_post_meta( $p->ID, Matam_Freshness::META, true ) ) {
				Matam_Freshness::calculate( $p );
			}
		}
		$base = array_filter(
			array(
				'band'   => $band,
				'issue'  => $issue,
				'type'   => $type,
				'status' => 'publish' === $status ? '' : $status,
				'cat'    => $cat ? $cat : '',
				's'      => $search,
			)
		);
		$sort_link = static function ( $key, $label ) use ( $base, $orderby, $order ) {
			$next = ( $orderby === $key && 'ASC' === $order ) ? 'desc' : 'asc';
			$ind  = $orderby === $key ? ( 'ASC' === $order ? ' ↑' : ' ↓' ) : '';
			return '<a href="' . esc_url( self::url( array_merge( $base, array( 'orderby' => $key, 'order' => $next ) ) ) ) . '">' . esc_html( $label . $ind ) . '</a>';
		};
		?>
		<form method="get" class="matam-toolbar matam-hfilters">
			<input type="hidden" name="page" value="matam-health" />
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search posts…', 'matam-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search posts', 'matam-blog-manager' ); ?>" />
			<select name="band" aria-label="<?php esc_attr_e( 'Score', 'matam-blog-manager' ); ?>">
				<option value=""><?php esc_html_e( 'All scores', 'matam-blog-manager' ); ?></option>
				<?php foreach ( $bands as $k => $b ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $band, $k ); ?>><?php echo esc_html( sprintf( '%s (%d–%d)', $b[0], $b[1], $b[2] ) ); ?></option>
				<?php endforeach; ?>
				<option value="none" <?php selected( $band, 'none' ); ?>><?php esc_html_e( 'Not scored yet', 'matam-blog-manager' ); ?></option>
			</select>
			<select name="issue" aria-label="<?php esc_attr_e( 'Issue', 'matam-blog-manager' ); ?>">
				<option value=""><?php esc_html_e( 'Any issue', 'matam-blog-manager' ); ?></option>
				<?php foreach ( $itypes as $k => $it ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $issue, $k ); ?>><?php echo esc_html( $it[0] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( count( $types ) > 1 ) : ?>
				<select name="type" aria-label="<?php esc_attr_e( 'Post type', 'matam-blog-manager' ); ?>">
					<option value=""><?php esc_html_e( 'All types', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $types as $t ) : ?>
						<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $type, $t ); ?>><?php echo esc_html( get_post_type_object( $t )->labels->name ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<select name="status" aria-label="<?php esc_attr_e( 'Status', 'matam-blog-manager' ); ?>">
				<option value="publish"><?php esc_html_e( 'Published', 'matam-blog-manager' ); ?></option>
				<option value="draft" <?php selected( $status, 'draft' ); ?>><?php esc_html_e( 'Drafts', 'matam-blog-manager' ); ?></option>
				<option value="future" <?php selected( $status, 'future' ); ?>><?php esc_html_e( 'Scheduled', 'matam-blog-manager' ); ?></option>
				<option value="any" <?php selected( $status, 'any' ); ?>><?php esc_html_e( 'All', 'matam-blog-manager' ); ?></option>
			</select>
			<?php
			wp_dropdown_categories(
				array(
					'show_option_all' => __( 'All categories', 'matam-blog-manager' ),
					'name'            => 'cat',
					'selected'        => $cat,
					'hide_empty'      => true,
					'hierarchical'    => true,
				)
			);
			?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>" />
			<input type="hidden" name="order" value="<?php echo esc_attr( strtolower( $order ) ); ?>" />
			<button class="button"><?php esc_html_e( 'Filter', 'matam-blog-manager' ); ?></button>
			<?php if ( $base ) : ?>
				<a class="button-link" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Clear filters', 'matam-blog-manager' ); ?></a>
			<?php endif; ?>
			<span class="matam-muted matam-hcount">
				<?php
				/* translators: %s: number of posts. */
				echo esc_html( sprintf( _n( '%s post', '%s posts', $q->found_posts, 'matam-blog-manager' ), number_format_i18n( $q->found_posts ) ) );
				?>
			</span>
		</form>
		<?php if ( '' !== $issue && isset( $itypes[ $issue ] ) && ! empty( $itypes[ $issue ][2] ) ) : ?>
			<div class="matam-hint"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span> <strong><?php echo esc_html( $itypes[ $issue ][0] ); ?>:</strong> <?php echo esc_html( $itypes[ $issue ][2] ); ?></div>
		<?php endif; ?>

		<div class="matam-bulkbar matam-row">
			<button type="button" class="button" data-matam-bulk="factcheck"><?php esc_html_e( 'Mark selected as fact-checked', 'matam-blog-manager' ); ?></button>
			<button type="button" class="button" data-matam-bulk="recalc"><?php esc_html_e( 'Recalculate selected', 'matam-blog-manager' ); ?></button>
		</div>
		<div class="matam-card matam-card--flush">
			<?php if ( ! $q->posts ) : ?>
				<div class="matam-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><p><?php esc_html_e( 'No posts match these filters.', 'matam-blog-manager' ); ?></p></div>
			<?php else : ?>
				<table class="matam-table matam-htable">
					<thead>
						<tr>
							<th class="matam-htable__cb"><input type="checkbox" data-matam-all aria-label="<?php esc_attr_e( 'Select all', 'matam-blog-manager' ); ?>" /></th>
							<th><?php echo $sort_link( 'score', __( 'Score', 'matam-blog-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?></th>
							<th><?php echo $sort_link( 'title', __( 'Post', 'matam-blog-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?></th>
							<th><?php esc_html_e( 'Issues', 'matam-blog-manager' ); ?></th>
							<th><?php echo $sort_link( 'modified', __( 'Updated', 'matam-blog-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?></th>
							<th><?php echo $sort_link( 'checked', __( 'Fact-checked', 'matam-blog-manager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $q->posts as $p ) :
							$checked = (string) get_post_meta( $p->ID, Matam_Freshness::CHECKED, true );
							$data    = get_post_meta( $p->ID, Matam_Freshness::DATA, true );
							$labels  = Matam_Freshness::factor_labels();
							$issues  = Matam_Freshness::issues( $p->ID );
							?>
							<tr data-id="<?php echo esc_attr( $p->ID ); ?>">
								<td class="matam-htable__cb"><input type="checkbox" value="<?php echo esc_attr( $p->ID ); ?>" aria-label="<?php esc_attr_e( 'Select', 'matam-blog-manager' ); ?>" /></td>
								<td class="matam-htable__score"><?php echo Matam_Freshness::ring( self::score( $p->ID ), 'md' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in ring(). ?></td>
								<td class="matam-htable__post">
									<a class="matam-plist__title" href="<?php echo esc_url( (string) get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'matam-blog-manager' ) ); ?></a>
									<?php if ( 'publish' !== $p->post_status ) : ?>
										<span class="matam-badge"><?php echo esc_html( get_post_status_object( $p->post_status ) ? get_post_status_object( $p->post_status )->label : $p->post_status ); ?></span>
									<?php endif; ?>
									<div class="matam-rowacts">
										<a href="<?php echo esc_url( (string) get_edit_post_link( $p->ID ) ); ?>"><?php esc_html_e( 'Edit', 'matam-blog-manager' ); ?></a> ·
										<a href="<?php echo esc_url( (string) get_permalink( $p ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'matam-blog-manager' ); ?></a> ·
										<button type="button" class="button-link" data-matam-details aria-expanded="false"><?php esc_html_e( 'Details', 'matam-blog-manager' ); ?></button> ·
										<button type="button" class="button-link" data-matam-hrefresh="<?php echo esc_attr( $p->ID ); ?>"><?php esc_html_e( 'Recalculate', 'matam-blog-manager' ); ?></button>
									</div>
								</td>
								<td class="matam-htable__issues"><?php echo self::badges( $p->ID, 3 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in badges(). ?></td>
								<td class="matam-htable__date">
									<?php
									/* translators: %s: time, like "3 months". */
									echo esc_html( sprintf( __( '%s ago', 'matam-blog-manager' ), human_time_diff( Matam_Freshness::modified_time( $p ), time() ) ) );
									?>
								</td>
								<td class="matam-htable__checked">
									<span class="matam-checked-date"><?php echo esc_html( $checked ? date_i18n( get_option( 'date_format' ), strtotime( $checked ) ) : __( 'Never', 'matam-blog-manager' ) ); ?></span>
									<button type="button" class="button button-small" data-matam-factcheck="<?php echo esc_attr( $p->ID ); ?>"><?php esc_html_e( 'Mark fact-checked', 'matam-blog-manager' ); ?></button>
								</td>
							</tr>
							<tr class="matam-htable__details" hidden>
								<td></td>
								<td colspan="5">
									<div class="matam-details">
										<div class="matam-details__factors">
											<?php
											if ( is_array( $data ) ) :
												foreach ( $data as $key => $f ) :
													$pct = ! empty( $f[1] ) ? (int) round( 100 * $f[0] / $f[1] ) : 0;
													?>
													<div class="matam-details__f">
														<div class="matam-hbox__row"><span><?php echo esc_html( isset( $labels[ $key ] ) ? $labels[ $key ] : $key ); ?></span><span class="matam-hbox__pts"><?php echo esc_html( round( (float) $f[0] ) . '/' . (int) $f[1] ); ?></span></div>
														<div class="matam-hbar"><span style="width:<?php echo esc_attr( $pct ); ?>%;background:<?php echo esc_attr( Matam_Freshness::color( $pct ) ); ?>"></span></div>
														<div class="matam-hbox__note"><?php echo esc_html( isset( $f[2] ) ? $f[2] : '' ); ?></div>
													</div>
													<?php
												endforeach;
											else :
												esc_html_e( 'Not scored yet.', 'matam-blog-manager' );
											endif;
											?>
										</div>
										<?php if ( $issues ) : ?>
											<ul class="matam-details__fixes">
												<?php foreach ( $issues as $is ) : ?>
													<li><i class="matam-dot matam-dot--<?php echo esc_attr( $is[1] ); ?>"></i><strong><?php echo esc_html( $is[0] ); ?></strong> <?php echo esc_html( $is[2] ); ?></li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
		self::pagination( $paged, (int) $q->max_num_pages, array_merge( $base, array( 'orderby' => $orderby, 'order' => strtolower( $order ) ) ) );
		/**
		 * After the article health table.
		 *
		 * @param WP_Query $q The listed posts.
		 */
		do_action( 'matam_health_after_table', $q );
	}

	/**
	 * Sort the Health list by score or fact-check date; posts without a value come last.
	 *
	 * @param array    $c Query clauses.
	 * @param WP_Query $q Query.
	 * @return array
	 */
	public static function sort_clauses( $c, $q ) {
		global $wpdb;
		$by = $q->get( 'matam_health_sort' );
		if ( ! $by ) {
			return $c;
		}
		$key        = 'score' === $by ? Matam_Freshness::META : Matam_Freshness::CHECKED;
		$order      = 'DESC' === strtoupper( (string) $q->get( 'order' ) ) ? 'DESC' : 'ASC';
		$value      = 'score' === $by ? 'CAST( mhs.meta_value AS SIGNED )' : 'mhs.meta_value';
		$c['join'] .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} mhs ON ( mhs.post_id = {$wpdb->posts}.ID AND mhs.meta_key = %s )", $key );
		$c['orderby'] = "( mhs.meta_value IS NULL ) ASC, {$value} {$order}, {$wpdb->posts}.ID DESC";
		return $c;
	}

	/**
	 * Page links.
	 *
	 * @param int    $paged Current page.
	 * @param int    $pages Pages.
	 * @param array  $args  Query args.
	 * @param string $key   Page query var.
	 */
	private static function pagination( $paged, $pages, $args, $key = 'paged' ) {
		if ( $pages < 2 ) {
			return;
		}
		echo '<div class="matam-pages">';
		$links = paginate_links(
			array(
				'base'      => add_query_arg( $key, '%#%', self::url( $args ) ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $pages,
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
		echo wp_kses_post( (string) $links );
		echo '</div>';
	}

	/**
	 * Broken links tab.
	 */
	private static function links_tab() {
		$lc     = Matam_Links::counts();
		$show   = sanitize_key( self::get( 'show', 'broken' ) );
		$where  = sanitize_key( self::get( 'where', 'all' ) );
		$search = self::get( 'ls' );
		$page   = max( 1, absint( self::get( 'lp', '1' ) ) );
		$res    = Matam_Links::query(
			array(
				'show'     => $show,
				'where'    => $where,
				'search'   => $search,
				'page'     => $page,
				'per_page' => 30,
			)
		);
		$shows  = array(
			'broken'  => __( 'Broken', 'matam-blog-manager' ),
			'blocked' => __( 'Blocked our check', 'matam-blog-manager' ),
			'waiting' => __( 'Not checked yet', 'matam-blog-manager' ),
			'all'     => __( 'All links', 'matam-blog-manager' ),
		);
		?>
		<?php if ( ! Matam_Links::enabled() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Background link checks are switched off. You can still check links here by hand.', 'matam-blog-manager' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=matam-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'matam-blog-manager' ); ?></a></p></div>
		<?php endif; ?>
		<div class="matam-grid matam-grid--4 matam-lstats">
			<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Links in posts', 'matam-blog-manager' ); ?></div><div class="matam-stat__value" data-lc="links"><?php echo esc_html( number_format_i18n( $lc['links'] ) ); ?></div><div class="matam-stat__note">
				<?php
				/* translators: %s: number of addresses. */
				echo esc_html( sprintf( __( '%s different addresses', 'matam-blog-manager' ), number_format_i18n( $lc['urls'] ) ) );
				?>
			</div></div>
			<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Broken', 'matam-blog-manager' ); ?></div><div class="matam-stat__value<?php echo $lc['broken'] ? ' is-bad' : ''; ?>" data-lc="broken"><?php echo esc_html( number_format_i18n( $lc['broken'] ) ); ?></div><div class="matam-stat__note">
				<?php
				/* translators: %s: number of posts. */
				echo esc_html( sprintf( _n( 'In %s post', 'In %s posts', $lc['posts_with_broken'], 'matam-blog-manager' ), number_format_i18n( $lc['posts_with_broken'] ) ) );
				?>
			</div></div>
			<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Waiting', 'matam-blog-manager' ); ?></div><div class="matam-stat__value" data-lc="waiting"><?php echo esc_html( number_format_i18n( $lc['waiting'] ) ); ?></div><div class="matam-stat__note"><?php esc_html_e( 'Checked a few at a time', 'matam-blog-manager' ); ?></div></div>
			<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Check now', 'matam-blog-manager' ); ?></div><div class="matam-stat__value"><button type="button" class="button button-primary" data-matam-linkcheck><?php esc_html_e( 'Check links now', 'matam-blog-manager' ); ?></button></div><div class="matam-stat__note matam-linkcheck-text">
				<?php
				echo esc_html(
					$lc['last_check']
						/* translators: %s: time, like "5 mins". */
						? sprintf( __( 'Last check %s ago', 'matam-blog-manager' ), human_time_diff( $lc['last_check'], time() ) )
						: __( 'Not run yet', 'matam-blog-manager' )
				);
				?>
			</div></div>
		</div>

		<form method="get" class="matam-toolbar">
			<input type="hidden" name="page" value="matam-health" />
			<input type="hidden" name="tab" value="links" />
			<select name="show" aria-label="<?php esc_attr_e( 'Show', 'matam-blog-manager' ); ?>">
				<?php foreach ( $shows as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $show, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="where" aria-label="<?php esc_attr_e( 'Where', 'matam-blog-manager' ); ?>">
				<option value="all"><?php esc_html_e( 'Your site and other sites', 'matam-blog-manager' ); ?></option>
				<option value="internal" <?php selected( $where, 'internal' ); ?>><?php esc_html_e( 'Links to your site', 'matam-blog-manager' ); ?></option>
				<option value="external" <?php selected( $where, 'external' ); ?>><?php esc_html_e( 'Links to other sites', 'matam-blog-manager' ); ?></option>
			</select>
			<input type="search" name="ls" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search address or post…', 'matam-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search links', 'matam-blog-manager' ); ?>" />
			<button class="button"><?php esc_html_e( 'Filter', 'matam-blog-manager' ); ?></button>
			<span class="matam-muted">
				<?php
				/* translators: %s: number of links. */
				echo esc_html( sprintf( _n( '%s link', '%s links', $res['total'], 'matam-blog-manager' ), number_format_i18n( $res['total'] ) ) );
				?>
			</span>
		</form>

		<div class="matam-card matam-card--flush">
			<?php if ( ! $res['rows'] ) : ?>
				<div class="matam-empty"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><p><?php echo esc_html( 'broken' === $show ? __( 'No broken links. Everything we checked works.', 'matam-blog-manager' ) : __( 'No links here.', 'matam-blog-manager' ) ); ?></p></div>
			<?php else : ?>
				<table class="matam-table matam-ltable">
					<thead><tr>
						<th><?php esc_html_e( 'Address', 'matam-blog-manager' ); ?></th>
						<th><?php esc_html_e( 'Result', 'matam-blog-manager' ); ?></th>
						<th><?php esc_html_e( 'In post', 'matam-blog-manager' ); ?></th>
						<th><?php esc_html_e( 'Checked', 'matam-blog-manager' ); ?></th>
						<th><?php esc_html_e( 'Fix', 'matam-blog-manager' ); ?></th>
					</tr></thead>
					<tbody>
						<?php
						foreach ( $res['rows'] as $l ) :
							$broken = Matam_Links::is_broken( $l->status );
							$cls    = $broken ? 'bad' : ( in_array( (int) $l->status, array( 401, 403, 429 ), true ) ? 'warn' : ( (int) $l->status > 0 ? 'ok' : '' ) );
							?>
							<tr data-link="<?php echo esc_attr( $l->id ); ?>" data-url="<?php echo esc_attr( $l->url ); ?>">
								<td class="matam-ltable__url">
									<a href="<?php echo esc_url( $l->url ); ?>" target="_blank" rel="noopener noreferrer nofollow" class="matam-url"><?php echo esc_html( $l->url ); ?></a>
									<div>
										<span class="matam-badge"><?php echo esc_html( $l->internal ? __( 'Your site', 'matam-blog-manager' ) : __( 'Other site', 'matam-blog-manager' ) ); ?></span>
										<?php if ( $l->uses > 1 ) : ?>
											<span class="matam-muted">
												<?php
												/* translators: %d: number of posts. */
												echo esc_html( sprintf( __( 'used in %d posts', 'matam-blog-manager' ), $l->uses ) );
												?>
											</span>
										<?php endif; ?>
									</div>
								</td>
								<td><span class="matam-badge<?php echo $cls ? ' matam-badge--' . esc_attr( $cls ) : ''; ?> matam-lstatus"><?php echo esc_html( Matam_Links::status_label( $l->status ) ); ?></span></td>
								<td><a href="<?php echo esc_url( (string) get_edit_post_link( (int) $l->post_id ) ); ?>"><?php echo esc_html( $l->post_title ? $l->post_title : __( '(no title)', 'matam-blog-manager' ) ); ?></a></td>
								<td class="matam-muted">
									<?php
									echo esc_html(
										$l->checked
											/* translators: %s: time, like "2 hours". */
											? sprintf( __( '%s ago', 'matam-blog-manager' ), human_time_diff( strtotime( $l->checked . ' UTC' ), time() ) )
											: __( 'Not yet', 'matam-blog-manager' )
									);
									?>
								</td>
								<td class="matam-ltable__acts">
									<a class="button button-small" href="<?php echo esc_url( (string) get_edit_post_link( (int) $l->post_id ) ); ?>"><?php esc_html_e( 'Edit post', 'matam-blog-manager' ); ?></a>
									<button type="button" class="button button-small" data-matam-lact="replace"><?php esc_html_e( 'Replace URL', 'matam-blog-manager' ); ?></button>
									<button type="button" class="button button-small" data-matam-lact="unlink"><?php esc_html_e( 'Unlink', 'matam-blog-manager' ); ?></button>
									<button type="button" class="button-link" data-matam-lact="recheck"><?php esc_html_e( 'Check again', 'matam-blog-manager' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
		self::pagination(
			$page,
			(int) ceil( $res['total'] / 30 ),
			array_filter(
				array(
					'tab'   => 'links',
					'show'  => $show,
					'where' => $where,
					'ls'    => $search,
				)
			),
			'lp'
		);
		?>
		<div class="matam-modal" id="matam-replace-url" role="dialog" aria-modal="true" aria-labelledby="matam-replace-title">
			<div class="matam-modal__box">
				<div class="matam-modal__head"><h2 id="matam-replace-title"><?php esc_html_e( 'Replace this address', 'matam-blog-manager' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">×</button></div>
				<div class="matam-modal__body">
					<p class="matam-muted"><?php esc_html_e( 'Old address', 'matam-blog-manager' ); ?></p>
					<p><code class="matam-replace-old"></code></p>
					<p><label for="matam-replace-new"><strong><?php esc_html_e( 'New address', 'matam-blog-manager' ); ?></strong></label><br /><input type="url" id="matam-replace-new" class="large-text" placeholder="https://" /></p>
					<p class="matam-help"><?php esc_html_e( 'Every post that links to the old address will link to the new one. The link text stays the same. Each post keeps a revision, so you can go back.', 'matam-blog-manager' ); ?></p>
				</div>
				<div class="matam-modal__foot"><button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></button><button type="button" class="button button-primary" data-matam-replace-go><?php esc_html_e( 'Replace in all posts', 'matam-blog-manager' ); ?></button></div>
			</div>
		</div>
		<div class="matam-modal" id="matam-unlink" role="dialog" aria-modal="true" aria-labelledby="matam-unlink-title">
			<div class="matam-modal__box">
				<div class="matam-modal__head"><h2 id="matam-unlink-title"><?php esc_html_e( 'Remove this link', 'matam-blog-manager' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">×</button></div>
				<div class="matam-modal__body">
					<p><code class="matam-unlink-url"></code></p>
					<p><?php esc_html_e( 'The link is removed, its text stays in the post.', 'matam-blog-manager' ); ?></p>
				</div>
				<div class="matam-modal__foot"><button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></button><button type="button" class="button" data-matam-unlink-go="all"><?php esc_html_e( 'Remove from all posts', 'matam-blog-manager' ); ?></button><button type="button" class="button button-primary" data-matam-unlink-go="one"><?php esc_html_e( 'Remove from this post', 'matam-blog-manager' ); ?></button></div>
			</div>
		</div>
		<?php
	}
}
