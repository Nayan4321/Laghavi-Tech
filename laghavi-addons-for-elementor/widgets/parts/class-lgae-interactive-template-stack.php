<?php
/**
 * Saved templates being rendered right now, shared by all Interactive widgets (stops a template from showing itself).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LGAE_Interactive_Template_Stack' ) ) {

	/**
	 * Stack of template IDs.
	 */
	final class LGAE_Interactive_Template_Stack {

		/**
		 * Template IDs.
		 *
		 * @var int[]
		 */
		private static $ids = array();

		/**
		 * Is this template being rendered?
		 *
		 * @param int $id Template ID.
		 * @return bool
		 */
		public static function has( $id ) {
			return in_array( (int) $id, self::$ids, true );
		}

		/**
		 * Start rendering a template.
		 *
		 * @param int $id Template ID.
		 */
		public static function push( $id ) {
			self::$ids[] = (int) $id;
		}

		/**
		 * Done rendering the last template.
		 */
		public static function pop() {
			array_pop( self::$ids );
		}
	}
}
