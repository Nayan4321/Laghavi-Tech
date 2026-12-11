<?php
/**
 * The Laghavi dynamic tags. Loaded only when Elementor registers dynamic tags.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module as TagsModule;

/* ---------------------------------------------------------------------------
 * Shared bits
 * ------------------------------------------------------------------------- */

/**
 * Base for text tags.
 */
abstract class LGAEP_Text_Tag extends Tag {

	/**
	 * Group.
	 *
	 * @return string
	 */
	public function get_group() {
		return LGAEP_Dynamic_Tags::GROUP;
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * Name from the class: LGAEP_Tag_Post_Title => lgaep-post-title.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lgaep-' . str_replace( '_', '-', strtolower( substr( get_class( $this ), strlen( 'LGAEP_Tag_' ) ) ) );
	}
}

/**
 * Base for data (URL, image, number) tags.
 */
abstract class LGAEP_Data_Tag extends Data_Tag {

	/**
	 * Group.
	 *
	 * @return string
	 */
	public function get_group() {
		return LGAEP_Dynamic_Tags::GROUP;
	}

	/**
	 * Name from the class.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'lgaep-' . str_replace( '_', '-', strtolower( substr( get_class( $this ), strlen( 'LGAEP_Tag_' ) ) ) );
	}
}

/* ---------------------------------------------------------------------------
 * Post
 * ------------------------------------------------------------------------- */

/**
 * Post title.
 */
class LGAEP_Tag_Post_Title extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post title', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::post();
		if ( $p ) {
			echo wp_kses_post( get_the_title( $p ) );
		}
	}
}

/**
 * Post excerpt.
 */
class LGAEP_Tag_Post_Excerpt extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post excerpt', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'words',
			array(
				'label'   => __( 'Most words', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 300,
				'default' => 25,
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::post();
		if ( ! $p ) {
			return;
		}
		$words = absint( $this->get_settings( 'words' ) );
		$text  = has_excerpt( $p ) ? $p->post_excerpt : $p->post_content;
		$text  = wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $text ) ) );
		echo esc_html( $words ? wp_trim_words( $text, $words, '…' ) : $text );
	}
}

/**
 * Post date.
 */
class LGAEP_Tag_Post_Date extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post date', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'which',
			array(
				'label'   => __( 'Date', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'published',
				'options' => array(
					'published' => __( 'Published', 'laghavi-addons-pro-for-elementor' ),
					'modified'  => __( 'Last updated', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		self::format_controls( $this );
	}

	/**
	 * Date format controls (shared with the current date tag).
	 *
	 * @param Tag $tag Tag.
	 */
	public static function format_controls( $tag ) {
		$tag->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default' => __( 'Site default', 'laghavi-addons-pro-for-elementor' ),
					'F j, Y'  => gmdate( 'F j, Y' ),
					'j F Y'   => gmdate( 'j F Y' ),
					'Y-m-d'   => gmdate( 'Y-m-d' ),
					'd/m/Y'   => gmdate( 'd/m/Y' ),
					'm/d/Y'   => gmdate( 'm/d/Y' ),
					'human'   => __( 'Time ago (3 days ago)', 'laghavi-addons-pro-for-elementor' ),
					'custom'  => __( 'Custom', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$tag->add_control(
			'custom_format',
			array(
				'label'       => __( 'Custom format', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'j M Y',
				'description' => __( 'PHP date letters, for example "l, j F Y" or "H:i".', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'format' => 'custom' ),
			)
		);
	}

	/**
	 * The date format chosen.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function chosen_format( $s ) {
		$f = isset( $s['format'] ) ? (string) $s['format'] : 'default';
		if ( 'custom' === $f ) {
			$f = isset( $s['custom_format'] ) ? sanitize_text_field( $s['custom_format'] ) : '';
		}
		return ( 'default' === $f || '' === $f ) ? get_option( 'date_format' ) : $f;
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::post();
		if ( ! $p ) {
			return;
		}
		$s     = $this->get_settings();
		$field = 'modified' === $s['which'] ? 'post_modified' : 'post_date';
		$ts    = get_post_timestamp( $p, 'modified' === $s['which'] ? 'modified' : 'date' );
		if ( 'human' === $s['format'] && $ts ) {
			/* translators: %s: time difference such as "3 days". */
			echo esc_html( sprintf( __( '%s ago', 'laghavi-addons-pro-for-elementor' ), human_time_diff( $ts, time() ) ) );
			return;
		}
		$format = self::chosen_format( $s );
		echo esc_html( 'post_modified' === $field ? get_the_modified_date( $format, $p ) : get_the_date( $format, $p ) );
	}
}

/**
 * Post URL.
 */
class LGAEP_Tag_Post_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$p = LGAEP_Dynamic_Tags::post();
		return $p ? (string) get_permalink( $p ) : '';
	}
}

