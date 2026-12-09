<?php
/**
 * WooReer Shipping Method Class
 *
 * This file contains the main shipping method class for WooReer, a WordPress plugin
 * that calculates WooCommerce shipping costs based on distance using various mapping
 * APIs (Google Maps, Mapbox, etc.).
 *
 * The class handles:
 * - Shipping method configuration and settings management
 * - Distance calculation via API providers
 * - Rate calculation based on distance and custom rules
 * - Integration with WooCommerce shipping zones
 * - Table rates management with advanced rule engine
 * - Admin interface for configuring shipping rates
 *
 * @package    Wcsdm
 * @subpackage Classes
 * @since      3.0
 * @author     Sofyan Sitorus <sofyansitorus@gmail.com>
 * @link       https://github.com/sofyansitorus/WooCommerce-Shipping-Distance-Matrix
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../traits/trait-wcsdm-shipping-method-settings-fields.php';
require_once __DIR__ . '/../traits/trait-wcsdm-shipping-method-admin-ui.php';
require_once __DIR__ . '/../traits/trait-wcsdm-shipping-method-rule-engine.php';
require_once __DIR__ . '/../traits/trait-wcsdm-shipping-method-rate-calculation.php';

/**
 * WooReer Core Shipping Method Class
 *
 * The main shipping method class that extends WooCommerce's shipping method base.
 * This class provides distance-based shipping rate calculations using various API providers
 * such as Google Maps Distance Matrix API and Mapbox Directions API.
 *
 * Key Features:
 * - Distance-based shipping calculations
 * - Multiple API provider support (Google Maps, Mapbox)
 * - Table rates with advanced rule engine
 * - Shipping class support with per-class pricing
 * - Progressive and flat rate calculation methods
 * - Min/max cost limits and surcharge/discount options
 * - WooCommerce shipping zones integration
 *
 * The class manages:
 * - Admin settings interface with tabbed sections
 * - Rate table management (add, edit, delete, reorder)
 * - API provider configuration and authentication
 * - Store location (origin point) configuration
 * - Shipping cost calculation logic
 * - Integration with WooCommerce checkout process
 *
 * The code is split across traits, all used only by this class:
 * - Wcsdm_Shipping_Method_Settings_Fields: settings and rate field definitions
 * - Wcsdm_Shipping_Method_Admin_UI: admin field rendering, validation and saving
 * - Wcsdm_Shipping_Method_Rule_Engine: matching a table rate row to a package
 * - Wcsdm_Shipping_Method_Rate_Calculation: cost and label of the matched row
 * This file keeps the properties, setup, distance lookup, calculate_shipping()
 * and logging.
 *
 * @since 3.0
 */
class Wcsdm_Shipping_Method extends WC_Shipping_Method {
	use Wcsdm_Shipping_Method_Settings_Fields;
	use Wcsdm_Shipping_Method_Admin_UI;
	use Wcsdm_Shipping_Method_Rule_Engine;
	use Wcsdm_Shipping_Method_Rate_Calculation;

	/**
	 * Rate fields configuration data.
	 *
	 * Stores the configuration for rate-related fields organized by context.
	 * Contains three contexts:
	 * - 'advanced': Fields shown in the rate editor modal dialog
	 * - 'dummy': Fields displayed in the rates table view (read-only display)
	 * - 'hidden': Fields stored as hidden form inputs for data persistence
	 *
	 * Each context contains an array of field definitions with settings like
	 * type, title, description, validation rules, and default values.
	 *
	 * @since 3.0
	 * @var array
	 */
	private $instance_rate_fields = array();

	/**
	 * Default field configuration template.
	 *
	 * Provides default values for all form field configurations to ensure
	 * consistent field structure across the plugin. Fields are merged with
	 * these defaults during initialization.
	 *
	 * Default properties:
	 * - title: Field label displayed to user
	 * - disabled: Whether field is disabled
	 * - class: CSS classes for styling
	 * - css: Inline CSS styles
	 * - placeholder: Input placeholder text
	 * - type: Field type (text, select, checkbox, etc.)
	 * - desc_tip: Whether to show description as tooltip
	 * - description: Help text for the field
	 * - default: Default field value
	 * - custom_attributes: Additional HTML attributes
	 * - is_required: Whether field must have a value
	 *
	 * @since 3.0
	 * @var array
	 */
	private $field_default = array(
		'title'             => '',
		'disabled'          => false,
		'class'             => '',
		'css'               => '',
		'placeholder'       => '',
		'type'              => 'text',
		'desc_tip'          => false,
		'description'       => '',
		'default'           => '',
		'custom_attributes' => array(),
		'is_required'       => false,
	);

