<?php
/**
 * The file that defines the data migration plugin class
 *
 * @package    Wcsdm
 * @subpackage Legacy/Migrations
 * @since      2.1.10
 * @author     Sofyan Sitorus <sofyansitorus@gmail.com>
 * @link       https://github.com/sofyansitorus/WooCommerce-Shipping-Distance-Matrix
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The data migration plugin class.
 *
 * @since 2.1.10
 */
class Wcsdm_Legacy_Migration_2_0_0 extends Wcsdm_Legacy_Migration {

	/**
	 * Plugin migration data version
	 *
	 * @since 2.1.10
	 *
	 * @return string
	 */
	public static function get_version() {
		return '2.0.0';
	}

	/**
	 * Get options pair data
	 *
	 * @since 2.1.10
	 *
	 * @return array
	 */
	protected function get_options_pair() {
		return array(
			'api_key_browser'    => 'gmaps_api_key',
			'api_key_server'     => 'gmaps_api_key',
			'travel_mode'        => 'gmaps_api_mode',
			'route_restrictions' => 'gmaps_api_avoid',
			'distance_unit'      => 'gmaps_api_units',
			'round_up_distance'  => 'ceil_distance',
			'total_cost_type'    => 'calc_type',
		);
	}

	/**
	 * Convert the 1.x calculation mode to the equivalent legacy rate mode.
	 *
	 * @return string|WP_Error
	 */
	protected function get_old_option__calc_type() {
		$mode  = $this->wc_shipping->instance_settings['calc_type'] ?? null;
		$modes = array(
			'per_order'          => 'flat__highest',
			'per_shipping_class' => 'progressive__per_shipping_class',
			'per_product'        => 'progressive__per_product',
			'per_item'           => 'progressive__per_item',
		);

		return is_string( $mode ) && isset( $modes[ $mode ] ) ? $modes[ $mode ] : new WP_Error();
	}
}