/**
 * Featured image.
 */
class LGAEP_Tag_Featured_Image extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Featured image', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'fallback',
			array(
				'label' => __( 'Image when the post has none', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	protected function get_value( array $options = array() ) {
		$p  = LGAEP_Dynamic_Tags::post();
		$id = $p ? (int) get_post_thumbnail_id( $p ) : 0;
		if ( $id ) {
			return array(
				'id'  => $id,
				'url' => (string) wp_get_attachment_image_url( $id, 'full' ),
			);
		}
		$fb = $this->get_settings( 'fallback' );
		return is_array( $fb ) && ! empty( $fb['url'] ) ? $fb : array(
			'id'  => '',
			'url' => '',
		);
	}
}

/**
 * Featured image address (for backgrounds and links).
 */
class LGAEP_Tag_Featured_Image_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Featured image URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$p = LGAEP_Dynamic_Tags::post();
		return $p ? (string) get_the_post_thumbnail_url( $p, 'full' ) : '';
	}
}

/* ---------------------------------------------------------------------------
 * Author
 * ------------------------------------------------------------------------- */

/**
 * Author name.
 */
class LGAEP_Tag_Author_Name extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Author name', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'display_name',
				'options' => array(
					'display_name' => __( 'Display name', 'laghavi-addons-pro-for-elementor' ),
					'first_name'   => __( 'First name', 'laghavi-addons-pro-for-elementor' ),
					'last_name'    => __( 'Last name', 'laghavi-addons-pro-for-elementor' ),
					'nickname'     => __( 'Nickname', 'laghavi-addons-pro-for-elementor' ),
					'description'  => __( 'Biography', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::post();
		if ( ! $p ) {
			return;
		}
		$field = $this->get_settings( 'field' );
		$field = in_array( $field, array( 'display_name', 'first_name', 'last_name', 'nickname', 'description' ), true ) ? $field : 'display_name';
		echo esc_html( get_the_author_meta( $field, (int) $p->post_author ) );
	}
}

/**
 * Author avatar.
 */
class LGAEP_Tag_Author_Avatar extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Author picture', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	protected function get_value( array $options = array() ) {
		$p = LGAEP_Dynamic_Tags::post();
		return array(
			'id'  => '',
			'url' => $p ? (string) get_avatar_url( (int) $p->post_author, array( 'size' => 300 ) ) : '',
		);
	}
}

/**
 * Author archive URL.
 */