	/**
	 * Fields group factory instance.
	 *
	 * Factory class responsible for creating and managing field groups.
	 * Field groups organize related settings into logical sections (tabs)
	 * in the admin interface. The factory provides methods to register,
	 * retrieve, and manage multiple field groups.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group_Factory
	 */
	private $fields_group_factory;

	/**
	 * General settings fields group.
	 *
	 * Contains general plugin configuration fields such as:
	 * - Tax status
	 * - Enable logging
	 * - Round up distance
	 * - Show distance info to customers
	 * - Shipping method label
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_general;

	/**
	 * API Provider settings fields group.
	 *
	 * Contains API provider configuration fields including:
	 * - API provider selection (Google Maps, Mapbox, etc.)
	 * - Provider-specific API keys
	 * - Provider-specific options and settings
	 *
	 * Fields are dynamically shown/hidden based on selected provider.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_api_provider;

	/**
	 * Store location settings fields group.
	 *
	 * Contains store location (origin) configuration fields:
	 * - Store latitude coordinate
	 * - Store longitude coordinate
	 *
	 * These coordinates are used as the origin point for all
	 * distance calculations to customer addresses.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_store_location;

	/**
	 * Checkout fields settings fields group.
	 *
	 * Contains settings that control which checkout address fields are required
	 * for distance calculation (address, city, state, postcode, country).
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_checkout_fields;

	/**
	 * Total cost calculation settings fields group.
	 *
	 * Contains fields for configuring how shipping costs are calculated:
	 * - Total cost type (flat vs progressive)
	 * - Minimum cost threshold
	 * - Maximum cost cap
	 * - Surcharge type and amount
	 * - Discount type and amount
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_total_cost;

	/**
	 * Table rates settings fields group.
	 *
	 * Contains the table rates field which provides an interactive
	 * interface for managing multiple shipping rate rules.
	 * Includes add, edit, delete, and reorder functionality.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_table_rates;

	/**
	 * Shipping rules settings fields group.
	 *
	 * Contains fields for configuring shipping rate rules:
	 * - Maximum distance
	 * - Min/max order amount
	 * - Min/max order quantity
	 *
	 * These rules determine when rates apply and how they're calculated.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_shipping_rules;

	/**
	 * Rates per shipping class settings fields group.
	 *
	 * Contains fields for setting per distance unit.
	 *
	 * Dynamically generates fields based on configured shipping classes.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_rates;

	/**
	 * Rates per shipping class settings fields group.
	 *
	 * Dynamically generates fields based on configured shipping classes.
	 *
	 * @since 3.0
	 * @var Wcsdm_Fields_Group
	 */
	private $fields_group_per_shipping_class_rates;

	/**
	 * Cached rule callbacks for rate-row matching.
	 *
	 * Built on-demand from rate fields marked as rules (via `is_rule` + `rule_callback`).
	 * Used by {@see Wcsdm_Shipping_Method::is_rate_row_match_rules()} to avoid
	 * re-scanning and re-validating callbacks for every row check.
	 *
	 * @since 3.0
	 *
	 * @var array<string, callable>|null Map of rate field key to rule callback.
	 */
	private $rate_rules_fields;

	/**
	 * API providers manager instance.
	 *
	 * Manages all registered API providers (Google Maps, Mapbox, etc.)
	 * and provides methods to retrieve provider instances for distance
	 * calculations.
	 *
	 * @since 3.0
	 * @var Wcsdm_API_Providers
	 */
	private Wcsdm_API_Providers $providers;

