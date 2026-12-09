<?php
/**
 * Rule engine trait for the WooReer shipping method
 *
 * Finds the table rate row that matches a calculated distance and cart package by
 * running the rule_callback of every rule field against each rate row in order.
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
 * Rule engine trait.
 *
 * Used only by Wcsdm_Shipping_Method. Methods read and write that class's
 * properties and WC_Shipping_Method API through $this.
 *
 * @since 3.2.0
 */
trait Wcsdm_Shipping_Method_Rule_Engine {
	/**
	 * Get a value from a rate row with fallback handling.
	 *
	 * Retrieves a field value from a rate row with a multi-level fallback strategy:
	 * 1. Use the value from the rate row if present
	 * 2. Fall back to the field's default value from rate fields configuration
	 * 3. Fall back to the field's default value from form fields configuration
	 * 4. Fall back to the provided empty_value parameter
	 *
	 * This method ensures consistent value retrieval even when fields are not explicitly
	 * set in the rate row data.
	 *
	 * @since 3.0
	 *
	 * @param string $key         The field key to retrieve.
	 * @param array  $rate_row    The rate row data array.
	 * @param mixed  $empty_value Optional. Value to return if field is empty or not found. Default null.
	 *
	 * @return mixed The field value with fallback handling applied.
	 */
	private function get_rate_row_value( string $key, array $rate_row, $empty_value = null ) {
		$field = null;

		$rate_fields = $this->get_rates_fields( 'hidden' );

		if ( isset( $rate_fields[ $key ] ) ) {
			$field = $rate_fields[ $key ];
		}

		if ( ! $field ) {
			$form_fields = $this->get_instance_form_fields();

			if ( isset( $form_fields[ $key ] ) ) {
				$field = $form_fields[ $key ];
			}
		}

		if ( ! $field ) {
			$field = array(
				'type'    => 'text',
				'default' => '',
			);
		}

		$value = $rate_row[ $key ] ?? $field['default'] ?? '';

		if ( ! is_null( $empty_value ) && wcsdm_is_empty_string( $value ) ) {
			$value = $empty_value;
		}

		return $value;
	}

	/**
	 * Check if a rate row matches all shipping rules for the given package and distance.
	 *
	 * Validates whether a rate row should apply to a shipping calculation by checking
	 * all configured rules (distance, order amount, order quantity, etc.). Each rule
	 * field with a rule_callback is evaluated, and all must return true for the rate
	 * row to be considered a match.
	 *
	 * Rule callbacks are cached in $this->rate_rules_fields on first execution for
	 * performance optimization across multiple rate row checks.
	 *
	 * @since 3.0
	 *
	 * @param array          $rate_row The rate row configuration to validate.
	 * @param array          $package  The WooCommerce shipping package being calculated.
	 * @param Wcsdm_Distance $distance The calculated distance object.
	 *
	 * @return bool True if all rules match, false if any rule fails or no rules are defined.
	 */
	private function is_rate_row_match_rules( array $rate_row, array $package, Wcsdm_Distance $distance ): bool {
		if ( ! $this->rate_rules_fields ) {
			$this->rate_rules_fields = array();

			$rate_fields = $this->get_rates_fields( 'hidden' );

			foreach ( $rate_fields as $field_key => $field ) {
				$is_rule = (bool) ( $field['is_rule'] ?? false );

				if ( ! $is_rule ) {
					continue;
				}

				$rule_callback = $field['rule_callback'] ?? null;

				if ( ! $rule_callback || ! is_callable( $rule_callback ) ) {
					continue;
				}

				$this->rate_rules_fields[ $field_key ] = $field['rule_callback'];
			}
		}

		if ( empty( $this->rate_rules_fields ) ) {
			return false;
		}

		foreach ( $this->rate_rules_fields as $field_key => $rule_callback ) {
			if ( ! call_user_func( $rule_callback, $rate_row, $package, $distance ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Find the first rate row that matches all rules for the given distance and package.
	 *
	 * Iterates through all configured table rates and returns the first row that matches
	 * all shipping rules. The matching logic checks conditions like maximum distance,
	 * order amount ranges, and order quantity limits via is_rate_row_match_rules().
	 *
	 * Provides filter hooks for developers to bypass or modify the matching logic:
	 * - 'wcsdm_rate_row_match_rules_pre': Pre-filter to provide custom rate row before matching
	 * - 'wcsdm_rate_row_match_rules': Post-filter to modify or replace the matched rate row
	 *
	 * @since 3.0
	 *
	 * @param Wcsdm_Distance $distance The calculated shipping distance.
	 * @param array          $package  The WooCommerce shipping package being calculated.
	 *
	 * @return array|null The matched rate row configuration array, or null if no match found.
	 */
	private function get_rate_row_match_rules( Wcsdm_Distance $distance, array $package ): ?array {
		$pre = apply_filters( 'wcsdm_rate_row_match_rules_pre', null, $distance, $package, $this );

		if ( is_array( $pre ) ) {
			return $pre;
		}

		$rate_row_match = null;
		$table_rates    = $this->get_option( 'table_rates', array() );

		if ( $table_rates ) {
			foreach ( $table_rates as $table_rate_row ) {
				if ( $this->is_rate_row_match_rules( $table_rate_row, $package, $distance ) ) {
					$rate_row_match = $table_rate_row;
					break;
				}
			}
		}

		return apply_filters( 'wcsdm_rate_row_match_rules', $rate_row_match, $distance, $package, $this );
	}
}
