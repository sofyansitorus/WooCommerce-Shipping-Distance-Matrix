<?php
/**
 * The file that defines the data migration plugin class
 *
 * @package    Wcsdm
 * @subpackage Legacy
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
 * @since      2.1.10
 */
abstract class Wcsdm_Legacy_Migration {

	/**
	 * WC Shipping instance
	 *
	 * @var WC_Shipping_Method
	 */
	protected $wc_shipping;

	/**
	 * Class constructor
	 *
	 * @param WC_Shipping_Method $wc_shipping Shipping instance.
	 */
	public function __construct( $wc_shipping = false ) {
		$this->set_instance( $wc_shipping );
	}

	/**
	 * Set WC Shipping instance
	 *
	 * @param WC_Shipping_Method $wc_shipping Shipping instance.
	 *
	 * @return void
	 */
	public function set_instance( $wc_shipping ) {
		if ( ! $wc_shipping instanceof WC_Shipping_Method ) {
			return;
		}

		$this->wc_shipping = $wc_shipping;
	}

	/**
	 * Plan renames together because a single source can populate several settings.
	 * Keep the source if any destination conflicts or cannot be converted.
	 *
	 * @return array{update: array, delete: array}
	 */
	public function get_option_changes() {
		$updates = array();
		$copied  = array();

		if ( ! $this->wc_shipping instanceof WC_Shipping_Method || ! is_array( $this->wc_shipping->instance_settings ) ) {
			return array(
				'update' => array(),
				'delete' => array(),
			);
		}

		foreach ( $this->get_options_pair() as $destination => $source ) {
			$value = $this->get_old_option( $source, $destination );

			if ( is_wp_error( $value ) ) {
				$copied[ $source ] = false;
				continue;
			}

			// An explicitly empty destination is still a merchant setting.
			if ( ! array_key_exists( $destination, $this->wc_shipping->instance_settings ) ) {
				$updates[ $destination ] = $value;
			} elseif ( $this->get_new_option( $destination, $source ) !== $value ) {
				$copied[ $source ] = false;
				continue;
			}

			$copied[ $source ] = $copied[ $source ] ?? true;
		}

		return array(
			'update' => $updates,
			'delete' => array_keys( array_filter( $copied ) ),
		);
	}

	/**
	 * Get migration options data to update.
	 *
	 * @return array
	 */
	public function get_update_options() {
		return $this->get_option_changes()['update'];
	}

	/**
	 * Get migration option keys safe to delete.
	 *
	 * @return array
	 */
	public function get_delete_options() {
		return $this->get_option_changes()['delete'];
	}

	/**
	 * Get old option value.
	 *
	 * @param string $key Old option key.
	 * @param string $new_key New option key pair.
	 *
	 * @return mixed
	 */
	protected function get_old_option( $key, $new_key ) {
		if ( is_callable( array( $this, 'get_old_option__' . $key ) ) ) {
			return call_user_func( array( $this, 'get_old_option__' . $key ), $new_key );
		}

		if ( isset( $this->wc_shipping->instance_settings[ $key ] ) ) {
			return $this->wc_shipping->instance_settings[ $key ];
		}

		return new WP_Error();
	}

	/**
	 * Get new option value.
	 *
	 * @param string $key New option key.
	 * @param string $old_key Old option key.
	 *
	 * @return mixed
	 */
	protected function get_new_option( $key, $old_key ) {
		if ( is_callable( array( $this, 'get_new_option__' . $key ) ) ) {
			return call_user_func( array( $this, 'get_new_option__' . $key ), $old_key );
		}

		if ( isset( $this->wc_shipping->instance_settings[ $key ] ) ) {
			return $this->wc_shipping->instance_settings[ $key ];
		}

		return new WP_Error();
	}

	/**
	 * Get options pair data
	 *
	 * @return array
	 */
	protected function get_options_pair() {
		return array();
	}

	/**
	 * Plugin migration data version
	 *
	 * @return string
	 */
	abstract public static function get_version();
}