	/**
	 * Constructor for WooReer shipping method.
	 *
	 * Initializes a new instance of the WooReer shipping method with the given instance ID.
	 * Sets up the method identifier, title, description, and supported features.
	 *
	 * The constructor configures:
	 * - Method ID and title for WooCommerce integration
	 * - Admin description displayed in shipping method settings
	 * - Instance ID for zone-specific configuration
	 * - Supported features (shipping zones, instance settings)
	 *
	 * After basic setup, calls init() to complete initialization.
	 *
	 * @since 3.0
	 * @param int $instance_id Optional. ID of the shipping method instance within a zone. Default 0.
	 */
	public function __construct( $instance_id = 0 ) {
		// ID for your shipping method. Should be unique.
		$this->id = WCSDM_METHOD_ID;

		// Title shown in admin.
		$this->method_title = WCSDM_METHOD_TITLE;

		// Title shown in admin.
		$this->title = $this->method_title;

		// Description shown in admin.
		$this->method_description = __( 'WooReer shipping calculator allows you to easily offer shipping rates based on the distance calculated using Google Maps Distance Matrix Service API and other mapping providers.', 'wcsdm' );

		$this->enabled = $this->get_option( 'enabled' );

		$this->instance_id = absint( $instance_id );

		$this->supports = array(
			'shipping-zones',
			'instance-settings',
		);

		$this->init();
	}

	/**
	 * Initialize the shipping method settings and hooks.
	 *
	 * This method sets up all necessary components for the shipping method including:
	 * - Initializing the API providers
	 * - Registering WordPress/WooCommerce hooks
	 * - Setting up field group factories for settings organization
	 * - Initializing form and rate fields
	 *
	 * Called automatically during object construction.
	 *
	 * @since 3.0
	 *
	 * @return void
	 */
	public function init() {
		$this->providers = Wcsdm_API_Providers::init();

		// Register hooks.
		$this->init_hooks();

		$this->init_fields_group_factory();

		// Load the settings API.
		$this->init_form_fields(); // This is part of the settings API. Override the method to add your own settings.
		$this->init_rate_fields(); // Init rate fields.
	}

	/**
	 * Get a specific value from the POST data for this shipping method instance.
	 *
	 * Retrieves a value from the posted form data using the proper field key format
	 * for this shipping method instance. Returns the default value if the key is not found.
	 *
	 * @since 3.0
	 *
	 * @param string $key     The field key (without the method prefix).
	 * @param mixed  $default Optional. The default value to return if key not found. Default null.
	 *
	 * @return mixed The value from POST data or the default value.
	 */
	public function get_post_data_value( string $key, $default = null ) {
		$post_data = $this->get_post_data();
		$field_key = $this->get_field_key( $key );

		return $post_data[ $field_key ] ?? $default;
	}

	/**
	 * Register WordPress actions and filters hooks for this shipping method.
	 *
	 * Sets up necessary WordPress hooks including:
	 * - Admin options processing hook for saving settings
	 *
	 * @since 3.0
	 *
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Get the currently selected API provider instance.
	 *
	 * Retrieves the API provider object that is currently configured for this shipping
	 * method instance. The provider is determined by the 'api_provider' option setting.
	 *
	 * @since 3.0.2
	 *
	 * @param string $context Optional. The context for retrieving the provider: 'calculation' or 'settings'. Default 'calculation'.
	 *
	 * @return Wcsdm_API_Provider_Base|null The selected provider instance, or null if no valid provider is configured.
	 */
	public function get_selected_provider( string $context = 'calculation' ):?Wcsdm_API_Provider_Base {
		if ( 'settings' === $context ) {
			$api_provider = $this->get_post_data_value( 'api_provider' );
		} else {
			$api_provider = $this->get_option( 'api_provider', '' );
		}

		return $this->providers->get_provider( $api_provider );
	}

	/**
	 * Gets the data version of the shipping method instance.
	 *
	 * Retrieves the stored data version for this shipping method instance, which is used
	 * to determine if data migrations are needed. Temporarily adds the data_version field
	 * to instance_form_fields to leverage WooCommerce's get_option method,
	 * then removes it to prevent it from appearing in the admin settings.
	 *
	 * The data version tracks the structure and format of stored settings data and is
	 * incremented when breaking changes are introduced that require migrations.
	 *
	 * @since 3.0
	 * @return string|null The data version string if set, null otherwise.
	 */
	private function get_data_version():?string {
		$unset = false;

		if ( ! isset( $this->instance_form_fields['data_version'] ) ) {
			$this->instance_form_fields['data_version'] = array();
			$unset                                      = true;
		}

		$data_version = $this->get_option( 'data_version', null );

		if ( $unset ) {
			unset( $this->instance_form_fields['data_version'] );
		}

		if ( ! $data_version ) {
			$data_version = get_option( 'wcsdm_data_version_' . $this->get_instance_id(), null );
		}

		return $data_version;
	}

