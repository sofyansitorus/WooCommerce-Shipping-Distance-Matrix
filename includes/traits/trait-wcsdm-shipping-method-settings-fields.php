<?php
/**
 * Settings fields trait for the WooReer shipping method
 *
 * Builds the admin settings fields for Wcsdm_Shipping_Method: the fields group factory,
 * the instance form fields, the rate (table row) fields, and the fields group
 * definitions (general, API provider, store location, checkout fields, total cost,
 * table rates, shipping rules, rates and per shipping class rates).
 *
 * The shipping rule checks themselves are declared here as rule_callback closures
 * in the shipping rules fields group.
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
 * Settings fields trait.
 *
 * Used only by Wcsdm_Shipping_Method. Methods read and write that class's
 * properties and WC_Shipping_Method API through $this.
 *
 * @since 3.2.0
 */
trait Wcsdm_Shipping_Method_Settings_Fields {
	/**
	 * Initialize the fields group factory and register all field groups.
	 *
	 * Creates a new fields group factory instance and registers all available field groups:
	 * - General settings group
	 * - API provider settings group
	 * - Store location settings group
	 * - Total cost calculation settings group
	 * - Table rates settings group
	 * - Rates per distance unit settings group
	 * - Shipping rules settings group
	 *
	 * @since 3.0
	 *
	 * @return void
	 */
	public function init_fields_group_factory() {
		$this->fields_group_factory = new Wcsdm_Fields_Group_Factory();

		$this->fields_group_factory->add( $this->get_fields_group_general() );
		$this->fields_group_factory->add( $this->get_fields_group_api_provider() );
		$this->fields_group_factory->add( $this->get_fields_group_store_location() );
		$this->fields_group_factory->add( $this->get_fields_group_checkout_fields() );
		$this->fields_group_factory->add( $this->get_fields_group_total_cost() );
		$this->fields_group_factory->add( $this->get_fields_group_table_rates() );
		$this->fields_group_factory->add( $this->get_fields_group_rates() );
		$this->fields_group_factory->add( $this->get_fields_group_per_shipping_class_rates() );
		$this->fields_group_factory->add( $this->get_fields_group_shipping_rules() );
	}

	/**
	 * Initialize form fields for the shipping method settings.
	 *
	 * Builds the complete array of form fields that appear in the admin settings interface.
	 * Retrieves fields from multiple field groups and flattens them into a single array
	 * that WooCommerce can render.
	 *
	 * The method:
	 * 1. Gets specified field groups from the factory
	 * 2. Extracts all fields from each group
	 * 3. Converts field objects to settings arrays
	 * 4. Applies the 'wcsdm_form_fields' filter for customization
	 * 5. Stores result in instance_form_fields property
	 *
	 * Field groups included:
	 * - General settings (tax status, logging, etc.)
	 * - API provider configuration
	 * - Store location (origin coordinates)
	 * - Total cost calculation settings
	 * - Table rates management
	 *
	 * Developers can modify fields using the 'wcsdm_form_fields' filter hook.
	 *
	 * Example:
	 * ```php
	 * add_filter( 'wcsdm_form_fields', 'my_custom_fields', 10, 2 );
	 * function my_custom_fields( $fields, $instance_id ) {
	 *     $fields['my_field'] = array( 'type' => 'text', 'title' => 'My Field' );
	 *     return $fields;
	 * }
	 * ```
	 *
	 * @since 3.0
	 * @return void
	 */
	public function init_form_fields() {
		// Get the field groups that should be included in the main settings form.
		// These groups contain all the settings that appear in the admin interface.
		$fields_group = $this->fields_group_factory->get_items(
			array(
				'fields_group_general',
				'fields_group_api_provider',
				'fields_group_store_location',
				'fields_group_checkout_fields',
				'fields_group_total_cost',
				'fields_group_table_rates',
			)
		);

		// Flatten the field groups into a single associative array.
		// This converts field objects to arrays that WooCommerce can render.
		$form_fields = array_reduce(
			$fields_group,
			function( $carry, $group ) {
				if ( $group instanceof Wcsdm_Fields_Group ) {
					foreach ( $group->get_fields() as $key => $field ) {
						if ( $field instanceof Wcsdm_Setting_Field ) {
							// Extract the field settings array from the field object.
							$carry[ $key ] = $field->get_settings();
						}
					}
				}

				return $carry;
			},
			array()
		);

		/**
		 * Filter the form fields before they are stored.
		 *
		 * Allows developers to modify, add, or remove form fields dynamically.
		 * This is useful for extending WooReer with custom settings.
		 *
		 * @since 3.0
		 *
		 * @param array $form_fields  The array of form field configurations.
		 * @param int   $instance_id  The shipping method instance ID.
		 *
		 * @return array Modified form fields array.
		 *
		 * Example usage:
		 * ```php
		 * add_filter( 'wcsdm_form_fields', 'my_wcsdm_form_fields', 10, 2 );
		 *
		 * function my_wcsdm_form_fields( $form_fields, $instance_id ) {
		 *     // Add a custom field
		 *     $form_fields['custom_field'] = array(
		 *         'title'       => __( 'Custom Field', 'text-domain' ),
		 *         'type'        => 'text',
		 *         'description' => __( 'Enter custom value', 'text-domain' ),
		 *         'default'     => '',
		 *     );
		 *     return $form_fields;
		 * }
		 * ```
		 */
		$this->instance_form_fields = apply_filters( 'wcsdm_form_fields', $form_fields, $this->get_instance_id() );
	}

