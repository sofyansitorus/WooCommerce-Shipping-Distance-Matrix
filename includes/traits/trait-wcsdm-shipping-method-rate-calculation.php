<?php
/**
 * Rate calculation trait for the WooReer shipping method
 *
 * Turns a matched table rate row into the final shipping cost and label: per item
 * cost by shipping class, flat or progressive totals, surcharge, discount, and
 * minimum/maximum cost limits.
 *
 * @package    Wcsdm
 * @subpackage Traits
 * @since      3.2.0
 * @author     Sofyan Sitorus <sofyansitorus@gmail.com>
 * @link       https://github.com/sofyansitorus/WooCommerce-Shipping-Distance-Matrix
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rate calculation trait.
 *
 * Used only by Wcsdm_Shipping_Method. Methods read and write that class's
 * properties and WC_Shipping_Method API through $this.
 *
 * @since 3.2.0
 */
trait Wcsdm_Shipping_Method_Rate_Calculation {
	/**
	 * Calculate the shipping cost for a matched rate row.
	 *
	 * Computes the total shipping cost based on the matched rate row configuration, distance,
	 * and package contents. The calculation process includes:
	 * 1. Calculate per-item costs based on shipping class rates and distance
	 * 2. Aggregate costs using the configured total_cost_type (flat or progressive)
	 * 3. Apply surcharges (fixed or percentage)
	 * 4. Apply discounts (fixed or percentage)
	 * 5. Enforce minimum and maximum cost limits
	 *
	 * Supports multiple cost aggregation methods:
	 * - Flat: Uses highest, lowest, or average item cost
	 * - Progressive: Accumulates costs per shipping class, per product, or per piece
	 *
	 * Inherits global settings when rate-specific values are not defined.
	 *
	 * @since 3.0
	 *
	 * @param array          $rate_row_match The matched rate row configuration.
	 * @param Wcsdm_Distance $distance       The calculated shipping distance.
	 * @param array          $package        The WooCommerce shipping package.
	 *
	 * @return string The calculated shipping cost after all adjustments and limits applied.
	 */
	private function get_rate_cost_by_rate_row( array $rate_row_match, Wcsdm_Distance $distance, array $package ):string {
		// Hold costs data for flat total_cost_type.
		$flat = array();

		// Hold costs data for progressive total_cost_type.
		$progressive = array();

		$distance_unit = $this->get_option( 'distance_unit', 'km' );

		foreach ( $package['contents'] as $item ) {
			if ( ! $item['data']->needs_shipping() ) {
				continue;
			}

			$class_id   = $item['data']->get_shipping_class_id();
			$product_id = $item['data']->get_id();

			$item_cost = $this->get_rate_row_value( 'rate_class_0', $rate_row_match, 0 );

			if ( $class_id ) {
				$class_cost = $this->get_rate_row_value( 'rate_class_' . $class_id, $rate_row_match );

				if ( strlen( $class_cost ) ) {
					$item_cost = $class_cost;
				}
			}

			// Multiply shipping cost with distance unit.
			$item_cost *= $distance->in_unit( $distance_unit );

			// Add cost data for flat total_cost_type.
			$flat[] = $item_cost;

			// Add cost data for progressive total_cost_type.
			$progressive[] = array(
				'item_cost'  => $item_cost,
				'class_id'   => $class_id,
				'product_id' => $product_id,
				'quantity'   => $item['quantity'],
			);
		}

		$cost = 0;

		$total_cost_type = $this->get_rate_row_value( 'total_cost_type', $rate_row_match, 'inherit' );

		if ( 'inherit' === $total_cost_type ) {
			$total_cost_type = $this->get_option( 'total_cost_type', 'fixed' );
		}

		if ( empty( $flat ) ) {
			// Nothing in the package needs shipping: min()/max() would throw on an empty array.
			$cost = 0;
		} elseif ( strpos( $total_cost_type, 'flat__' ) === 0 ) {
			switch ( $total_cost_type ) {
				case 'flat__lowest':
					$cost = min( $flat );
					break;

				case 'flat__average':
					$cost = ( array_sum( $flat ) / count( $flat ) );
					break;

				default:
					$cost = max( $flat );
					break;
			}
		} elseif ( strpos( $total_cost_type, 'progressive__' ) === 0 ) {
			switch ( $total_cost_type ) {
				case 'progressive__per_shipping_class':
					$costs = array();

					foreach ( $progressive as $value ) {
						$costs[ $value['class_id'] ] = $value['item_cost'];
					}

					$cost = array_sum( $costs );
					break;

				case 'progressive__per_product':
					$costs = array();

					foreach ( $progressive as $value ) {
						$costs[ $value['product_id'] ] = $value['item_cost'];
					}

					$cost = array_sum( $costs );
					break;

				default:
					$costs = array();

					foreach ( $progressive as $value ) {
						$costs[ $value['product_id'] ] = $value['item_cost'] * $value['quantity'];
					}

					$cost = array_sum( $costs );
					break;
			}
		}

		$surcharge = $this->get_rate_row_value( 'surcharge', $rate_row_match, '' );

		if ( ! strlen( $surcharge ) ) {
			$surcharge = $this->get_option( 'surcharge', '' );
		}

		if ( $surcharge ) {
			$surcharge_type = $this->get_rate_row_value( 'surcharge_type', $rate_row_match, 'inherit' );

			if ( ! $surcharge_type || 'inherit' === $surcharge_type ) {
				$surcharge_type = $this->get_option( 'surcharge_type', 'fixed' );
			}

			if ( 'fixed' === $surcharge_type ) {
				$cost += $surcharge;
			} elseif ( in_array( $surcharge_type, array( 'percentage', 'percent' ), true ) ) {
				$cost += ( ( $cost * $surcharge ) / 100 );
			}
		}

		$discount = $this->get_rate_row_value( 'discount', $rate_row_match, '' );

		if ( ! strlen( $discount ) ) {
			$discount = $this->get_option( 'discount', '' );
		}

		if ( $discount ) {
			$discount_type = $this->get_rate_row_value( 'discount_type', $rate_row_match, 'inherit' );

			if ( ! $discount_type || 'inherit' === $discount_type ) {
				$discount_type = $this->get_option( 'discount_type', 'fixed' );
			}

			if ( ! $discount_type ) {
				$discount_type = 'fixed';
			}

			if ( 'fixed' === $discount_type ) {
				$cost -= $discount;
			} elseif ( in_array( $discount_type, array( 'percentage', 'percent' ), true ) ) {
				$cost -= ( ( $cost * $discount ) / 100 );
			}
		}

		// A fixed discount larger than the cost must not produce a negative rate.
		$cost = max( 0, $cost );

		$min_cost = $this->get_rate_row_value( 'min_cost', $rate_row_match, '' );

		if ( ! strlen( $min_cost ) ) {
			$min_cost = $this->get_option( 'min_cost', '' );
		}

		if ( $min_cost && $min_cost > $cost ) {
			$cost = $min_cost;
		}

		$max_cost = $this->get_rate_row_value( 'max_cost', $rate_row_match, '' );

		if ( ! strlen( $max_cost ) ) {
			$max_cost = $this->get_option( 'max_cost', '' );
		}

		if ( $max_cost && $max_cost < $cost ) {
			$cost = $max_cost;
		}

		/**
		 * Filters the final shipping cost for a matched rate row.
		 *
		 * @since 3.2.0
		 *
		 * @param float|int             $cost           The calculated cost after all adjustments and limits.
		 * @param array                 $rate_row_match The matched rate row.
		 * @param Wcsdm_Distance        $distance       The calculated distance.
		 * @param array                 $package        The shipping package.
		 * @param Wcsdm_Shipping_Method $instance       The shipping method instance.
		 */
		$cost = apply_filters( 'wcsdm_rate_cost', $cost, $rate_row_match, $distance, $package, $this );

		return wc_format_decimal( $cost, '' );
	}