	/**
	 * Get the destination location for distance calculation.
	 *
	 * Constructs a Wcsdm_Location object from the package's destination address array.
	 * This location is used as the endpoint for distance calculations.
	 *
	 * Developers can modify the destination via the 'wcsdm_calculate_distance_destination' filter.
	 *
	 * @since 3.0
	 *
	 * @param array $package The WooCommerce shipping package containing destination information.
	 *
	 * @return Wcsdm_Location The destination location object.
	 */
	private function get_calculate_distance_destination( $package ):?Wcsdm_Location {
		$pre = apply_filters(
			'wcsdm_calculate_distance_destination_pre',
			null,
			$package,
			$this
		);

		if ( $pre instanceof Wcsdm_Location ) {
			return $pre;
		}

		$include_fields  = wcsdm_include_address_fields();
		$destination     = array();
		$filled_fields   = array();
		$empty_fields    = array();
		$required_fields = array();

		foreach ( $include_fields as $field ) {
			$value = $package['destination'][ $field ] ?? '';

			if ( '' !== $value ) {
				$filled_fields[] = $field;
			}

			$destination[ $field ]     = $value;
			$required_fields[ $field ] = 'yes' === $this->get_option( 'checkout_fields_required_' . $field );
		}

		// If only country and state are filled, we cannot calculate a meaningful distance.
		// Return null to indicate insufficient address data.
		// Skip the log here as by default WooCommerce auto fills these fields during checkout.
		if ( 2 === count( $filled_fields ) && in_array( 'country', $filled_fields, true ) && in_array( 'state', $filled_fields, true ) ) {
			return null;
		}

		// During shipping calculator or cart page, address_1 and address_2 are not required.
		// Override required fields accordingly.
		if ( wcsdm_is_calc_shipping() || is_cart() ) {
			if ( isset( $required_fields['address_1'] ) ) {
				$required_fields['address_1'] = false;
			}

			if ( isset( $required_fields['address_2'] ) ) {
				$required_fields['address_2'] = false;
			}
		}

		foreach ( $required_fields as $field => $is_required ) {
			if ( $is_required && wcsdm_is_empty_string( $destination[ $field ] ?? '' ) ) {
				$empty_fields[] = $field;
			}
		}

		if ( ! empty( $empty_fields ) ) {
			$this->maybe_write_log(
				'error',
				sprintf(
					// translators: %s: comma-separated list of field names.
					__( 'Required destination address fields "%s" are missing for distance calculation', 'wcsdm' ),
					implode( ', ', $empty_fields )
				),
				array(
					'package' => $package,
				)
			);

			return null;
		}

		$calculate_distance_destination = Wcsdm_Location::from_address_array( $destination );

		return apply_filters(
			'wcsdm_calculate_distance_destination',
			$calculate_distance_destination,
			$package,
			$this
		);
	}

	/**
	 * Get the origin location for distance calculation.
	 *
	 * Constructs a Wcsdm_Location object from the configured store coordinates.
	 * This location is used as the starting point for distance calculations.
	 *
	 * Developers can modify the origin via the 'wcsdm_calculate_distance_origin' filter.
	 *
	 * @since 3.0
	 *
	 * @param array $package The WooCommerce shipping package (for filter context).
	 *
	 * @return Wcsdm_Location The origin location object.
	 */
	private function get_calculate_distance_origin( $package ):?Wcsdm_Location {
		$origin_lat = $this->get_option( 'origin_lat' );

		if ( ! wcsdm_validate_latitude( $origin_lat ) ) {
			$this->maybe_write_log(
				'error',
				__( 'Invalid origin latitude for distance calculation', 'wcsdm' ),
				array(
					'package' => $package,
				)
			);

			return null;
		}

		$origin_lng = $this->get_option( 'origin_lng' );

		if ( ! wcsdm_validate_longitude( $origin_lng ) ) {
			$this->maybe_write_log(
				'error',
				__( 'Invalid origin longitude for distance calculation', 'wcsdm' ),
				array(
					'package' => $package,
				)
			);

			return null;
		}

		$calculate_distance_origin = Wcsdm_Location::from_coordinates(
			(float) $origin_lat,
			(float) $origin_lng
		);

		return apply_filters(
			'wcsdm_calculate_distance_origin',
			$calculate_distance_origin,
			$this,
			$package
		);
	}

