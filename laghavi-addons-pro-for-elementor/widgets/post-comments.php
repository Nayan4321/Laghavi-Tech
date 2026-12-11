<?php
/**
 * Post Comments: the comments of the current post and the reply form – either the theme's own comments
 * template or a styled list and form.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Post Comments widget.
 */
class LGAEP_Widget_Post_Comments extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'post-comments';

	/**
	 * Avatar size for the comment list callback.
	 *
	 * @var int
	 */
	private static $avatar = 48;

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-comments';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_comments', array( 'label' => __( 'Comments', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Look', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'styled',
				'options' => array(
					'styled' => __( 'Styled list and form', 'laghavi-addons-pro-for-elementor' ),
					'theme'  => __( 'The theme’s own comments', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_heading',
			array(
				'label'        => __( 'Heading with the number of comments', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'source' => 'styled' ),
			)
		);
		$this->add_control(
			'heading_tag',
			array(
				'label'     => __( 'Heading HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => self::tags(),
				'condition' => array(
					'source'       => 'styled',
					'show_heading' => 'yes',
				),
			)
		);
		$this->add_control(
			'form_title',
			array(
				'label'     => __( 'Form title', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Leave a comment', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'source' => 'styled' ),
			)
		);
		$this->add_control(
			'button',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Post comment', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'source' => 'styled' ),
			)
		);
		$this->add_control(
			'avatar_size',
			array(
				'label'     => __( 'Photo size', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 120,
				'default'   => 48,
				'condition' => array( 'source' => 'styled' ),
			)
		);
		$this->add_control(
			'closed_text',
			array(
				'label'       => __( 'Text when comments are closed', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty to show nothing.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Comments are closed.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'source' => 'styled' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label'     => __( 'Comments', 'laghavi-addons-pro-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'source' => 'styled' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typo',
				'label'    => __( 'Heading typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-comments__heading, {{WRAPPER}} .lgaep-comments .comment-reply-title',
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Comment background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-comments' => '--lgaep-cm-card: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-comments' => '--lgaep-cm-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'muted_color',
			array(
				'label'     => __( 'Date and small text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-comments' => '--lgaep-cm-muted: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'accent',
			array(
				'label'     => __( 'Accent colour (links, button)', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-comments' => '--lgaep-cm-accent: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_text',
			array(
				'label'     => __( 'Button text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-comments' => '--lgaep-cm-btn-text: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-comments' => '--lgaep-cm-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * One comment in the styled list (WordPress closes the <li>).
	 *
	 * @param WP_Comment $comment Comment.
	 * @param array      $args    List arguments.
	 * @param int        $depth   Depth.
	 */
	public static function comment_item( $comment, $args, $depth ) {
		$is_pending = '0' === (string) $comment->comment_approved;
		$classes    = comment_class( 'lgaep-comments__li', $comment, null, false );
		echo '<li id="comment-' . esc_attr( $comment->comment_ID ) . '" ' . $classes . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core class attribute.
		echo '<article id="lgaep-comment-' . esc_attr( $comment->comment_ID ) . '" class="lgaep-comments__item">';
		if ( self::$avatar > 0 ) {
			echo '<div class="lgaep-comments__avatar">' . get_avatar( $comment, self::$avatar, '', '', array( 'loading' => 'lazy' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core avatar.
		}
		echo '<div class="lgaep-comments__main"><header class="lgaep-comments__meta">';
		echo '<span class="lgaep-comments__author">' . get_comment_author_link( $comment ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core link, escaped by WordPress.
		echo ' <a class="lgaep-comments__date" href="' . esc_url( get_comment_link( $comment ) ) . '"><time datetime="' . esc_attr( get_comment_time( 'c', false, true, $comment ) ) . '">' . esc_html( get_comment_date( '', $comment ) ) . '</time></a>';
		echo '</header>';
		if ( $is_pending ) {
			echo '<p class="lgaep-comments__pending">' . esc_html__( 'Your comment is waiting for approval.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		}
		echo '<div class="lgaep-comments__text">';
		comment_text( $comment );
		echo '</div>';
		$reply = get_comment_reply_link(
			array_merge(
				$args,
				array(
					'depth'     => $depth,
					'add_below' => 'lgaep-comment',
					'max_depth' => isset( $args['max_depth'] ) ? $args['max_depth'] : 5,
					'before'    => '<div class="lgaep-comments__reply">',
					'after'     => '</div>',
				)
			),
			$comment
		);
		echo (string) $reply; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core reply link.
		echo '</div></article>';
	}

	/**
	 * Styled list and form.
	 *
	 * @param WP_Post $post Post.
	 * @param array   $s    Settings.
	 */
	private function styled( $post, $s ) {
		self::$avatar = max( 0, min( 120, (int) $s['avatar_size'] ) );
		$commenter    = wp_get_current_commenter();
		$args         = array(
			'post_id' => $post->ID,
			'status'  => 'approve',
			'order'   => 'ASC',
		);
		if ( is_user_logged_in() ) {
			$args['include_unapproved'] = array( get_current_user_id() );
		} elseif ( ! empty( $commenter['comment_author_email'] ) ) {
			$args['include_unapproved'] = array( $commenter['comment_author_email'] );
		}
		$comments = get_comments( $args );
		$count    = count( $comments );
		$open     = comments_open( $post );
		if ( ! $count && ! $open ) {
			if ( '' !== (string) $s['closed_text'] && post_type_supports( $post->post_type, 'comments' ) ) {
				echo '<div class="lgaep-comments"><p class="lgaep-comments__closed">' . esc_html( $s['closed_text'] ) . '</p></div>';
			}
			return;
		}
		if ( get_option( 'thread_comments' ) && $open ) {
			wp_enqueue_script( 'comment-reply' );
		}
		echo '<div class="lgaep-comments" id="comments">';
		if ( 'yes' === $s['show_heading'] && $count ) {
			$tag = self::tag( $s['heading_tag'], 'h2' );
			/* translators: %s: number of comments. */
			$text = sprintf( _n( '%s comment', '%s comments', $count, 'laghavi-addons-pro-for-elementor' ), number_format_i18n( $count ) );
			echo '<' . $tag . ' class="lgaep-comments__heading">' . esc_html( $text ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag from a fixed list.
		}
		if ( $count ) {
			$list = array(
				'style'       => 'ol',
				'callback'    => array( __CLASS__, 'comment_item' ),
				'avatar_size' => self::$avatar,
				'max_depth'   => get_option( 'thread_comments' ) ? (int) get_option( 'thread_comments_depth' ) : 1,
				'echo'        => false,
			);
			$pages = 1;
			if ( get_option( 'page_comments' ) ) {
				$per                 = max( 1, (int) get_option( 'comments_per_page' ) );
				$pages               = (int) get_comment_pages_count( $comments, $per, (bool) get_option( 'thread_comments' ) );
				$page                = (int) get_query_var( 'cpage' );
				$list['per_page']    = $per;
				$list['page']        = $page ? $page : ( 'newest' === get_option( 'default_comments_page' ) ? $pages : 1 );
				$list['reverse_top_level'] = false;
			}
			echo '<ol class="lgaep-comments__list">' . wp_list_comments( $list, $comments ) . '</ol>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by the callback from escaped parts.
			if ( $pages > 1 ) {
				$links = paginate_comments_links(
					array(
						'total' => $pages,
						'echo'  => false,
					)
				);
				if ( $links ) {
					echo '<nav class="lgaep-comments__pages" aria-label="' . esc_attr__( 'Comment pages', 'laghavi-addons-pro-for-elementor' ) . '">' . wp_kses_post( $links ) . '</nav>';
				}
			}
		}
		if ( $open ) {
			comment_form(
				array(
					'title_reply'        => (string) $s['form_title'],
					'title_reply_before' => '<h3 id="reply-title" class="comment-reply-title">',
					'title_reply_after'  => '</h3>',
					'label_submit'       => '' !== (string) $s['button'] ? (string) $s['button'] : __( 'Post comment', 'laghavi-addons-pro-for-elementor' ),
					'class_form'         => 'comment-form lgaep-comments__form',
					'class_submit'       => 'submit lgaep-comments__submit',
				),
				$post
			);
		} elseif ( '' !== (string) $s['closed_text'] ) {
			echo '<p class="lgaep-comments__closed">' . esc_html( $s['closed_text'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$post = $this->post();
		if ( ! $post || post_password_required( $post ) ) {
			return;
		}
		$source = 'theme' === $s['source'] ? 'theme' : 'styled';
		$this->with_post(
			$post,
			function ( $p ) use ( $source, $s ) {
				if ( 'theme' === $source ) {
					echo '<div class="lgaep-comments-theme">';
					comments_template();
					echo '</div>';
					return;
				}
				$this->styled( $p, $s );
			}
		);
	}
}
