<?php
/**
 * Guides in Lekhana's layouts. When Lekhana Blog Manager is active, every guide page is printed with
 * Lekhana's article layout (title, reading time, sticky table of contents, reading progress, the
 * Lekhana design and the theme's header and footer), and the guides list (/guides/) is printed inside
 * Lekhana's page. Access stays with License Manager: locked guides show the log-in or licence box.
 *
 * Guides built in Elementor keep their own layout. Turn it off with the "llm_guides_use_lekhana" filter.
 *
 * @package LaghaviLicenseManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lekhana layouts for guides.
 */
class LLM_Guides_Lekhana {

	/**
	 * True while a guide is printed with Lekhana.
	 *
	 * @var bool
	 */
	private static $rendering = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 100 );
		add_filter( 'lekhana_part_html', array( __CLASS__, 'part' ), 10, 4 );
	}

	/**
	 * Lekhana's public page and article API is there.
	 *
	 * @return bool
	 */
	public static function available() {
		return class_exists( 'Lekhana_Render' ) && class_exists( 'Lekhana_Design' ) && class_exists( 'Lekhana_Layouts' )
			&& method_exists( 'Lekhana_Render', 'page' ) && method_exists( 'Lekhana_Render', 'article' );
	}

	/**
	 * Is this request a guide page or the guides list printed with Lekhana?
	 *
	 * @return bool
	 */
	public static function active() {
		if ( ! self::available() || is_admin() || is_feed() || is_embed() ) {
			return false;
		}
		if ( is_post_type_archive( LLM_Guides::TYPE ) || is_tax( LLM_Guides::TAX ) ) {
			return (bool) apply_filters( 'llm_guides_use_lekhana', true, 0 );
		}
		if ( ! is_singular( LLM_Guides::TYPE ) ) {
			return false;
		}
		$id = (int) get_queried_object_id();
		if ( 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ) ) {
			return false;
		}
		/**
		 * Print guides with Lekhana's layouts.
		 *
		 * @param bool $on Use Lekhana.
		 * @param int  $id Guide (0 for the guides list).
		 */
		return (bool) apply_filters( 'llm_guides_use_lekhana', true, $id );
	}

	/**
	 * True while the guide article is being printed.
	 *
	 * @return bool
	 */
	public static function rendering() {
		return self::$rendering;
	}

	/**
	 * Our templates (they call Lekhana_Render::page()).
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::active() ) {
			return $template;
		}
		if ( is_singular( LLM_Guides::TYPE ) ) {
			add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
			return LLM_DIR . 'templates/lekhana-guide.php';
		}
		return LLM_DIR . 'templates/lekhana-guides.php';
	}

	/**
	 * Body classes on a guide page.
	 *
	 * @param array $c Classes.
	 * @return array
	 */
	public static function body_class( $c ) {
		$c[] = 'lekhana-layout';
		$c[] = 'llm-guide-page';
		return $c;
	}

	/**
	 * The single layout used for guides: Lekhana's article layout setting, or "centered".
	 *
	 * @return string
	 */
	private static function layout_key() {
		$layouts = Lekhana_Layouts::single();
		$key     = class_exists( 'Lekhana_Settings' ) ? (string) Lekhana_Settings::get( 'single_layout', 'centered' ) : 'centered';
		$key     = isset( $layouts[ $key ] ) ? $key : 'centered';
		/**
		 * Lekhana single layout for guides.
		 *
		 * @param string $key Layout key.
		 */
		return (string) apply_filters( 'llm_guides_lekhana_layout', $key );
	}

	/**
	 * Prints the guide (Lekhana article) inside Lekhana's page.
	 *
	 * @return string
	 */
	public static function single_main() {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		$layout = self::layout_key();
		$design = Lekhana_Design::resolve( 'single', $layout, array( 'post' => $post ) );
		$design = array_merge(
			$design,
			array(
				'toc'              => 'sticky',
				'progress_bar'     => true,
				'breadcrumbs'      => 'above_title',
				'share_position'   => 'none',
				'related_position' => 'none',
				'prev_next'        => false,
				'author_bio'       => 'none',
				'sidebar'          => 'none',
				'two_columns'      => false,
				'meta_items'       => array( 'date', 'reading_time' ),
				'date_type'        => 'modified',
				'single_image'     => has_post_thumbnail( $post ) ? 'above' : 'none',
				'content_width'    => max( 780, (int) $design['content_width'] ),
				'container_width'  => max( 1180, (int) $design['container_width'] ),
			)
		);
		/**
		 * Lekhana design used for guide pages.
		 *
		 * @param array   $design Design.
		 * @param WP_Post $post   Guide.
		 */
		$design = (array) apply_filters( 'llm_guides_lekhana_design', $design, $post );

		self::$rendering = true;
		$html            = Lekhana_Render::article( $post, $layout, $design );
		self::$rendering = false;
		return '<div class="llm-lk" style="' . esc_attr( '--llm-ac:' . self::accent( $design ) ) . '">' . $html . '</div>';
	}

	/**
	 * Prints the guides list inside Lekhana's page.
	 *
	 * @return string
	 */
	public static function archive_main() {
		return LLM_Guides::archive_html();
	}

	/**
	 * Accent colour from the Lekhana design.
	 *
	 * @param array|null $design Design (null = saved archive design).
	 * @return string
	 */
	public static function accent( $design = null ) {
		if ( null === $design && self::available() ) {
			$design = (array) Lekhana_Design::saved( 'archive' );
		}
		$c = is_array( $design ) && ! empty( $design['accent_color'] ) ? sanitize_hex_color( $design['accent_color'] ) : '';
		return $c ? $c : '#4f46e5';
	}

	/**
	 * Guide extras in Lekhana's article parts: access badges under the title, the guide switcher above
	 * the content and a "more guides" box after it.
	 *
	 * @param string  $html   Part HTML.
	 * @param string  $name   Part name.
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part( $html, $name, $post, $design ) {
		if ( ! self::$rendering || ! $post instanceof WP_Post || LLM_Guides::TYPE !== $post->post_type ) {
			return $html;
		}
		$can = LLM_Guides::can_read( $post->ID );
		if ( 'meta' === $name ) {
			return $html . LLM_Guides::badges( $post->ID );
		}
		if ( 'content' === $name ) {
			if ( ! $can ) {
				return $html;
			}
			return LLM_Guides::switcher( $post->ID ) . $html . LLM_Guides::guide_footer( $post->ID );
		}
		if ( 'comments' === $name ) {
			return '';
		}
		return $html;
	}
}