	/**
	 * Calculate shipping rates for the given package.
	 *
	 * This is the main method called by WooCommerce to calculate shipping costs.
	 * It performs distance calculation using the configured API provider and adds
	 * the calculated rate to WooCommerce's available shipping methods.
	 *
	 * Process flow:
	 * 1. Get the API provider instance
	 * 2. Build destination and origin location objects
	 * 3. Call the API to calculate distance
	 * 4. Calculate shipping cost based on distance and rate configuration
	 * 5. Add the rate to WooCommerce
	 *
	 * If no provider is configured, falls back to legacy shipping calculation method.
	 * All API calls and calculations are wrapped in try-catch to prevent checkout errors.
	 *
	 * @since 3.0
	 *
	 * @param array $package Optional. The WooCommerce shipping package. Default array().
	 *
	 * @return void Adds rates to WooCommerce via add_rate() or logs errors.
	 */
	public function calculate_shipping( $package = array() ) {
		$data_version = $this->get_data_version();

		// Bail early when no data version is found.
		// It is likely the instance is not properly set up yet.
		if ( ! $data_version ) {
			return;
		}

		// Handle legacy shipping calculation for instances with data version < 3.0.0.0.
		if ( version_compare( $data_version, '3.0.0.', '<' ) ) {
			// Wrap API calls and rate calculations in try-catch to gracefully handle:
			// 1. Network errors and API failures when making distance calculation requests.
			// 2. Invalid response data that could cause runtime errors.
			// 3. Any other exceptions that may occur during rate calculation.
			// This ensures shipping calculation can fail gracefully without breaking checkout.
			try {
				$legacy = new Wcsdm_Legacy_Shipping_Method( $this->instance_id );

				$legacy_calculation = $legacy->calculate_shipping( $package );

				if ( is_wp_error( $legacy_calculation ) ) {
					$this->maybe_write_log(
						'error',
						sprintf(
							// translators: %1$s: data version, %2$s: error message.
							__( 'Legacy shipping calculation error with data version %1$s: %2$s', 'wcsdm' ),
							$data_version,
							$legacy_calculation->get_error_message()
						),
						array(
							'package' => $package,
						)
					);

					return;
				}

				$rate = array(
					'id'        => $this->get_rate_id(),
					'cost'      => $legacy_calculation['cost'],
					'label'     => $legacy_calculation['label'],
					'package'   => $package,
					'meta_data' => $legacy_calculation['meta_data'] ?? array(),
				);

				$this->maybe_write_log(
					'info',
					// translators: %1$s: data version.
					sprintf( __( 'Legacy shipping calculation result with data version %1$s', 'wcsdm' ), $data_version ),
					$rate
				);

				$this->add_rate( $rate );
			} catch ( \Throwable $th ) {
				$this->maybe_write_log(
					'error',
					sprintf(
							// translators: %1$s: data version, %2$s: error message.
						__( 'Legacy shipping calculation error with data version %1$s: %2$s', 'wcsdm' ),
						$data_version,
						$th->getMessage()
					),
					array(
						'package' => $package,
					)
				);
			}

			return;
		}

		$provider = $this->get_selected_provider();

		// If provider is not available, do not proceed with distance calculation.
		// It is likely the API provider is not configured yet.
		if ( ! $provider ) {
			return;
		}

		$calculate_distance_destination = $this->get_calculate_distance_destination( $package );

		if ( ! $calculate_distance_destination ) {
			return;
		}

		$calculate_distance_origin = $this->get_calculate_distance_origin( $package );

		if ( ! $calculate_distance_origin ) {
			return;
		}

		// Wrap API calls and rate calculations in try-catch to gracefully handle:
		// 1. Network errors and API failures when making distance calculation requests.
		// 2. Invalid response data that could cause runtime errors.
		// 3. Any other exceptions that may occur during rate calculation.
		// This ensures shipping calculation can fail gracefully without breaking checkout.
		try {
			/**
			 * Filters the distance calculation result before API call.
			 *
			 * This filter allows developers to bypass the default API-based distance calculation
			 * by providing a pre-calculated result. If a valid Wcsdm_Calculate_Distance_Result
			 * instance is returned, the API call will be skipped.
			 *
			 * @since 3.0
			 *
			 * @param Wcsdm_Calculate_Distance_Result|null $result      Pre-calculated distance result or null to proceed with API call.
			 * @param Wcsdm_Location                       $destination The destination location for distance calculation.
			 * @param Wcsdm_Location                       $origin      The origin location for distance calculation.
			 * @param Wcsdm_Shipping_Method                $instance    The shipping method instance.
			 */
			$result_pre = apply_filters(
				'wcsdm_calculate_distance_pre',
				null,
				$calculate_distance_destination,
				$calculate_distance_origin,
				$this
			);

			// If no pre-calculated result is provided, use the cache or proceed with API call.
			if ( $result_pre instanceof Wcsdm_Calculate_Distance_Result ) {
				$result = $result_pre;
			} else {
				$cache_key = $this->get_distance_cache_key( $provider, $calculate_distance_destination, $calculate_distance_origin );
				$result    = $cache_key ? $this->get_cached_distance_result( $cache_key ) : null;

				if ( ! $result ) {
					$result = $provider->calculate_distance(
						$calculate_distance_destination,
						$calculate_distance_origin,
						$this,
					);

					do_action(
						'wcsdm_calculate_distance_post',
						$result,
						$calculate_distance_destination,
						$calculate_distance_origin,
						$this
					);

					if ( $cache_key ) {
						$this->set_cached_distance_result( $cache_key, $result );
					}
				}
			}

			if ( $result->is_error() ) {
				$this->maybe_write_log(
					'error',
					'API Error: ' . $result->get_error(),
					$result->get_dispatcher()->to_array()
				);
				return;
			}

			$distance = $result->get_distance();

			if ( 'yes' === $this->get_option( 'round_up_distance' ) ) {
				$distance->set_ceiling( true );
			}

			$rate_row_matched = $this->get_rate_row_match_rules( $distance, $package );

			if ( ! $rate_row_matched ) {
				$this->maybe_write_log(
					'info',
					'No rate row matched for the calculated distance.',
					array(
						'distance'    => $distance->in_unit( $this->get_option( 'distance_unit', 'km' ) ),
						'table_rates' => $this->get_option( 'table_rates', array() ),
						'package'     => $package,
					)
				);
				return;
			}

			$distance_unit = $this->get_option( 'distance_unit', 'km' );

			// Keep the order line item meta small and hidden: the underscore prefix hides
			// it from the order screen and emails. The full API exchange goes to the log.
			$meta_data = array(
				'_wcsdm_distance'      => $distance->in_unit( $distance_unit ),
				'_wcsdm_distance_unit' => $distance_unit,
				'_wcsdm_api_provider'  => $provider->get_slug(),
			);

			/**
			 * Filters the meta data saved with the shipping rate and copied to the order.
			 *
			 * @since 3.2.0
			 *
			 * @param array                           $meta_data Rate meta data.
			 * @param Wcsdm_Distance                  $distance  The calculated distance.
			 * @param Wcsdm_Calculate_Distance_Result $result    The distance calculation result.
			 * @param Wcsdm_Shipping_Method           $instance  The shipping method instance.
			 */
			$meta_data = apply_filters( 'wcsdm_rate_meta_data', $meta_data, $distance, $result, $this );

			$rate = array(
				'id'        => $this->get_rate_id(),
				'cost'      => $this->get_rate_cost_by_rate_row( $rate_row_matched, $distance, $package ),
				'label'     => $this->get_rate_label_by_rate_row( $rate_row_matched, $distance ),
				'package'   => $package,
				'meta_data' => $meta_data,
			);

			// Successful calculations happen on every cart update, so only log them
			// while WooCommerce shipping debug mode is on.
			if ( 'yes' === get_option( 'woocommerce_shipping_debug_mode', 'no' ) ) {
				$this->maybe_write_log(
					'debug',
					'Shipping rate calculated.',
					array(
						'rate' => array_diff_key( $rate, array( 'package' => true ) ),
						'api'  => $result->get_dispatcher()->to_array(),
					)
				);
			}

			$this->add_rate( $rate );
		} catch ( \Throwable $th ) {
			$this->maybe_write_log(
				'error',
				$th->getMessage(),
				array(
					'package' => $package,
				)
			);
		}
	}