class LGAEP_Tag_Author_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Author URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'to',
			array(
				'label'   => __( 'Link to', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'archive',
				'options' => array(
					'archive' => __( 'Author\'s posts', 'laghavi-addons-pro-for-elementor' ),
					'website' => __( 'Author\'s website', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$p = LGAEP_Dynamic_Tags::post();
		if ( ! $p ) {
			return '';
		}
		if ( 'website' === $this->get_settings( 'to' ) ) {
			return (string) get_the_author_meta( 'user_url', (int) $p->post_author );
		}
		return (string) get_author_posts_url( (int) $p->post_author );
	}
}

/* ---------------------------------------------------------------------------
 * Terms, custom fields, comments
 * ------------------------------------------------------------------------- */

/**
 * Post terms.
 */
class LGAEP_Tag_Post_Terms extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Post terms', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Settings key shown next to the tag name.
	 *
	 * @return string
	 */
	public function get_panel_template_setting_key() {
		return 'taxonomy';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$options = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $name => $tax ) {
			if ( 'post_format' !== $name ) {
				$options[ $name ] = $tax->labels->name;
			}
		}
		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => $options,
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Separator', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ', ',
			)
		);
		$this->add_control(
			'max',
			array(
				'label'   => __( 'Most terms', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'default' => 0,
			)
		);
		$this->add_control(
			'link',
			array(
				'label'        => __( 'Link to the term', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::post();
		$s = $this->get_settings();
		if ( ! $p || empty( $s['taxonomy'] ) || ! taxonomy_exists( $s['taxonomy'] ) ) {
			return;
		}
		$terms = get_the_terms( $p, $s['taxonomy'] );
		if ( ! is_array( $terms ) || ! $terms ) {
			return;
		}
		$max = absint( $s['max'] );
		if ( $max ) {
			$terms = array_slice( $terms, 0, $max );
		}
		$out = array();
		foreach ( $terms as $t ) {
			if ( 'yes' === $s['link'] ) {
				$url   = get_term_link( $t );
				$out[] = '<a href="' . esc_url( is_wp_error( $url ) ? '#' : $url ) . '">' . esc_html( $t->name ) . '</a>';
			} else {
				$out[] = esc_html( $t->name );
			}
		}
		echo implode( esc_html( (string) $s['separator'] ), $out ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}
}

/**
 * Field source control shared by the custom field tags.
 *
 * @param Elementor\Controls_Stack $tag Tag.
 */
function lgaep_tag_field_controls( $tag ) {
	$sources = array(
		'meta'   => __( 'Post custom field', 'laghavi-addons-pro-for-elementor' ),
		'author' => __( 'Author field', 'laghavi-addons-pro-for-elementor' ),
		'user'   => __( 'Logged-in user field', 'laghavi-addons-pro-for-elementor' ),
	);
	if ( function_exists( 'get_field' ) ) {
		$sources = array( 'acf' => __( 'ACF field', 'laghavi-addons-pro-for-elementor' ) ) + $sources;
	}
	$tag->add_control(
		'source',
		array(
			'label'   => __( 'Read from', 'laghavi-addons-pro-for-elementor' ),
			'type'    => Controls_Manager::SELECT,
			'default' => function_exists( 'get_field' ) ? 'acf' : 'meta',
			'options' => $sources,
		)
	);
	$tag->add_control(
		'key',
		array(
			'label'       => __( 'Field name (meta key)', 'laghavi-addons-pro-for-elementor' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'price_note',
			'description' => __( 'Fields whose name starts with an underscore are private and never shown.', 'laghavi-addons-pro-for-elementor' ),
		)
	);
}

/**
 * Custom field (text, number, colour).
 */
class LGAEP_Tag_Custom_Field extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Custom field', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY, TagsModule::COLOR_CATEGORY, TagsModule::POST_META_CATEGORY );
	}

	/**
	 * Settings key shown next to the tag name.
	 *
	 * @return string
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * The tag needs a field name.
	 *
	 * @return bool
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		lgaep_tag_field_controls( $this );
		$this->add_control(
			'allow_html',
			array(
				'label'        => __( 'Allow basic HTML', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$s    = $this->get_settings();
		$text = LGAEP_Dynamic_Tags::to_text( LGAEP_Dynamic_Tags::field_raw( $s['key'], $s['source'] ) );
		echo 'yes' === $s['allow_html'] ? wp_kses_post( $text ) : esc_html( $text );
	}
}

/**
 * Custom field as a URL.
 */
class LGAEP_Tag_Custom_Field_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Custom field URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Settings key shown next to the tag name.
	 *
	 * @return string
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		lgaep_tag_field_controls( $this );
		$this->add_control(
			'kind',
			array(
				'label'   => __( 'The field holds', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'url',
				'options' => array(
					'url'   => __( 'A web address', 'laghavi-addons-pro-for-elementor' ),
					'email' => __( 'An email address', 'laghavi-addons-pro-for-elementor' ),
					'tel'   => __( 'A phone number', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$s = $this->get_settings();
		$v = LGAEP_Dynamic_Tags::field_raw( $s['key'], $s['source'] );
		if ( is_array( $v ) && isset( $v['url'] ) ) {
			$v = $v['url'];
		} elseif ( $v instanceof WP_Post ) {
			$v = get_permalink( $v );
		} elseif ( is_numeric( $v ) && 'url' === $s['kind'] && get_post( (int) $v ) ) {
			$v = get_permalink( (int) $v );
		}
		$v = trim( LGAEP_Dynamic_Tags::to_text( $v ) );
		if ( '' === $v ) {
			return '';
		}
		if ( 'email' === $s['kind'] ) {
			$v = sanitize_email( $v );
			return $v ? 'mailto:' . $v : '';
		}
		if ( 'tel' === $s['kind'] ) {
			$v = preg_replace( '/[^0-9+]/', '', $v );
			return $v ? 'tel:' . $v : '';
		}
		return esc_url_raw( $v );
	}
}

/**
 * Custom field as an image.
 */
class LGAEP_Tag_Custom_Field_Image extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Custom field image', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * Settings key shown next to the tag name.
	 *
	 * @return string
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		lgaep_tag_field_controls( $this );
		$this->add_control(
			'fallback',
			array(
				'label' => __( 'Image when the field is empty', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	protected function get_value( array $options = array() ) {
		$s   = $this->get_settings();
		$img = LGAEP_Dynamic_Tags::to_image( LGAEP_Dynamic_Tags::field_raw( $s['key'], $s['source'] ) );
		if ( '' === $img['url'] && is_array( $s['fallback'] ) && ! empty( $s['fallback']['url'] ) ) {
			return $s['fallback'];
		}
		return $img;
	}
}

/**
 * Number of comments.
 */
class LGAEP_Tag_Comments_Count extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Comments count', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'style',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'words',
				'options' => array(
					'words'  => __( 'Number with words (3 comments)', 'laghavi-addons-pro-for-elementor' ),
					'number' => __( 'Number only', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::post();
		$n = $p ? (int) get_comments_number( $p ) : 0;
		if ( 'number' === $this->get_settings( 'style' ) ) {
			echo esc_html( (string) $n );
			return;
		}
		if ( 0 === $n ) {
			echo esc_html__( 'No comments', 'laghavi-addons-pro-for-elementor' );
			return;
		}
		/* translators: %s: number of comments. */
		echo esc_html( sprintf( _n( '%s comment', '%s comments', $n, 'laghavi-addons-pro-for-elementor' ), number_format_i18n( $n ) ) );
	}
}

/**
 * Link to the comments.
 */
class LGAEP_Tag_Comments_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Comments URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$p = LGAEP_Dynamic_Tags::post();
		return $p ? (string) get_comments_link( $p ) : '';
	}
}

/* ---------------------------------------------------------------------------
 * Site
 * ------------------------------------------------------------------------- */

/**
 * Site title.
 */
class LGAEP_Tag_Site_Title extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Site title', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Output.
	 */
	public function render() {
		echo esc_html( get_bloginfo( 'name' ) );
	}
}

/**
 * Site tagline.
 */
class LGAEP_Tag_Site_Tagline extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Site tagline', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Output.
	 */
	public function render() {
		echo esc_html( get_bloginfo( 'description' ) );
	}
}

/**
 * Site logo.
 */
class LGAEP_Tag_Site_Logo extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Site logo', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	protected function get_value( array $options = array() ) {
		$id = (int) get_theme_mod( 'custom_logo' );
		if ( ! $id ) {
			$id = (int) get_option( 'site_logo' );
		}
		$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
		if ( ! $url ) {
			// No logo set: fall back to the site icon.
			$url = (string) get_site_icon_url( 512 );
			$id  = 0;
		}
		return array(
			'id'  => $id ? $id : '',
			'url' => (string) $url,
		);
	}
}

/**
 * Site address.
 */
class LGAEP_Tag_Site_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Site URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		return home_url( '/' );
	}
}

