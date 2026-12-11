<?php
/**
 * Shared helpers for the Interactive widgets: saved Elementor templates as content, icons and short control helpers.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

require_once __DIR__ . '/class-lgae-interactive-template-stack.php';

if ( ! trait_exists( 'LGAE_Interactive_Helpers' ) ) {

	/**
	 * Helpers used by the Interactive widgets.
	 */
	trait LGAE_Interactive_Helpers {

		/**
		 * Saved Elementor templates for a SELECT control.
		 *
		 * @return array id => title
		 */
		protected static function saved_templates() {
			static $list = null;
			if ( null !== $list ) {
				return $list;
			}
			$list = array( '' => __( '– Choose a template –', 'laghavi-addons-for-elementor' ) );
			/* The list is only shown in the editor (admin screens and editor requests); skip the query on normal page views. */
			if ( ! is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				return $list;
			}
			$posts = get_posts(
				array(
					'post_type'        => 'elementor_library',
					'post_status'      => 'publish',
					'numberposts'      => 100,
					'orderby'          => 'title',
					'order'            => 'ASC',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);
			foreach ( $posts as $p ) {
				if ( 'kit' === get_post_meta( $p->ID, '_elementor_template_type', true ) ) {
					continue;
				}
				$list[ (string) $p->ID ] = ( '' !== $p->post_title ? $p->post_title : '#' . $p->ID );
			}
			return $list;
		}

		/**
		 * HTML of a saved template, or '' (never the page or template that is being shown, never itself).
		 *
		 * @param int|string $id Template post ID.
		 * @return string
		 */
		protected static function template_html( $id ) {
			$id = absint( $id );
			if ( ! $id || 'elementor_library' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return '';
			}
			if ( LGAE_Interactive_Template_Stack::has( $id ) || get_the_ID() === $id ) {
				return '';
			}
			LGAE_Interactive_Template_Stack::push( $id );
			$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
			LGAE_Interactive_Template_Stack::pop();
			return (string) $html;
		}

		/**
		 * Content of a tab / item: text from a WYSIWYG control or a saved template.
		 *
		 * @param array  $item Settings array (repeater row).
		 * @param string $type_key Key of the "text|template" control.
		 * @param string $text_key Key of the text control.
		 * @param string $tpl_key  Key of the template control.
		 * @return string Safe HTML.
		 */
		protected function item_content( $item, $type_key = 'content_type', $text_key = 'content', $tpl_key = 'template' ) {
			if ( isset( $item[ $type_key ] ) && 'template' === $item[ $type_key ] ) {
				$html = self::template_html( isset( $item[ $tpl_key ] ) ? $item[ $tpl_key ] : 0 );
				if ( '' === $html && $this->is_editor() ) {
					return '<p class="lgae-muted">' . esc_html__( 'Choose a saved template for this content.', 'laghavi-addons-for-elementor' ) . '</p>';
				}
				return $html;
			}
			$text = isset( $item[ $text_key ] ) ? (string) $item[ $text_key ] : '';
			return wpautop( wp_kses_post( $text ) );
		}

		/**
		 * Is the Elementor editor showing this?
		 *
		 * @return bool
		 */
		protected function is_editor() {
			return class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
		}

		/**
		 * Repeater / widget controls for "text or saved template".
		 *
		 * @param object $target  Widget or Repeater.
		 * @param string $default_text Default text.
		 * @param string $prefix  Control key prefix ('' gives content_type, content, template).
		 */
		protected static function add_content_controls( $target, $default_text, $prefix = '' ) {
			$target->add_control(
				$prefix . 'content_type',
				array(
					'label'   => __( 'Content', 'laghavi-addons-for-elementor' ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'text',
					'options' => array(
						'text'     => __( 'Text', 'laghavi-addons-for-elementor' ),
						'template' => __( 'Saved template', 'laghavi-addons-for-elementor' ),
					),
				)
			);
			$target->add_control(
				$prefix . 'content',
				array(
					'label'     => __( 'Text', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::WYSIWYG,
					'default'   => $default_text,
					'dynamic'   => array( 'active' => true ),
					'condition' => array( $prefix . 'content_type' => 'text' ),
				)
			);
			$target->add_control(
				$prefix . 'template',
				array(
					'label'       => __( 'Template', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => self::saved_templates(),
					'default'     => '',
					'label_block' => true,
					'description' => __( 'Templates you saved under Templates › Saved Templates.', 'laghavi-addons-for-elementor' ),
					'condition'   => array( $prefix . 'content_type' => 'template' ),
				)
			);
		}

		/**
		 * Icon HTML from an ICONS control value.
		 *
		 * @param mixed  $icon        Control value.
		 * @param string $extra_class Extra class.
		 * @return string
		 */
		protected static function icon_html( $icon, $extra_class = '' ) {
			if ( empty( $icon['value'] ) ) {
				return '';
			}
			ob_start();
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			$html = trim( ob_get_clean() );
			return '' === $html ? '' : '<span class="lgae-icon ' . esc_attr( $extra_class ) . '">' . $html . '</span>';
		}

		/**
		 * Colour control that sets a CSS custom property (or plain property).
		 *
		 * @param string $id       Control ID.
		 * @param string $label    Label.
		 * @param string $selector Selector without {{WRAPPER}}.
		 * @param string $prop     CSS property or --custom-property.
		 * @param string $def      Default.
		 * @param array  $extra    Extra args (condition, separator...).
		 */
		protected function color_control( $id, $label, $selector, $prop, $def = '', $extra = array() ) {
			$this->add_control(
				$id,
				array_merge(
					array(
						'label'     => $label,
						'type'      => Controls_Manager::COLOR,
						'default'   => $def,
						'selectors' => array( '{{WRAPPER}} ' . $selector => $prop . ': {{VALUE}};' ),
					),
					$extra
				)
			);
		}

		/**
		 * Responsive px slider that sets a CSS property.
		 *
		 * @param string   $id       Control ID.
		 * @param string   $label    Label.
		 * @param string   $selector Selector without {{WRAPPER}}.
		 * @param string   $prop     CSS property or --custom-property.
		 * @param int      $max      Range max.
		 * @param int|null $def      Default size (null for none).
		 * @param array    $extra    Extra args.
		 */
		protected function size_control( $id, $label, $selector, $prop, $max, $def = null, $extra = array() ) {
			$args = array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => $max ) ),
				'selectors'  => array( '{{WRAPPER}} ' . $selector => $prop . ': {{SIZE}}{{UNIT}};' ),
			);
			if ( null !== $def ) {
				$args['default'] = array(
					'size' => $def,
					'unit' => 'px',
				);
			}
			$this->add_responsive_control( $id, array_merge( $args, $extra ) );
		}

		/**
		 * Typography group control.
		 *
		 * @param string $name     Control name.
		 * @param string $label    Label.
		 * @param string $selector Selector without {{WRAPPER}}.
		 * @param array  $extra    Extra args.
		 */
		protected function font_control( $name, $label, $selector, $extra = array() ) {
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array_merge(
					array(
						'name'     => $name,
						'label'    => $label,
						'selector' => '{{WRAPPER}} ' . $selector,
					),
					$extra
				)
			);
		}

		/**
		 * A safe HTML tag from a setting.
		 *
		 * @param string $tag      Wanted tag.
		 * @param string $fallback Fallback.
		 * @return string
		 */
		protected static function safe_tag( $tag, $fallback = 'h3' ) {
			return in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $tag : $fallback;
		}

		/**
		 * Options for a heading tag control.
		 *
		 * @return array
		 */
		protected static function tag_options() {
			return array(
				'h2'   => 'H2',
				'h3'   => 'H3',
				'h4'   => 'H4',
				'h5'   => 'H5',
				'h6'   => 'H6',
				'div'  => 'div',
				'span' => 'span',
				'p'    => 'p',
			);
		}

		/**
		 * Left / centre / right choices.
		 *
		 * @return array
		 */
		protected static function align_options() {
			return array(
				'left'   => array(
					'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'  => array(
					'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
					'icon'  => 'eicon-text-align-right',
				),
			);
		}
	}
}