	/**
	 * Get how long a calculated distance is cached, in seconds.
	 *
	 * Reads the 'distance_cache_ttl' setting (hours). Zero disables the cache.
	 *
	 * @since 3.2.0
	 *
	 * @return int Cache lifetime in seconds, 0 when caching is disabled.
	 */
	public function get_distance_cache_ttl():int {
		$hours = $this->get_option( 'distance_cache_ttl', '0' );
		$ttl   = is_numeric( $hours ) ? (int) round( (float) $hours * HOUR_IN_SECONDS ) : 0;

		/**
		 * Filters the distance cache lifetime in seconds. Return 0 to disable the cache.
		 *
		 * @since 3.2.0
		 *
		 * @param int                   $ttl      Cache lifetime in seconds.
		 * @param Wcsdm_Shipping_Method $instance The shipping method instance.
		 */
		return max( 0, (int) apply_filters( 'wcsdm_distance_cache_ttl', $ttl, $this ) );
	}

	/**
	 * Build the cache key for a distance calculation.
	 *
	 * The key covers everything that changes the result: the provider, its settings
	 * for this instance (travel mode, avoid options, API key), the origin and the
	 * destination. Changing any of them makes a new key, so stale entries are never read.
	 *
	 * @since 3.2.0
	 *
	 * @param Wcsdm_API_Provider_Base $provider    The selected API provider.
	 * @param Wcsdm_Location          $destination The destination location.
	 * @param Wcsdm_Location          $origin      The origin location.
	 *
	 * @return string|null The transient name, or null when caching is disabled.
	 */
	private function get_distance_cache_key( Wcsdm_API_Provider_Base $provider, Wcsdm_Location $destination, Wcsdm_Location $origin ):?string {
		if ( ! $this->get_distance_cache_ttl() ) {
			return null;
		}

		$provider_settings = array();

		foreach ( array_keys( $provider->get_settings_fields( 'calculation' ) ) as $key ) {
			$field_key                       = $provider->get_field_key( $key );
			$provider_settings[ $field_key ] = $this->get_option( $field_key );
		}

		$parts = array(
			'provider'    => $provider->get_slug(),
			'settings'    => $provider_settings,
			'origin'      => $origin->to_array(),
			'destination' => $destination->to_array(),
		);

		// Addresses typed with different case or spacing are the same place.
		$hash_source = strtolower( preg_replace( '/\s+/', ' ', (string) wp_json_encode( $parts ) ) );

		return 'wcsdm_distance_' . md5( $hash_source );
	}