/* ---------------------------------------------------------------------------
 * Archive
 * ------------------------------------------------------------------------- */

/**
 * Archive title.
 */
class LGAEP_Tag_Archive_Title extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Archive title', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'prefix',
			array(
				'label'        => __( 'Show the type ("Category:")', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		if ( is_search() ) {
			/* translators: %s: search words. */
			echo esc_html( sprintf( __( 'Search results for "%s"', 'laghavi-addons-pro-for-elementor' ), get_search_query( false ) ) );
			return;
		}
		if ( is_home() && ! is_front_page() ) {
			echo esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) );
			return;
		}
		if ( ! is_archive() ) {
			if ( LGAEP_Dynamic_Tags::is_preview() ) {
				echo esc_html__( 'Archive title', 'laghavi-addons-pro-for-elementor' );
			}
			return;
		}
		if ( 'yes' === $this->get_settings( 'prefix' ) ) {
			echo wp_kses_post( get_the_archive_title() );
			return;
		}
		$obj = get_queried_object();
		if ( $obj instanceof WP_Term ) {
			echo esc_html( $obj->name );
		} elseif ( $obj instanceof WP_User ) {
			echo esc_html( $obj->display_name );
		} elseif ( $obj instanceof WP_Post_Type ) {
			echo esc_html( $obj->labels->name );
		} else {
			echo wp_kses_post( wp_strip_all_tags( get_the_archive_title() ) );
		}
	}
}