	/**
	 * Initialize rate fields configuration.
	 *
	 * This method sets up all rate-related fields by merging field groups and organizing them
	 * into different contexts (advanced, dummy, hidden). Rate fields are used in the shipping
	 * rate table and allow for configurable settings per rate row.
	 *
	 * The rate fields are organized into three contexts:
	 * - advanced: Fields shown in the advanced rate editor modal
	 * - dummy: Fields displayed in the rate table display
	 * - hidden: Fields stored as hidden values in the form
	 *
	 * Developers can modify the rate fields via the 'wcsdm_rate_fields' filter hook.
	 *
	 * @since 3.0
	 *
	 * @return void
	 */
	public function init_rate_fields() {
		// Get the field groups that contain rate-related fields.
		// These groups include settings that can be configured per-rate in the table rates.
		$fields_group = $this->fields_group_factory->get_items(
			array(
				'fields_group_general',
				'fields_group_rates',
				'fields_group_per_shipping_class_rates',
				'fields_group_shipping_rules',
				'fields_group_total_cost',
			)
		);

		// Merge all fields from the selected field groups into a single array.
		// This creates a flat array of all available rate fields.
		$rate_fields_merged = array_reduce(
			$fields_group,
			function( $carry, $group ) {
				return array_merge( $carry, $group->get_fields() );
			},
			array()
		);

		// Initialize the rate fields array with three contexts.
		// Each context represents a different usage of the field in the rate table.
		$rate_fields = array(
			'advanced' => array(), // Fields shown in the advanced rate editor modal.
			'dummy'    => array(), // Fields displayed in the rate table (read-only view).
			'hidden'   => array(), // Fields stored as hidden inputs for data persistence.
		);

		// Process each field and organize it into the appropriate contexts.
		foreach ( $rate_fields_merged as $key => $field ) {
			if ( ! $field instanceof Wcsdm_Setting_Field ) {
				continue;
			}

			// Add field to 'advanced' context if it should appear in the rate editor modal.
			if ( $field->is_rate_field( 'advanced' ) ) {
				$rate_fields['advanced'][ $key ] = $field->get_rate_field_settings( 'advanced' );
			}

			// Add field to 'dummy' context if it should display in the rate table.
			if ( $field->is_rate_field( 'dummy' ) ) {
				$rate_fields['dummy'][ $key ] = $field->get_rate_field_settings( 'dummy' );
			}

			// Add field to 'hidden' context if it should be stored as a hidden field.
			if ( $field->is_rate_field( 'hidden' ) ) {
				$rate_fields['hidden'][ $key ] = $field->get_rate_field_settings( 'hidden' );
			}
		}

		/**
		 * Filter the rate fields configuration.
		 *
		 * Allows developers to modify, add, or remove rate fields for the table rates interface.
		 * This is useful for extending WooReer with custom rate-specific settings.
		 *
		 * @since 3.0
		 *
		 * @param array $rate_fields  Array of rate fields organized by context (advanced, dummy, hidden).
		 * @param int   $instance_id  The shipping method instance ID.
		 *
		 * @return array Modified rate fields array.
		 */
		$this->instance_rate_fields = apply_filters( 'wcsdm_rate_fields', $rate_fields, $this->get_instance_id() );
	}

	/**
	 * Get rate fields by context.
	 *
	 * Returns rate fields filtered by context. Available contexts are:
	 * - 'advanced': Fields shown in the advanced rate editor modal
	 * - 'dummy': Fields displayed in the rate table display
	 * - 'hidden': Fields stored as hidden values in the form
	 *
	 * @since 3.0
	 *
	 * @param string $context The context filter for rate fields (advanced, dummy, or hidden).
	 *
	 * @return array Array of rate fields for the specified context, or empty array if context doesn't exist.
	 */
	public function get_rates_fields( $context ) {
		if ( isset( $this->instance_rate_fields[ $context ] ) ) {
			return $this->instance_rate_fields[ $context ];
		}

		return array();
	}