	/**
	 * Read a cached distance result.
	 *
	 * @since 3.2.0
	 *
	 * @param string $cache_key The transient name.
	 *
	 * @return Wcsdm_Calculate_Distance_Result|null The cached result, or null on a miss.
	 */
	private function get_cached_distance_result( string $cache_key ):?Wcsdm_Calculate_Distance_Result {
		$cached = get_transient( $cache_key );

		if ( ! is_array( $cached ) || empty( $cached['distance'] ) || empty( $cached['request'] ) ) {
			return null;
		}

		try {
			$dispatcher = Wcsdm_Request_Dispatcher::from_array(
				array(
					'request'  => $cached['request'],
					'response' => array(
						'code'      => 200,
						'headers'   => array( 'x-wcsdm-cache' => 'hit' ),
						'body'      => '',
						'body_json' => null,
					),
				)
			);

			return Wcsdm_Calculate_Distance_Result::distance( Wcsdm_Distance::from_array( $cached['distance'] ), $dispatcher );
		} catch ( \Throwable $th ) {
			delete_transient( $cache_key );

			return null;
		}
	}

	/**
	 * Cache a successful distance result.
	 *
	 * Only the distance and the masked request are stored, not the response body.
	 * Errors are never cached.
	 *
	 * @since 3.2.0
	 *
	 * @param string                          $cache_key The transient name.
	 * @param Wcsdm_Calculate_Distance_Result $result    The distance result.
	 *
	 * @return void
	 */
	private function set_cached_distance_result( string $cache_key, Wcsdm_Calculate_Distance_Result $result ):void {
		if ( $result->is_error() ) {
			return;
		}

		$dispatcher = $result->get_dispatcher()->to_array();

		set_transient(
			$cache_key,
			array(
				'distance' => $result->get_distance()->to_array(),
				'request'  => $dispatcher['request'],
			),
			$this->get_distance_cache_ttl()
		);
	}