/**
 * Archive description.
 */
class LGAEP_Tag_Archive_Description extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Archive description', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Output.
	 */
	public function render() {
		echo wp_kses_post( get_the_archive_description() );
	}
}

/**
 * Archive address.
 */
class LGAEP_Tag_Archive_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Archive URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$obj = get_queried_object();
		if ( $obj instanceof WP_Term ) {
			$url = get_term_link( $obj );
			return is_wp_error( $url ) ? '' : $url;
		}
		if ( $obj instanceof WP_User ) {
			return get_author_posts_url( $obj->ID );
		}
		if ( $obj instanceof WP_Post_Type ) {
			return (string) get_post_type_archive_link( $obj->name );
		}
		// In a single post: the archive of its post type (the blog page for posts).
		$p = LGAEP_Dynamic_Tags::post();
		if ( $p ) {
			if ( 'post' === $p->post_type ) {
				$blog = (int) get_option( 'page_for_posts' );
				return $blog ? get_permalink( $blog ) : home_url( '/' );
			}
			return (string) get_post_type_archive_link( $p->post_type );
		}
		return '';
	}
}

/* ---------------------------------------------------------------------------
 * Date, user, request, shortcode
 * ------------------------------------------------------------------------- */

/**
 * Current date and time.
 */
class LGAEP_Tag_Current_Date extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Current date and time', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		LGAEP_Tag_Post_Date::format_controls( $this );
	}

	/**
	 * Output.
	 */
	public function render() {
		$s = $this->get_settings();
		if ( 'human' === $s['format'] ) {
			$s['format'] = 'default';
		}
		echo esc_html( wp_date( LGAEP_Tag_Post_Date::chosen_format( $s ) ) );
	}
}

/**
 * Logged-in user details.
 */