	/**
	 * Get or create the general settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group containing general plugin settings:
	 * - Tax status
	 * - Enable log
	 * - Round up distance
	 * - Show distance info
	 * - Shipping label
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The general settings fields group instance.
	 */
	public function get_fields_group_general():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_general ) ) {
			return $this->fields_group_general;
		}

		$this->fields_group_general = new Wcsdm_Fields_Group(
			'fields_group_general',
			array(
				// Field settings.
				'type'       => 'tab_title',
				'title'      => __( 'General', 'wcsdm' ),
				'tab_title'  => __( 'General', 'wcsdm' ),

				// Rate field settings.
				'rate_field' => array(
					'advanced' => true,
				),
			)
		);

		$fields = array(
			'tax_status'        => array(
				// Field settings.
				'type'        => 'select',
				'title'       => __( 'Tax Status', 'wcsdm' ),
				'description' => __( 'Choose whether this shipping method is taxable.', 'wcsdm' ),
				'default'     => 'taxable',
				'options'     => array(
					'taxable' => __( 'Taxable', 'wcsdm' ),
					'none'    => __( 'None', 'wcsdm' ),
				),
			),
			'enable_log'        => array(
				// Field settings.
				'type'        => 'checkbox',
				'title'       => __( 'Logging', 'wcsdm' ),
				'description' => __( 'Record API errors and shipping calculation details. Logs may include customer addresses. <a href="admin.php?page=wc-status&tab=logs" target="_blank">View WooCommerce logs</a>.', 'wcsdm' ),
				'label'       => __( 'Enable logging', 'wcsdm' ),
				'default'     => 'yes',
			),
			'distance_unit'     => array(
				'title'       => __( 'Distance Unit', 'wcsdm' ),
				'description' => __( 'Choose kilometers or miles for distance limits, rates and displayed distances.', 'wcsdm' ),
				'type'        => 'select',
				'default'     => 'km',
				'options'     => array(
					'km' => __( 'Kilometers', 'wcsdm' ),
					'mi' => __( 'Miles', 'wcsdm' ),
				),
			),
			'round_up_distance' => array(
				// Field settings.
				'type'        => 'checkbox',
				'title'       => __( 'Rounding', 'wcsdm' ),
				'description' => __( 'Round up before matching rates and calculating charges. For example, 3.1 km becomes 4 km.', 'wcsdm' ),
				'label'       => __( 'Round up to a whole unit', 'wcsdm' ),
			),
			'show_distance'     => array(
				// Field settings.
				'type'        => 'checkbox',
				'title'       => __( 'Distance Display', 'wcsdm' ),
				'description' => __( 'Customers see the calculated distance alongside the shipping method name at checkout.', 'wcsdm' ),
				'label'       => __( 'Show distance in the shipping label', 'wcsdm' ),
			),
			'title'             => array(
				// Field settings.
				'type'        => 'text',
				'title'       => __( 'Shipping Label', 'wcsdm' ),
				'description' => __( 'Enter the shipping method name customers see at checkout.', 'wcsdm' ),
				'default'     => $this->method_title,

				// Rate field settings.
				'rate_field'  => array(
					'hidden'   => array(
						'default' => '',
					),
					'advanced' => array(
						'description' => __( 'Leave blank to use the shipping method’s label.', 'wcsdm' ),
						'placeholder' => __( 'Inherit', 'wcsdm' ),
						'default'     => '',
					),
				),
			),
		);

		foreach ( $fields as $key => $field ) {
			$this->fields_group_general->add_field( $field, $key );
		}

		return $this->fields_group_general;
	}

	/**
	 * Get or create the API provider settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group containing API provider configuration:
	 * - API provider selection dropdown
	 * - Provider-specific settings fields (API keys, options, etc.)
	 *
	 * Dynamically generates fields based on registered providers and their requirements.
	 * Provider-specific fields are shown/hidden via JavaScript based on the selected provider.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The API provider settings fields group instance.
	 */
	public function get_fields_group_api_provider():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_api_provider ) ) {
			return $this->fields_group_api_provider;
		}

		$this->fields_group_api_provider = new Wcsdm_Fields_Group(
			'fields_group_api_provider',
			array(
				// Field settings.
				'type'      => 'tab_title',
				'title'     => __( 'Distance API', 'wcsdm' ),

				// Cutom settings.
				'tab_title' => __( 'Distance API', 'wcsdm' ),
			)
		);

		$fields = array(
			'api_provider' => array(
				// Field settings.
				'title'       => __( 'API Provider', 'wcsdm' ),
				'type'        => 'select',
				'description' => __( 'Choose the service that calculates routes from your store to customers.', 'wcsdm' ),
				'options'     => array(
					'' => __( 'Select API Provider', 'wcsdm' ),
				),

				// Cutom settings.
				'is_required' => true,
			),
		);

		$providers = $this->providers->get_all_providers();

		foreach ( $providers as $provider ) {
			$provider_slug            = $provider->get_slug();
			$provider_name            = $provider->get_name();
			$provider_settings_fields = $provider->get_settings_fields( 'settings' );

			if ( ! isset( $fields['api_provider']['options'][ $provider_slug ] ) ) {
				$fields['api_provider']['options'][ $provider_slug ] = $provider_name;
			}

			foreach ( $provider_settings_fields as $field_key => $field ) {
				$field_key = $provider->get_field_key( $field_key );

				if ( ! empty( $field['documentation'] ) ) {
					// translators: 1: API provider name, 2: setting title.
					$link_text            = sprintf( __( '%1$s documentation for %2$s', 'wcsdm' ), $provider_name, $field['title'] ?? $field_key );
					$field['description'] = trim( esc_html( $field['description'] ?? '' ) . ' <a href="' . esc_url( $field['documentation'] ) . '" target="_blank">' . esc_html( $link_text ) . '</a>' );
				}

				if ( ! empty( $field['class'] ) ) {
					$field['class'] = $field['class'] . ' api-provider-field';
				} else {
					$field['class'] = 'api-provider-field';
				}

				if ( isset( $field['custom_attributes'] ) ) {
					$field['custom_attributes'] = array_merge(
						$field['custom_attributes'],
						array(
							'data-api-provider' => $provider_slug,
						)
					);
				} else {
					$field['custom_attributes'] = array(
						'data-api-provider' => $provider_slug,
					);
				}

				$fields[ $field_key ] = array_merge(
					$field,
					array(
						'api_provider_field' => $provider_slug,
					)
				);
			}
		}

		foreach ( $fields as $key => $field ) {
			$this->fields_group_api_provider->add_field( $field, $key );
		}

		return $this->fields_group_api_provider;
	}

	/**
	 * Get or create the store location settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group for configuring the store's physical location:
	 * - Store latitude coordinate
	 * - Store longitude coordinate
	 *
	 * These coordinates serve as the origin point for all distance calculations.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The store location settings fields group instance.
	 */
	public function get_fields_group_store_location():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_store_location ) ) {
			return $this->fields_group_store_location;
		}

		$this->fields_group_store_location = new Wcsdm_Fields_Group(
			'fields_group_store_location',
			array(
				// Field settings.
				'type'        => 'tab_title',
				'title'       => __( 'Store Location', 'wcsdm' ),
				'description' => __( 'Routes start at these coordinates. Copy them from a map in decimal degrees.', 'wcsdm' ),

				// Custom settings.
				'tab_title'   => __( 'Store Location', 'wcsdm' ),
			)
		);

		$fields = array(
			'origin_lat' => array(
				// Field settings.
				'title'             => __( 'Latitude', 'wcsdm' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => 'any',
					'min'  => '-90',
					'max'  => '90',
				),
				'description'       => __( 'Enter a value from −90 to 90. Use a negative number for south.', 'wcsdm' ),
				'is_required'       => true,
			),
			'origin_lng' => array(
				// Field settings.
				'title'             => __( 'Longitude', 'wcsdm' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => 'any',
					'min'  => '-180',
					'max'  => '180',
				),
				'description'       => __( 'Enter a value from −180 to 180. Use a negative number for west.', 'wcsdm' ),
				'is_required'       => true,
			),
		);

		foreach ( $fields as $key => $field ) {
			$this->fields_group_store_location->add_field( $field, $key );
		}

		return $this->fields_group_store_location;
	}

		/**
		 * Get or create the checkout fields settings fields group.
		 *
		 * Creates and returns a Wcsdm_Fields_Group that controls which checkout
		 * address fields are required for distance calculation. The group is cached
		 * after first creation for performance.
		 *
		 * @since 3.0
		 *
		 * @return Wcsdm_Fields_Group The checkout fields settings fields group instance.
		 */
	public function get_fields_group_checkout_fields():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_checkout_fields ) ) {
			return $this->fields_group_checkout_fields;
		}

		$this->fields_group_checkout_fields = new Wcsdm_Fields_Group(
			'fields_group_checkout_fields',
			array(
				// Field settings.
				'type'        => 'tab_title',
				'title'       => __( 'Address Requirements', 'wcsdm' ),
				'description' => __( 'Select the address fields WooReer needs before it can quote shipping. These choices do not change WooCommerce checkout requirements. Cart estimates can skip both street lines. Country and state alone are insufficient.', 'wcsdm' ),

				// Custom settings.
				'tab_title'   => __( 'Address Requirements', 'wcsdm' ),
			)
		);

		$fields = array(
			'checkout_fields_required_address_1' => array(
				// Field settings.
				'title'   => __( 'Address Line 1', 'wcsdm' ),
				'type'    => 'checkbox',
				'label'   => __( 'Required', 'wcsdm' ),
				'default' => 'yes',
			),
			'checkout_fields_required_address_2' => array(
				// Field settings.
				'title'       => __( 'Address Line 2', 'wcsdm' ),
				'type'        => 'checkbox',
				'label'       => __( 'Required', 'wcsdm' ),
				'description' => __( 'If required, customers who leave this line blank may see no rate.', 'wcsdm' ),
				'default'     => 'no',
			),
			'checkout_fields_required_city'      => array(
				// Field settings.
				'title'   => __( 'City', 'wcsdm' ),
				'type'    => 'checkbox',
				'label'   => __( 'Required', 'wcsdm' ),
				'default' => 'yes',
			),
			'checkout_fields_required_state'     => array(
				// Field settings.
				'title'   => __( 'State / Province', 'wcsdm' ),
				'type'    => 'checkbox',
				'label'   => __( 'Required', 'wcsdm' ),
				'default' => 'no',
			),
			'checkout_fields_required_postcode'  => array(
				// Field settings.
				'title'   => __( 'Postcode / ZIP Code', 'wcsdm' ),
				'type'    => 'checkbox',
				'label'   => __( 'Required', 'wcsdm' ),
				'default' => 'yes',
			),
			'checkout_fields_required_country'   => array(
				// Field settings.
				'title'   => __( 'Country', 'wcsdm' ),
				'type'    => 'checkbox',
				'label'   => __( 'Required', 'wcsdm' ),
				'default' => 'yes',
			),
		);

		foreach ( $fields as $key => $field ) {
			$this->fields_group_checkout_fields->add_field( $field, $key );
		}

		return $this->fields_group_checkout_fields;
	}

	/**
	 * Get or create the total cost calculation settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group for configuring how shipping costs are calculated:
	 * - Total cost type (flat vs progressive calculation methods)
	 * - Minimum cost threshold
	 * - Maximum cost cap
	 * - Surcharge type and amount
	 * - Discount type and amount
	 *
	 * These settings affect how individual rate costs are aggregated and adjusted.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The total cost calculation settings fields group instance.
	 */
	public function get_fields_group_total_cost():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_total_cost ) ) {
			return $this->fields_group_total_cost;
		}

		$this->fields_group_total_cost = new Wcsdm_Fields_Group(
			'fields_group_total_cost',
			array(
				// Field settings.
				'type'        => 'tab_title',
				'title'       => __( 'Shipping Cost', 'wcsdm' ),
				'tab_title'   => __( 'Shipping Cost', 'wcsdm' ),
				'description' => __( 'WooReer combines distance charges, adds the surcharge, subtracts the discount, then applies the minimum and maximum charges.', 'wcsdm' ),

				// Rate field settings.
				'rate_field'  => array(
					'advanced' => true,
				),
			)
		);

		$total_cost_type_mapping = array(
			'flat__highest'                   => array(
				'label'       => __( 'Flat: Maximum', 'wcsdm' ),
				'description' => __( 'Use the highest shipping charge across shippable cart lines.', 'wcsdm' ),
			),
			'flat__average'                   => array(
				'label'       => __( 'Flat: Average', 'wcsdm' ),
				'description' => __( 'Average the shipping charges across shippable cart lines. Each line counts once, regardless of quantity.', 'wcsdm' ),
			),
			'flat__lowest'                    => array(
				'label'       => __( 'Flat: Minimum', 'wcsdm' ),
				'description' => __( 'Use the lowest shipping charge across shippable cart lines.', 'wcsdm' ),
			),
			'progressive__per_shipping_class' => array(
				'label'       => __( 'Progressive: Per Class', 'wcsdm' ),
				'description' => __( 'Add one charge per shipping class. Products without a class form one group.', 'wcsdm' ),
			),
			'progressive__per_product'        => array(
				'label'       => __( 'Progressive: Per Product', 'wcsdm' ),
				'description' => __( 'Add one charge per distinct product or variation ID.', 'wcsdm' ),
			),
			'progressive__per_piece'          => array(
				'label'       => __( 'Progressive: Per Piece', 'wcsdm' ),
				'description' => __( 'Multiply each line’s shipping charge by its quantity and add the results.', 'wcsdm' ),
			),
		);

		$total_cost_type_options      = array();
		$total_cost_type_descriptions = array();

		foreach ( $total_cost_type_mapping as $key => $item ) {
			$total_cost_type_options[ $key ] = $item['label'];
			$total_cost_type_descriptions[]  = '- <strong>' . $item['label'] . '</strong> - ' . $item['description'];
		}

		$fields = array(
			'total_cost_type' => array(
				// Field settings.
				'type'          => 'select',
				'title'         => __( 'Cost Calculation', 'wcsdm' ),
				'description'   => __( 'Choose how to combine shipping charges for items in the package.', 'wcsdm' ) . '<br />' . implode( '<br />', $total_cost_type_descriptions ),
				'default'       => 'flat__highest',
				'options'       => $total_cost_type_options,

				// Rate field settings.
				'is_persistent' => true,
				'rate_field'    => array(
					'dummy'    => array(
						'description' => __( 'How this rate combines item charges. Inherit uses the shipping method’s calculation.', 'wcsdm' ),
					),
					'hidden'   => array(
						'default' => 'inherit',
						'options' => array_merge( array( 'inherit' => __( 'Inherit', 'wcsdm' ) ), $total_cost_type_options ),
					),
					'advanced' => array(
						'default'     => 'inherit',
						'options'     => array_merge( array( 'inherit' => __( 'Inherit', 'wcsdm' ) ), $total_cost_type_options ),
						'description' => __( 'Choose how to combine charges for this rate. Inherit uses the shipping method’s calculation.', 'wcsdm' ),
					),
				),
			),
			'min_cost'        => array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Minimum Charge', 'wcsdm' ),
				'default'           => '',
				'description'       => __( 'Set a lower limit after adjustments. Enter 0 to disable it.', 'wcsdm' ),
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'rate_field'        => array(
					'hidden'   => true,
					'advanced' => array(
						'description' => __( 'Leave blank to use the shipping method’s minimum. Enter 0 to disable it for this rate.', 'wcsdm' ),
						'placeholder' => __( 'Inherit', 'wcsdm' ),
					),
				),

			),
			'max_cost'        => array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Maximum Charge', 'wcsdm' ),
				'description'       => __( 'Set an upper limit after adjustments. Enter 0 to disable it.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'rate_field'        => array(
					'hidden'   => true,
					'advanced' => array(
						'description' => __( 'Leave blank to use the shipping method’s maximum. Enter 0 to disable it for this rate.', 'wcsdm' ),
						'placeholder' => __( 'Inherit', 'wcsdm' ),
					),
				),
			),
			'surcharge_type'  => array(
				// Field settings.
				'type'        => 'select',
				'title'       => __( 'Surcharge Type', 'wcsdm' ),
				'description' => __( 'Choose a fixed amount or a percentage of the shipping cost before discounts.', 'wcsdm' ),
				'default'     => 'none',
				'options'     => array(
					'none'       => __( 'None', 'wcsdm' ),
					'fixed'      => __( 'Fixed', 'wcsdm' ),
					'percentage' => __( 'Percentage', 'wcsdm' ),
				),

				// Rate field settings.
				'rate_field'  => array(
					'hidden'   => array(
						'default' => 'inherit',
						'options' => array(
							'inherit'    => __( 'Inherit', 'wcsdm' ),
							'none'       => __( 'None', 'wcsdm' ),
							'fixed'      => __( 'Fixed', 'wcsdm' ),
							'percentage' => __( 'Percentage', 'wcsdm' ),
						),
					),
					'advanced' => array(
						'default'     => 'inherit',
						'options'     => array(
							'inherit'    => __( 'Inherit', 'wcsdm' ),
							'none'       => __( 'None', 'wcsdm' ),
							'fixed'      => __( 'Fixed', 'wcsdm' ),
							'percentage' => __( 'Percentage', 'wcsdm' ),
						),
						'description' => __( 'Inherit uses the shipping method’s surcharge type. None disables the surcharge.', 'wcsdm' ),
					),
				),
			),
			'surcharge'       => array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Surcharge Amount', 'wcsdm' ),
				'description'       => __( 'Enter a fixed amount or a percentage, such as 10 for 10%.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'rate_field'        => array(
					'hidden'   => true,
					'advanced' => array(
						'description' => __( 'Leave blank to use the shipping method’s surcharge amount, even if you change the type. Enter 0 for no surcharge.', 'wcsdm' ),
						'default'     => '',
						'placeholder' => __( 'Inherit', 'wcsdm' ),
					),
				),
			),
			'discount_type'   => array(
				// Field settings.
				'type'        => 'select',
				'title'       => __( 'Discount Type', 'wcsdm' ),
				'default'     => 'none',
				'description' => __( 'Choose a fixed amount or a percentage of the shipping cost including any surcharge.', 'wcsdm' ),
				'options'     => array(
					'none'       => __( 'None', 'wcsdm' ),
					'fixed'      => __( 'Fixed', 'wcsdm' ),
					'percentage' => __( 'Percentage', 'wcsdm' ),
				),

				// Rate field settings.
				'rate_field'  => array(
					'hidden'   => array(
						'default' => 'inherit',
						'options' => array(
							'inherit'    => __( 'Inherit', 'wcsdm' ),
							'none'       => __( 'None', 'wcsdm' ),
							'fixed'      => __( 'Fixed', 'wcsdm' ),
							'percentage' => __( 'Percentage', 'wcsdm' ),
						),

					),
					'advanced' => array(
						'default'     => 'inherit',
						'options'     => array(
							'inherit'    => __( 'Inherit', 'wcsdm' ),
							'none'       => __( 'None', 'wcsdm' ),
							'fixed'      => __( 'Fixed', 'wcsdm' ),
							'percentage' => __( 'Percentage', 'wcsdm' ),
						),
						'description' => __( 'Inherit uses the shipping method’s discount type. None disables the discount.', 'wcsdm' ),
					),
				),
			),
			'discount'        => array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Discount Amount', 'wcsdm' ),
				'description'       => __( 'Enter a fixed amount or a percentage, such as 10 for 10%.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'rate_field'        => array(
					'hidden'   => true,
					'advanced' => array(
						'description' => __( 'Leave blank to use the shipping method’s discount amount, even if you change the type. Enter 0 for no discount.', 'wcsdm' ),
						'placeholder' => __( 'Inherit', 'wcsdm' ),
					),
				),
			),
		);

		foreach ( $fields as $key => $field ) {
			$this->fields_group_total_cost->add_field( $field, $key );
		}

		return $this->fields_group_total_cost;
	}

	/**
	 * Get or create the table rates settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group containing the table rates configuration field.
	 * The table rates field displays an interactive table interface for managing multiple
	 * shipping rate rules based on distance and other conditions.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The table rates settings fields group instance.
	 */
	public function get_fields_group_table_rates():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_table_rates ) ) {
			return $this->fields_group_table_rates;
		}

		$this->fields_group_table_rates = new Wcsdm_Fields_Group(
			'fields_group_table_rates',
			array(
				'type'        => 'tab_title',
				'title'       => __( 'Table Rates', 'wcsdm' ),
				'tab_title'   => __( 'Table Rates', 'wcsdm' ),
				'description' => __( 'WooReer sorts rates by maximum distance and applies the first matching rate. Use the arrows to reorder rates with the same maximum distance.', 'wcsdm' ),
			)
		);

		$fields = array(
			'table_rates' => array(
				'type'  => 'table_rates',
				'title' => __( 'Table Rates', 'wcsdm' ),

			),
		);

		foreach ( $fields as $key => $field ) {
			$this->fields_group_table_rates->add_field( $field, $key );
		}

		return $this->fields_group_table_rates;
	}

	/**
	 * Get or create the shipping rules settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group for configuring shipping rate rules:
	 * - Maximum distance threshold
	 * - Minimum order amount requirement
	 * - Maximum order amount limit
	 * - Minimum order quantity
	 * - Maximum order quantity
	 *
	 * These fields define the conditions and pricing for individual shipping rates.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The shipping rules settings fields group instance.
	 */
	public function get_fields_group_shipping_rules():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_shipping_rules ) ) {
			return $this->fields_group_shipping_rules;
		}

		$this->fields_group_shipping_rules = new Wcsdm_Fields_Group(
			'fields_group_shipping_rules',
			array(
				'type'       => 'title',
				'title'      => __( 'Shipping Rules', 'wcsdm' ),

				// Rate field settings.
				'rate_field' => array(
					'advanced' => true,
				),
			)
		);

		$fields = array(
			'max_distance'       => array(
				// Field settings.
				'type'              => 'number',
				'title'             => __( 'Max Distance', 'wcsdm' ),
				'description'       => __( 'Required. Enter a whole number of at least 1 in the selected distance unit. Routes up to and including this distance qualify.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min'  => '1',
					'step' => '1',
				),

				// Rate field settings.
				'is_persistent'     => true,
				'is_required'       => true,
				'is_rule'           => true,
				'rule_callback'     => function( array $rate_row, array $package, Wcsdm_Distance $distance ):bool {
					$distance_in_unit = $distance->in_unit( $this->get_option( 'distance_unit', 'km' ) );
					$max_distance     = $rate_row['max_distance'] ?? 0;

					return $distance_in_unit <= $max_distance;
				},
				'rate_field'        => array(
					'hidden'   => true,
					'dummy'    => array(
						'description' => __( 'Longest eligible route in the selected unit. Includes the limit.', 'wcsdm' ),
					),
					'advanced' => true,
				),
			),
			'min_order_amount'   => array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Min Cart Subtotal', 'wcsdm' ),
				'description'       => __( 'The cart subtotal before coupons and tax must reach this amount. Leave blank or enter 0 for no minimum.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'is_rule'           => true,
				'rule_callback'     => function( array $rate_row ):bool {
					$min_order_amount = $rate_row['min_order_amount'] ?? 0;

					if ( $min_order_amount ) {
						return $min_order_amount <= WC()->cart->get_subtotal();
					}

					return true;
				},
				'rate_field'        => array(
					'hidden'   => true,
					'dummy'    => array(
						'description' => __( 'Lowest eligible cart subtotal before coupons and tax.', 'wcsdm' ),
					),
					'advanced' => true,
				),
			),
			'max_order_amount'   => array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Max Cart Subtotal', 'wcsdm' ),
				'description'       => __( 'The cart subtotal before coupons and tax must be at or below this amount. Leave blank or enter 0 for no maximum.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'is_rule'           => true,
				'rule_callback'     => function( array $rate_row ):bool {
					$max_order_amount = $rate_row['max_order_amount'] ?? 0;

					if ( (float) $max_order_amount > 0 ) {
						return $max_order_amount >= WC()->cart->get_subtotal();
					}

					return true;
				},
				'rate_field'        => array(
					'hidden'   => true,
					'dummy'    => array(
						'description' => __( 'Highest eligible cart subtotal before coupons and tax.', 'wcsdm' ),
					),
					'advanced' => true,
				),
			),
			'min_order_quantity' => array(
				// Field settings.
				'type'              => 'number',
				'title'             => __( 'Minimum Cart Quantity', 'wcsdm' ),
				'description'       => __( 'The whole cart must contain at least this many units. Leave blank or enter 0 for no minimum.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),

				// Rate field settings.
				'is_rule'           => true,
				'rule_callback'     => function( array $rate_row ):bool {
					$min_order_quantity = $rate_row['min_order_quantity'] ?? 0;

					if ( $min_order_quantity ) {
						return $min_order_quantity <= WC()->cart->get_cart_contents_count();
					}

					return true;
				},
				'rate_field'        => array(
					'hidden'   => true,
					'advanced' => true,
				),
			),
			'max_order_quantity' => array(
				// Field settings.
				'type'              => 'number',
				'title'             => __( 'Maximum Cart Quantity', 'wcsdm' ),
				'description'       => __( 'The whole cart may contain at most this many units. Leave blank or enter 0 for no maximum.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),

				// Rate field settings.
				'is_rule'           => true,
				'rule_callback'     => function( array $rate_row ):bool {
					$max_order_quantity = $rate_row['max_order_quantity'] ?? 0;

					if ( $max_order_quantity ) {
						return $max_order_quantity >= WC()->cart->get_cart_contents_count();
					}

					return true;
				},
				'rate_field'        => array(
					'hidden'   => true,
					'advanced' => true,
				),
			),
		);

		foreach ( $fields as $key => $field ) {
			$this->fields_group_shipping_rules->add_field( $field, $key );
		}

		return $this->fields_group_shipping_rules;
	}

	/**
	 * Get or create the rates per distance unit settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group containing the base rate field.
	 * This field defines the cost per distance unit (kilometer or mile) for shipping
	 * calculations. The base rate applies to all products unless overridden by
	 * shipping class-specific rates.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The rates per distance unit settings fields group instance.
	 */
	public function get_fields_group_rates():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_rates ) ) {
			return $this->fields_group_rates;
		}

		$this->fields_group_rates = new Wcsdm_Fields_Group(
			'fields_group_rates',
			array(
				// Field settings.
				'type'       => 'title',
				'title'      => __( 'Shipping Rates', 'wcsdm' ),

				// Rate field settings.
				'rate_field' => array(
					'advanced' => true,
				),
			)
		);

		$this->fields_group_rates->add_field(
			array(
				// Field settings.
				'type'              => 'price',
				'title'             => __( 'Rate per Unit', 'wcsdm' ),
				'description'       => __( 'Required. Enter the charge per kilometer or mile. Zero removes the base distance charge. Class rates and adjustments still apply.', 'wcsdm' ),
				'default'           => '',
				'custom_attributes' => array(
					'min' => '0',
				),

				// Rate field settings.
				'is_persistent'     => true,
				'is_required'       => true,
				'is_rate'           => true,
				'rate_field'        => array(
					'hidden'   => true,
					'dummy'    => array(
						'description' => __( 'Charge per km or mile before class overrides and adjustments.', 'wcsdm' ),
					),
					'advanced' => true,
				),
			),
			'rate_class_0'
		);

		return $this->fields_group_rates;
	}

	/**
	 * Get or create the rates per shipping class settings fields group.
	 *
	 * Creates and returns a Wcsdm_Fields_Group containing per-shipping-class rate fields.
	 * Dynamically generates fields based on WooCommerce shipping classes configured
	 * in the system. Each shipping class gets its own rate field that overrides the
	 * base rate when specified.
	 *
	 * If no shipping classes are defined in WooCommerce, only the group header is created
	 * without any rate fields.
	 *
	 * The fields group is cached after first creation for performance.
	 *
	 * @since 3.0
	 *
	 * @return Wcsdm_Fields_Group The rates per shipping class settings fields group instance.
	 */
	public function get_fields_group_per_shipping_class_rates():Wcsdm_Fields_Group {
		if ( ! empty( $this->fields_group_per_shipping_class_rates ) ) {
			return $this->fields_group_per_shipping_class_rates;
		}

		$this->fields_group_per_shipping_class_rates = new Wcsdm_Fields_Group(
			'fields_group_per_shipping_class_rates',
			array(
				// Field settings.
				'type'        => 'title',
				'title'       => __( 'Shipping Class Overrides', 'wcsdm' ),
				'description' => __( 'Override the base rate for individual shipping classes.', 'wcsdm' ),

				// Rate field settings.
				'rate_field'  => array(
					'advanced' => true,
				),
			)
		);

		$shipping_classes = WC()->shipping->get_shipping_classes();

		if ( $shipping_classes ) {
			foreach ( $shipping_classes as $shipping_class ) {
				$this->fields_group_per_shipping_class_rates->add_field(
					array(
						// Field settings.
						'type'              => 'price',
						// translators: %s is the shipping class name.
						'title'             => sprintf( __( 'Shipping Class: %s', 'wcsdm' ), $shipping_class->name ),
						'description'       => __( 'Enter a rate per km or mile for this class. Leave blank to use the base rate. Zero removes this class’s distance charge.', 'wcsdm' ),
						'default'           => '',
						'custom_attributes' => array(
							'min' => '0',
						),

						// Rate field settings.
						'is_required'       => false,
						'is_rate'           => true,
						'rate_field'        => array(
							'hidden'   => true,
							'advanced' => true,
						),
					),
					'rate_class_' . $shipping_class->term_id
				);
			}
		}

		return $this->fields_group_per_shipping_class_rates;
	}
}
