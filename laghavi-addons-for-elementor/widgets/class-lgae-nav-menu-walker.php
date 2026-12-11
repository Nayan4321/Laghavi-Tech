<?php
/**
 * Menu walker for the Navigation Menu widget.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Walker: our classes, and a real button next to each parent link that opens its submenu.
 */
class LGAE_Nav_Menu_Walker extends Walker_Nav_Menu {

	/**
	 * Unique prefix for submenu IDs.
	 *
	 * @var string
	 */
	public $uid = 'lgae-nav';

	/**
	 * Indicator markup.
	 *
	 * @var string
	 */
	public $indicator = '';

	/**
	 * ID of the submenu being opened next.
	 *
	 * @var string
	 */
	private $next_sub = '';

	/**
	 * Start a submenu.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Arguments.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$id      = $this->next_sub ? ' id="' . esc_attr( $this->next_sub ) . '"' : '';
		$output .= '<ul class="lgae-nav-menu__sub lgae-nav-menu__sub--' . (int) ( $depth + 1 ) . '"' . $id . '>';
	}

	/**
	 * End a submenu.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Arguments.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
	}

	/**
	 * Start an item.
	 *
	 * @param string   $output            Output.
	 * @param WP_Post  $data_object       Menu item.
	 * @param int      $depth             Depth.
	 * @param stdClass $args              Arguments.
	 * @param int      $current_object_id Current object ID.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item    = $data_object;
		$classes = empty( $item->classes ) ? array() : array_filter( (array) $item->classes );
		$has_sub = in_array( 'menu-item-has-children', $classes, true );
		$current = array_intersect( $classes, array( 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent', 'current_page_item', 'current_page_parent', 'current_page_ancestor' ) );

		$li = array( 'lgae-nav-menu__item', 'menu-item-' . (int) $item->ID );
		foreach ( $classes as $c ) {
			if ( 0 === strpos( $c, 'menu-item' ) || 0 === strpos( $c, 'current' ) ) {
				continue;
			}
			$li[] = $c; // Custom CSS classes added in Appearance › Menus.
		}
		if ( 0 === (int) $depth ) {
			$li[] = 'lgae-nav-menu__item--top';
		}
		if ( $has_sub ) {
			$li[] = 'has-sub';
		}
		if ( $current ) {
			$li[] = 'is-current';
		}
		$output .= '<li class="' . esc_attr( implode( ' ', $li ) ) . '">';

		$atts = array(
			'class'  => 'lgae-nav-menu__link' . ( $depth ? ' lgae-nav-menu__link--sub' : '' ) . ( $current ? ' is-current' : '' ),
			'href'   => ! empty( $item->url ) ? $item->url : '',
			'title'  => ! empty( $item->attr_title ) ? $item->attr_title : '',
			'target' => ! empty( $item->target ) ? $item->target : '',
			'rel'    => ! empty( $item->xfn ) ? $item->xfn : '',
		);
		if ( '_blank' === $atts['target'] && '' === $atts['rel'] ) {
			$atts['rel'] = 'noopener';
		}
		if ( in_array( 'current-menu-item', $classes, true ) ) {
			$atts['aria-current'] = 'page';
		}
		$attr = '';
		foreach ( $atts as $k => $v ) {
			if ( '' === $v ) {
				continue;
			}
			$attr .= ' ' . $k . '="' . ( 'href' === $k ? esc_url( $v ) : esc_attr( $v ) ) . '"';
		}
		/** This filter is documented in wp-includes/post-template.php */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
		$title   = apply_filters( 'the_title', $item->title, $item->ID );
		$output .= '<a' . $attr . '><span class="lgae-nav-menu__text">' . wp_kses_post( $title ) . '</span></a>';

		$this->next_sub = '';
		if ( $has_sub ) {
			$this->next_sub = $this->uid . '-sub-' . (int) $item->ID;
			/* translators: %s: menu item name. */
			$label   = sprintf( __( 'Show submenu for %s', 'laghavi-addons-for-elementor' ), wp_strip_all_tags( $title ) );
			$output .= '<button type="button" class="lgae-nav-menu__sub-toggle" aria-expanded="false" aria-controls="' . esc_attr( $this->next_sub ) . '" aria-label="' . esc_attr( $label ) . '">' . $this->indicator . '</button>';
		}
	}

	/**
	 * End an item.
	 *
	 * @param string   $output      Output.
	 * @param WP_Post  $data_object Item.
	 * @param int      $depth       Depth.
	 * @param stdClass $args        Arguments.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}