class LGAEP_Tag_User_Info extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Logged-in user', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Settings key shown next to the tag name.
	 *
	 * @return string
	 */
	public function get_panel_template_setting_key() {
		return 'field';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'display_name',
				'options' => array(
					'display_name' => __( 'Display name', 'laghavi-addons-pro-for-elementor' ),
					'first_name'   => __( 'First name', 'laghavi-addons-pro-for-elementor' ),
					'last_name'    => __( 'Last name', 'laghavi-addons-pro-for-elementor' ),
					'user_login'   => __( 'Username', 'laghavi-addons-pro-for-elementor' ),
					'user_email'   => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
					'description'  => __( 'Biography', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$u = wp_get_current_user();
		if ( ! $u || ! $u->exists() ) {
			return;
		}
		$field = $this->get_settings( 'field' );
		$field = in_array( $field, array( 'display_name', 'first_name', 'last_name', 'user_login', 'user_email', 'description' ), true ) ? $field : 'display_name';
		echo esc_html( (string) $u->get( $field ) );
	}
}

/**
 * A value from the address (?name=value).
 */
class LGAEP_Tag_Request_Param extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Request parameter', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Settings key shown next to the tag name.
	 *
	 * @return string
	 */
	public function get_panel_template_setting_key() {
		return 'param';
	}

	/**
	 * The tag needs a parameter name.
	 *
	 * @return bool
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'param',
			array(
				'label'       => __( 'Parameter name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'utm_campaign',
				'description' => __( 'Reads ?name=value from the page address. The value is shown as plain text.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'max',
			array(
				'label'   => __( 'Most characters', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 500,
				'default' => 100,
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$name = sanitize_key( (string) $this->get_settings( 'param' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of a public address parameter.
		if ( '' === $name || ! isset( $_GET[ $name ] ) || ! is_string( $_GET[ $name ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of a public address parameter.
		$v   = sanitize_text_field( wp_unslash( $_GET[ $name ] ) );
		$max = max( 1, min( 500, absint( $this->get_settings( 'max' ) ) ) );
		echo esc_html( function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max ) );
	}
}

/**
 * Shortcode output.
 */
class LGAEP_Tag_Shortcode extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Shortcode', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::URL_CATEGORY, TagsModule::NUMBER_CATEGORY, TagsModule::POST_META_CATEGORY, TagsModule::COLOR_CATEGORY );
	}

	/**
	 * The tag needs a shortcode.
	 *
	 * @return bool
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'shortcode',
			array(
				'label'       => __( 'Shortcode', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'placeholder' => '[my_shortcode]',
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$code = (string) $this->get_settings( 'shortcode' );
		if ( '' === trim( $code ) ) {
			return;
		}
		// Only people who can edit the page can set this, as with Elementor's own Shortcode widget.
		echo wp_kses_post( do_shortcode( shortcode_unautop( $code ) ) );
	}
}

/* ---------------------------------------------------------------------------
 * WooCommerce
 * ------------------------------------------------------------------------- */

/**
 * Product price.
 */
class LGAEP_Tag_Product_Price extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product price', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'which',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'html',
				'options' => array(
					'html'    => __( 'Price as the shop shows it (with sale price)', 'laghavi-addons-pro-for-elementor' ),
					'regular' => __( 'Regular price', 'laghavi-addons-pro-for-elementor' ),
					'sale'    => __( 'Sale price', 'laghavi-addons-pro-for-elementor' ),
					'number'  => __( 'Current price, number only', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::product();
		if ( ! $p ) {
			return;
		}
		switch ( $this->get_settings( 'which' ) ) {
			case 'regular':
				$v = $p->get_regular_price();
				echo '' !== $v ? wp_kses_post( wc_price( wc_get_price_to_display( $p, array( 'price' => $v ) ) ) ) : '';
				break;
			case 'sale':
				$v = $p->get_sale_price();
				echo '' !== $v ? wp_kses_post( wc_price( wc_get_price_to_display( $p, array( 'price' => $v ) ) ) ) : '';
				break;
			case 'number':
				echo esc_html( (string) wc_get_price_to_display( $p ) );
				break;
			default:
				echo wp_kses_post( $p->get_price_html() );
		}
	}
}

/**
 * Product SKU.
 */
class LGAEP_Tag_Product_Sku extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product SKU', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::product();
		if ( $p ) {
			echo esc_html( $p->get_sku() );
		}
	}
}

/**
 * Product stock.
 */
class LGAEP_Tag_Product_Stock extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product stock', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'which',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'     => __( 'Stock text (In stock, 3 left …)', 'laghavi-addons-pro-for-elementor' ),
					'quantity' => __( 'Quantity, number only', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::product();
		if ( ! $p ) {
			return;
		}
		if ( 'quantity' === $this->get_settings( 'which' ) ) {
			$q = $p->get_stock_quantity();
			echo esc_html( null === $q ? '' : (string) $q );
			return;
		}
		$a    = $p->get_availability();
		$text = ! empty( $a['availability'] ) ? $a['availability'] : ( $p->is_in_stock() ? __( 'In stock', 'laghavi-addons-pro-for-elementor' ) : __( 'Out of stock', 'laghavi-addons-pro-for-elementor' ) );
		echo esc_html( wp_strip_all_tags( $text ) );
	}
}