	/**
	 * Hide WooCommerce success notice on validation errors.
	 *
	 * When shipping method settings fail validation, WooCommerce still displays
	 * a success notice which is misleading. This method outputs CSS to hide that
	 * notice, ensuring only error messages are visible to the admin.
	 *
	 * Called via admin_footer action hook when validation errors are present.
	 *
	 * @since 3.0
	 * @return void
	 */
	public static function hide_success_notice() {
		?>
		<style>
			.updated.inline {
				display: none;
			}
		</style>
		<?php
	}

	/**
	 * Check if logging is enabled.
	 *
	 * Checks the shipping method settings to determine if logging is enabled.
	 * The result can be filtered via 'wcsdm_log_enabled'.
	 *
	 * @since 3.0
	 *
	 * @return bool True if logging is enabled, false otherwise.
	 */
	public function is_log_enabled():bool {
		/**
		 * Filters whether to write log entries for this shipping method instance.
		 *
		 * This filter allows developers to conditionally enable or disable logging
		 * based on custom criteria, overriding the shipping method's enable_log setting.
		 *
		 * @since 3.0
		 *
		 * @param bool                  $log_enabled Whether to write the log entry. Default is based on enable_log option.
		 * @param WCSDM_Shipping_Method $instance    The shipping method instance.
		 */
		$log_enabled = apply_filters(
			'wcsdm_log_enabled',
			'yes' === $this->get_option( 'enable_log', 'yes' ),
			$this
		);

		return $log_enabled;
	}

	/**
	 * Conditionally write a log message using WooCommerce's logging system.
	 *
	 * This method provides intelligent logging that respects both global and instance-level
	 * debug settings. It only writes log entries when either WooCommerce shipping debug mode
	 * is enabled globally OR when logging is specifically enabled for this shipping method
	 * instance via the 'enable_log' instance option. This dual-level approach prevents
	 * excessive logging in production environments while allowing targeted debugging when needed.
	 *
	 * The method integrates with WooCommerce's built-in PSR-3 compatible logging system,
	 * which provides standardized log levels (emergency, alert, critical, error, warning,
	 * notice, info, debug) and supports context-based message interpolation.
	 *
	 * Log files are stored in the WooCommerce logs directory (typically wp-content/uploads/wc-logs/)
	 * and can be viewed and managed through the WooCommerce admin panel under
	 * WooCommerce > Status > Logs. Each log entry includes a timestamp and can include
	 * additional context data for debugging purposes.
	 *
	 * Usage example:
	 * ```php
	 * $this->maybe_write_log( 'info', 'Distance calculated: {distance} km', array( 'distance' => 15.5 ) );
	 * $this->maybe_write_log( 'error', 'API request failed: {error}', array( 'error' => $error_message ) );
	 * ```
	 *
	 * @since 3.0
	 * @param  string      $level   The PSR-3 log level. Accepted values: 'emergency', 'alert',
	 *                              'critical', 'error', 'warning', 'notice', 'info', or 'debug'.
	 * @param  string      $message The message to log. Can include placeholders in {braces} that
	 *                              will be replaced with corresponding values from $data array.
	 * @param  array       $data    Optional. Associative array of additional context data to include with the log entry.
	 * @param  string|null $group Optional. Log group name for categorizing log entries. Default null.
	 * @return void
	 */
	public function maybe_write_log( string $level, string $message, array $data = array(), ?string $group = null ):void {
		if ( ! $this->is_log_enabled() ) {
			return;
		}

		$source = $this->id . '-' . $this->get_instance_id();

		if ( $group ) {
			$source = $group . '-' . $source;
		}

		$context = array(
			'source' => $source,
			'data'   => $data,
		);

		switch ( $level ) {
			case 'error':
				// Write the log entry using WooCommerce's logger.
				wc_get_logger()->error(
					$message,
					$context
				);
				break;

			case 'info':
				// Write the log entry using WooCommerce's logger.
				wc_get_logger()->info(
					$message,
					$context
				);
				break;

			default:
				// Write the log entry using WooCommerce's logger.
				wc_get_logger()->log(
					$level,
					$message,
					$context
				);
				break;
		}
	}
}