	/**
	 * Get the shipping rate label to display to the customer.
	 *
	 * Constructs the shipping method label shown during checkout. Uses the rate-specific
	 * title if defined, otherwise falls back to the instance title or method title.
	 * Optionally appends the calculated distance if the 'show_distance' option is enabled.
	 *
	 * @since 3.0
	 *
	 * @param array          $rate_row_match The matched rate row configuration.
	 * @param Wcsdm_Distance $distance       The calculated shipping distance.
	 *
	 * @return string The formatted shipping rate label, optionally including distance information.
	 */
	private function get_rate_label_by_rate_row( array $rate_row_match, Wcsdm_Distance $distance ):string {
		$label = $this->get_rate_row_value( 'title', $rate_row_match, '' );

		if ( ! strlen( $label ) ) {
			$label = $this->get_option( 'title', $this->get_method_title() );
		}

		if ( 'yes' === $this->get_option( 'show_distance', 'no' ) ) {
			$distance_unit = $this->get_option( 'distance_unit', 'km' );

			return sprintf(
				'%s (%s: %s %s)',
				$label,
				__( 'Distance', 'wcsdm' ),
				wc_format_localized_decimal( $distance->in_unit( $distance_unit ) ),
				$distance_unit
			);
		}

		return $label;
	}
}