/**
 * Product rating.
 */
class LGAEP_Tag_Product_Rating extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product rating', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'which',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'average',
				'options' => array(
					'average' => __( 'Average (4.5)', 'laghavi-addons-pro-for-elementor' ),
					'stars'   => __( 'Stars (★★★★☆)', 'laghavi-addons-pro-for-elementor' ),
					'count'   => __( 'Number of reviews', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::product();
		if ( ! $p ) {
			return;
		}
		$avg = (float) $p->get_average_rating();
		switch ( $this->get_settings( 'which' ) ) {
			case 'count':
				echo esc_html( (string) $p->get_review_count() );
				break;
			case 'stars':
				$full = (int) round( $avg );
				/* translators: %s: average rating. */
				echo '<span role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %s out of 5', 'laghavi-addons-pro-for-elementor' ), number_format_i18n( $avg, 1 ) ) ) . '">' . esc_html( str_repeat( '★', $full ) . str_repeat( '☆', 5 - $full ) ) . '</span>';
				break;
			default:
				echo esc_html( number_format_i18n( $avg, 1 ) );
		}
	}
}

/**
 * Sale badge text.
 */
class LGAEP_Tag_Product_Sale_Badge extends LGAEP_Text_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product sale badge', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'style',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'    => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
					'percent' => __( 'Percentage off (-20%)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'     => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Sale', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'style' => 'text' ),
			)
		);
	}

	/**
	 * Output.
	 */
	public function render() {
		$p = LGAEP_Dynamic_Tags::product();
		if ( ! $p || ! $p->is_on_sale() ) {
			return;
		}
		if ( 'percent' === $this->get_settings( 'style' ) ) {
			$reg  = (float) ( $p->is_type( 'variable' ) ? $p->get_variation_regular_price( 'max' ) : $p->get_regular_price() );
			$sale = (float) ( $p->is_type( 'variable' ) ? $p->get_variation_sale_price( 'min' ) : $p->get_sale_price() );
			if ( $reg > 0 && $sale < $reg ) {
				echo esc_html( '-' . round( ( $reg - $sale ) / $reg * 100 ) . '%' );
				return;
			}
		}
		echo esc_html( (string) $this->get_settings( 'text' ) );
	}
}

/**
 * Add-to-cart address.
 */
class LGAEP_Tag_Product_Cart_Url extends LGAEP_Data_Tag {

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product add-to-cart URL', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->add_control(
			'quantity',
			array(
				'label'   => __( 'Quantity', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'default' => 1,
			)
		);
		$this->add_control(
			'go',
			array(
				'label'   => __( 'Then go to', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stay',
				'options' => array(
					'stay'     => __( 'The same page', 'laghavi-addons-pro-for-elementor' ),
					'cart'     => __( 'Cart', 'laghavi-addons-pro-for-elementor' ),
					'checkout' => __( 'Checkout', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Value.
	 *
	 * @param array $options Options.
	 * @return string
	 */
	protected function get_value( array $options = array() ) {
		$p = LGAEP_Dynamic_Tags::product();
		if ( ! $p ) {
			return '';
		}
		if ( ! $p->is_purchasable() || ! $p->is_in_stock() || ! $p->is_type( 'simple' ) ) {
			// Variable and grouped products need a choice first: go to the product page.
			return (string) $p->get_permalink();
		}
		$go   = $this->get_settings( 'go' );
		$base = 'cart' === $go ? wc_get_cart_url() : ( 'checkout' === $go ? wc_get_checkout_url() : '' );
		$args = array( 'add-to-cart' => $p->get_id() );
		$qty  = max( 1, absint( $this->get_settings( 'quantity' ) ) );
		if ( $qty > 1 ) {
			$args['quantity'] = $qty;
		}
		if ( '' === $base ) {
			$url = (string) $p->add_to_cart_url();
			return $qty > 1 ? add_query_arg( 'quantity', $qty, $url ) : $url;
		}
		return add_query_arg( $args, $base );
	}
}
