<?php
/**
 * Shared helpers for the Creative (content and data) widgets: saved templates as content, icons, short style controls.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

if ( ! trait_exists( 'LGAEP_Creative_B_Helpers' ) ) {

	/**
	 * Helpers used by the content and data widgets.
	 */
	trait LGAEP_Creative_B_Helpers {

		/**
		 * Template IDs being rendered right now (stops a template from showing itself).
		 *
		 * @var int[]
		 */
		private static $lgaep_tpl_stack = array();

		/**
		 * Saved Elementor templates for a SELECT control.
		 *
		 * @return array id => title
		 */
		protected static function lgaep_templates() {
			static $list = null;
			if ( null !== $list ) {
				return $list;
			}
			$list = array( '' => __( '– Choose a template –', 'laghavi-addons-pro-for-elementor' ) );
			// Only the editor shows the list; skip the query on normal page views.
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
		 * HTML of a saved template, or '' (never itself, never the page being shown).
		 *
		 * @param int|string $id Template post ID.
		 * @return string
		 */
		protected static function lgaep_template_html( $id ) {
			$id = absint( $id );
			if ( ! $id || 'elementor_library' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return '';
			}
			if ( in_array( $id, self::$lgaep_tpl_stack, true ) || get_the_ID() === $id || count( self::$lgaep_tpl_stack ) > 3 ) {
				return '';
			}
			self::$lgaep_tpl_stack[] = $id;
			$html                    = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
			array_pop( self::$lgaep_tpl_stack );
			return (string) $html;
		}

		/**
		 * Is the Elementor editor showing this?
		 *
		 * @return bool
		 */
		protected function lgaep_is_editor() {
			return class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
		}

		/**
		 * Content of an item: text or a saved template.
		 *
		 * @param array  $item     Settings array.
		 * @param string $type_key Key of the "text|template" control.
		 * @param string $text_key Key of the text control.
		 * @param string $tpl_key  Key of the template control.
		 * @return string Safe HTML.
		 */
		protected function lgaep_item_content( $item, $type_key, $text_key, $tpl_key ) {
			if ( isset( $item[ $type_key ] ) && 'template' === $item[ $type_key ] ) {
				$html = self::lgaep_template_html( isset( $item[ $tpl_key ] ) ? $item[ $tpl_key ] : 0 );
				if ( '' === $html && $this->lgaep_is_editor() ) {
					return '<p class="lgaep-muted">' . esc_html__( 'Choose a saved template for this content.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
				}
				return $html;
			}
			$text = isset( $item[ $text_key ] ) ? (string) $item[ $text_key ] : '';
			return wpautop( wp_kses_post( $text ) );
		}

		/**
		 * Icon markup from an ICONS control value.
		 *
		 * @param array|string $icon  Control value.
		 * @param string       $class Wrapper class.
		 * @return string
		 */
		protected static function lgaep_icon( $icon, $class ) {
			if ( empty( $icon['value'] ) ) {
				return '';
			}
			ob_start();
			Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
			$html = trim( (string) ob_get_clean() );
			return '' === $html ? '' : '<span class="' . esc_attr( $class ) . '" aria-hidden="true">' . $html . '</span>';
		}

		/**
		 * One value from a list of allowed values.
		 *
		 * @param array  $s        Settings.
		 * @param string $key      Key.
		 * @param array  $allowed  Allowed values.
		 * @param string $fallback Default.
		 * @return string
		 */
		protected static function lgaep_pick( $s, $key, $allowed, $fallback ) {
			return isset( $s[ $key ] ) && in_array( (string) $s[ $key ], $allowed, true ) ? (string) $s[ $key ] : $fallback;
		}

		/**
		 * A string value from an array ('' when missing).
		 *
		 * @param array  $a   Array.
		 * @param string $key Key.
		 * @return string
		 */
		protected static function lgaep_val( $a, $key ) {
			return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? (string) $a[ $key ] : '';
		}

		/**
		 * Size from a SLIDER control value.
		 *
		 * @param array  $s        Settings.
		 * @param string $key      Key.
		 * @param float  $fallback Default.
		 * @return float
		 */
		protected static function lgaep_size( $s, $key, $fallback ) {
			return isset( $s[ $key ]['size'] ) && '' !== $s[ $key ]['size'] ? (float) $s[ $key ]['size'] : (float) $fallback;
		}

		/**
		 * Colour control that sets a CSS property on a selector.
		 *
		 * @param string $key      Control key.
		 * @param string $label    Label.
		 * @param string $selector Selector (with {{WRAPPER}}).
		 * @param string $prop     CSS property or custom property.
		 * @param string $def      Default colour.
		 * @param array  $extra    Extra control args.
		 */
		protected function lgaep_color( $key, $label, $selector, $prop, $def = '', $extra = array() ) {
			$args = array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector => $prop . ': {{VALUE}};' ),
			);
			if ( '' !== $def ) {
				$args['default'] = $def;
			}
			$this->add_control( $key, array_merge( $args, $extra ) );
		}

		/**
		 * Typography group control.
		 *
		 * @param string $name     Control name.
		 * @param string $label    Label.
		 * @param string $selector Selector.
		 * @param array  $extra    Extra args.
		 */
		protected function lgaep_type( $name, $label, $selector, $extra = array() ) {
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array_merge(
					array(
						'name'     => $name,
						'label'    => $label,
						'selector' => $selector,
					),
					$extra
				)
			);
		}

		/**
		 * Pixel slider that sets a CSS property.
		 *
		 * @param string $key      Control key.
		 * @param string $label    Label.
		 * @param string $selector Selector.
		 * @param string $prop     CSS property.
		 * @param int    $def      Default size (null for none).
		 * @param int    $max      Maximum.
		 * @param bool   $responsive Responsive control.
		 * @param array  $extra    Extra args.
		 */
		protected function lgaep_px( $key, $label, $selector, $prop, $def, $max = 100, $responsive = false, $extra = array() ) {
			$args = array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => $max,
					),
				),
				'selectors'  => array( $selector => $prop . ': {{SIZE}}{{UNIT}};' ),
			);
			if ( null !== $def ) {
				$args['default'] = array(
					'size' => $def,
					'unit' => 'px',
				);
			}
			$args = array_merge( $args, $extra );
			if ( $responsive ) {
				$this->add_responsive_control( $key, $args );
			} else {
				$this->add_control( $key, $args );
			}
		}

		/**
		 * Start a style tab section.
		 *
		 * @param string $id    Section ID.
		 * @param string $label Label.
		 * @param array  $extra Extra args (condition).
		 */
		protected function lgaep_style_section( $id, $label, $extra = array() ) {
			$this->start_controls_section(
				$id,
				array_merge(
					array(
						'label' => $label,
						'tab'   => Controls_Manager::TAB_STYLE,
					),
					$extra
				)
			);
		}
	}
}
