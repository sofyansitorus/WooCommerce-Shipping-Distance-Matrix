<?php
/**
 * Admin UI trait for the WooReer shipping method
 *
 * Renders and validates the admin settings screen of Wcsdm_Shipping_Method: the custom
 * field type renderers WooCommerce calls by name (generate_{type}_html and
 * validate_{type}_field), the table rates editor, and saving of the instance options.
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
 * Admin UI trait.
 *
 * Used only by Wcsdm_Shipping_Method. Methods read and write that class's
 * properties and WC_Shipping_Method API through $this.
 *
 * @since 3.2.0
 */
trait Wcsdm_Shipping_Method_Admin_UI {
	/**
	 * Generate HTML for a WCSDM custom field.
	 *
	 * This method processes and generates HTML for WCSDM-specific field types.
	 * It populates the field data with defaults and then generates the settings HTML.
	 *
	 * @since 3.0
	 *
	 * @param string $key  The field key identifier.
	 * @param array  $data The field configuration data.
	 *
	 * @return string The generated HTML for the field.
	 */
	public function generate_wcsdm_html( $key, $data ) {
		$data = $this->populate_field( $key, $data );

		return $this->generate_settings_html( array( $key => $data ), false );
	}

	/**
	 * Generate HTML for a tab title field.
	 *
	 * Creates a tab title field that extends the standard title field with custom attributes.
	 * This field type is used to organize settings into tabbed sections in the admin interface.
	 *
	 * @since 3.0
	 *
	 * @param string $key  The field key identifier.
	 * @param array  $data The field configuration data including title, class, and custom_attributes.
	 *
	 * @return string The generated HTML for the tab title field with injected custom attributes.
	 */
	public function generate_tab_title_html( $key, $data ) {
		$output = $this->generate_title_html( $key, $data );

		$defaults = array(
			'title'             => '',
			'class'             => '',
			'custom_attributes' => array(),
		);

		$data = wp_parse_args( $data, $defaults );

		$custom_attributes = $this->get_custom_attribute_html( $data );

		if ( $custom_attributes ) {
			$output = preg_replace( '/(<h3[^>]*?)(>)/', '$1 ' . $custom_attributes . '$2', $output );
		}

		return $output;
	}

	/**
	 * Generate HTML for the table rates field.
	 *
	 * Creates a comprehensive table interface for managing shipping rates including:
	 * - Table header with column titles
	 * - Existing rate rows with edit/delete/reorder controls
	 * - Add rate button
	 * - JavaScript templates for rate modals (add, edit, delete)
	 * - Hidden field storage for rate data
	 *
	 * @since 3.0
	 *
	 * @param string $key  The field key identifier.
	 * @param array  $data The field configuration data.
	 *
	 * @return string The generated HTML for the complete table rates management interface.
	 */
	public function generate_table_rates_html( $key, $data ) {
		$field_key = $this->get_field_key( $key );

		$defaults = array(
			'title'             => '',
			'disabled'          => false,
			'class'             => '',
			'css'               => '',
			'placeholder'       => '',
			'type'              => 'text',
			'desc_tip'          => false,
			'description'       => '',
			'custom_attributes' => array(),
			'options'           => array(),
		);

		$table_rates = $this->get_option( 'table_rates', array() );

		$data = wp_parse_args( $data, $defaults );
		ob_start();
		?>
		<tr valign="top">
			<td colspan="2" class="wcsdm-no-padding wcsdm-no-border">
				<table id="wcsdm-table--table_rates--dummy" class="wcsdm-table wcsdm-table--table_rates--dummy widefat striped">
					<thead>
						<?php $this->generate_table_rates_thead(); ?>
					</thead>
					<tbody>
						<?php foreach ( $table_rates as $rate ) : ?>
							<?php $this->generate_table_rates_tbody( $field_key, $rate ); ?>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<?php $this->generate_table_rates_tfoot(); ?>
					</tfoot>
				</table>
				<script type="text/template" id="tmpl-wcsdm-dummy-row">
					<?php $this->generate_table_rates_tbody( $field_key, array(), true ); ?>
				</script>
				<?php $this->generate_js_template_rate_form(); ?>
				<script type="text/template" id="tmpl-wcsdm-modal-rate-delete">
				<div class="wcsdm-modal-overlay wcsdm-modal-show" id="wcsdm-modal-rate-delete">
					<div class="wcsdm-modal-container">
						<div class="wcsdm-modal-content">
							<!-- Header -->
							<div class="wcsdm-modal-header">
								<h3>{{data.title}}</h3>
							</div>

							<!-- Body -->
							<div class="wcsdm-modal-body">
								<p><?php esc_html_e( 'Are you sure you want to delete shipping rate #{{data.rowNumber}}? This action cannot be undone.', 'wcsdm' ); ?></p>
							</div>

							<!-- Footer with two buttons -->
							<div class="wcsdm-modal-footer">
								<div class="wcsdm-modal-footer-actions wcsdm-modal-footer--dual">
									<button type="button" class="wcsdm-modal-btn wcsdm-modal-btn--cancel wcsdm-modal-btn--secondary"><?php esc_html_e( 'Cancel', 'wcsdm' ); ?></button>
									<button type="button" class="wcsdm-modal-btn wcsdm-modal-btn--confirm wcsdm-modal-btn--primary"><?php esc_html_e( 'Confirm', 'wcsdm' ); ?></button>
								</div>
							</div>
						</div>
					</div>
				</div>
				</script>
			</td>
		</tr>
		<?php
		return ob_get_clean();
	}

	/**
	 * Generate JavaScript template for the rate form modal.
	 *
	 * Outputs a JavaScript template (using WordPress tmpl) for the add/edit rate modal dialog.
	 * The template includes:
	 * - Modal structure with header, body, and footer
	 * - All advanced rate fields rendered as a form table
	 * - Cancel and Confirm buttons
	 * - Dynamic field population using template variables
	 *
	 * @since 3.0
	 *
	 * @return void Outputs the JavaScript template directly.
	 */
	private function generate_js_template_rate_form() {
		?>
		<script type="text/template" id="tmpl-wcsdm-modal-rate-add">
			<div class="wcsdm-modal-overlay wcsdm-modal-show" id="wcsdm-modal-rate-add">
				<form id="wcsdm-rate-form">
					<div class="wcsdm-modal-container">
						<div class="wcsdm-modal-content">
							<!-- Header -->
							<div class="wcsdm-modal-header">
								<h3>{{data.title}}</h3>
							</div>

							<!-- Body -->
							<div class="wcsdm-modal-body">
								<table class="form-table">
								<?php
								foreach ( $this->get_rates_fields( 'advanced' ) as $key => $data ) {
									$this->generate_settings_html( array( 'fake--field--' . $key => $this->populate_field( $key, $data ) ) );
								}
								?>
								</table>
							</div>

							<!-- Footer with two buttons -->
							<div class="wcsdm-modal-footer">
								<div class="wcsdm-modal-footer-actions wcsdm-modal-footer--dual">
									<button type="button" class="wcsdm-modal-btn wcsdm-modal-btn--cancel wcsdm-modal-btn--secondary"><?php esc_html_e( 'Cancel', 'wcsdm' ); ?></button>
									<button type="submit" class="wcsdm-modal-btn wcsdm-modal-btn--confirm wcsdm-modal-btn--primary"><?php esc_html_e( 'Confirm', 'wcsdm' ); ?></button>
								</div>
							</div>
						</div>
					</div>
				</form>
			</div>
		</script>
		<?php
	}

	/**
	 * Generate CSS class names for rate row columns.
	 *
	 * Creates appropriate CSS classes for table rate columns based on:
	 * - The field key
	 * - The row location (head, body, or foot)
	 * - The field type
	 * - Whether the field is persistent (always visible)
	 *
	 * @since 3.0
	 *
	 * @param string $key      The column/field key.
	 * @param array  $data     The field data configuration.
	 * @param string $location Optional. The row location: 'head', 'body', or 'foot'. Default ''.
	 *
	 * @return string Space-separated CSS class names for the column.
	 */
	private function generate_rate_row_col_class( $key, $data, $location = '' ) {
		$class = 'wcsdm-col wcsdm-col--' . $key;

		switch ( $location ) {
			case 'head':
				$class .= ' wcsdm-col--location--head';
				break;

			case 'foot':
				$class .= ' wcsdm-col--location--foot';
				break;

			default:
				$class .= ' wcsdm-col--location--body';
				break;
		}

		$type = isset( $data['type'] ) ? $data['type'] : '';

		if ( $type ) {
			$class .= ' wcsdm-col--type--' . $type;
		}

		if ( $data['is_persistent'] ?? false ) {
			$class .= ' wcsdm-col--persistent';
		}

		return $class;
	}

	/**
	 * Generate the table rates thead (header row).
	 *
	 * Outputs the header row for the rates table including:
	 * - Row number and conditional order columns
	 * - All dummy field columns with titles and tooltips
	 * - Action column (for edit/delete buttons)
	 *
	 * @since 3.0
	 *
	 * @return void Outputs HTML directly.
	 */
	private function generate_table_rates_thead() {
		$columns = $this->get_rates_fields( 'dummy' );
		?>
			<tr>
				<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'row_number', array( 'is_persistent' => true ), 'head' ) ); ?>">#</td>
				<th scope="col" class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'order', array( 'is_persistent' => true ), 'head' ) ); ?>" hidden>
					<?php esc_html_e( 'Order', 'wcsdm' ); ?>
					<?php echo wc_help_tip( __( 'Reorder rates with the same maximum distance. If multiple rates match, the first one takes priority.', 'wcsdm' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</th>
				<?php foreach ( $columns as $key => $field ) : ?>
				<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( $key, $field, 'head' ) ); ?>">
					<div>
						<span class="label-text"><?php echo esc_html( $field['title'] ); ?></span>
						<?php echo $this->get_tooltip_html( $field ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</td>
				<?php endforeach; ?>
				<th scope="col" class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'action', array( 'is_persistent' => true ), 'head' ) ); ?>">
					<?php esc_html_e( 'Actions', 'wcsdm' ); ?>
				</th>
			</tr>
		<?php
	}

	/**
	 * Generate the table rates tbody (body row).
	 *
	 * Creates a single data row for the rates table with:
	 * - Row number and conditional order cells
	 * - Dummy field cells with actual or template values
	 * - Action buttons (edit and delete)
	 * - Hidden input fields for rate data storage
	 *
	 * @since 3.0
	 *
	 * @param string $field_key   The field key prefix for naming form inputs.
	 * @param array  $rate        Optional. The rate data for this row. Default array().
	 * @param bool   $is_template Optional. Whether generating a JavaScript template. Default false.
	 *
	 * @return void Outputs HTML directly.
	 */
	private function generate_table_rates_tbody( $field_key, $rate = array(), $is_template = false ) {
		?>
		<tr>
			<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'row_number', array( 'is_persistent' => true ), 'head' ) ); ?>"></td>
			<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'order', array( 'is_persistent' => true ) ) ); ?>" hidden>
				<div class="wcsdm-rate-order" hidden>
					<button type="button" class="wcsdm-rate-action--move-up" title="<?php esc_attr_e( 'Move rate up to increase priority', 'wcsdm' ); ?>" disabled>
						<span class="dashicons dashicons-arrow-up-alt" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Move rate up', 'wcsdm' ); ?></span>
					</button>
					<button type="button" class="wcsdm-rate-action--move-down" title="<?php esc_attr_e( 'Move rate down to decrease priority', 'wcsdm' ); ?>" disabled>
						<span class="dashicons dashicons-arrow-down-alt" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Move rate down', 'wcsdm' ); ?></span>
					</button>
				</div>
			</td>
			<?php foreach ( $this->get_rates_fields( 'dummy' ) as $key => $data ) : ?>
			<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( $key, $data ) ); ?>">
				<?php
				if ( $is_template ) {
					echo '{{data.dummy.' . esc_html( $key ) . '}}';
				} else {
					echo esc_html( $this->get_rate_row_dummy_value( $key, $data, $rate ) );
				}
				?>
			</td>
			<?php endforeach; ?>
			<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'action', array( 'is_persistent' => true ), 'head' ) ); ?>">
				<div class="wcsdm-rate-actions">
					<a href="#" class="wcsdm-rate-action wcsdm-rate-action--edit wcsdm-link" title="<?php esc_attr_e( 'Edit Rate', 'wcsdm' ); ?>">
						<span class="dashicons dashicons-admin-generic"></span>
					</a>
					<a href="#" class="wcsdm-rate-action wcsdm-rate-action--delete wcsdm-link" title="<?php esc_attr_e( 'Delete Rate', 'wcsdm' ); ?>">
						<span class="dashicons dashicons-trash"></span>
					</a>
				</div>
			</td>
			<?php
			foreach ( $this->get_rates_fields( 'hidden' ) as $hidden_key => $hidden_field ) :
				$hidden_field = $this->populate_field( $hidden_key, $hidden_field );

				if ( $is_template ) {
					// Print template for hidden fields.
					?>
					<input type="hidden" name="<?php echo esc_attr( $field_key ); ?>__<?php echo esc_attr( $hidden_key ); ?>[]" value="{{data.hidden.<?php echo esc_attr( $hidden_key ); ?>}}" data-key="<?php echo esc_attr( $hidden_key ); ?>" data-field="<?php echo esc_attr( wp_json_encode( $hidden_field ) ); ?>" />
					<?php
				} else {
					// Print actual rate fields as hidden fields.
					$hidden_value = $this->get_rate_row_value( $hidden_key, $rate, $hidden_field['default'] );

					switch ( $hidden_field['type'] ) {
						case 'price':
							$hidden_value = wc_format_localized_price( $hidden_value );
							break;

						case 'decimal':
							$hidden_value = wc_format_localized_decimal( $hidden_value );
							break;

						default:
							if ( is_array( $hidden_value ) ) {
								$hidden_value = implode( ', ', $hidden_value );
							}
							break;
					}
					?>
					<input type="hidden" name="<?php echo esc_attr( $field_key ); ?>__<?php echo esc_attr( $hidden_key ); ?>[]" value="<?php echo esc_attr( $hidden_value ); ?>" data-key="<?php echo esc_attr( $hidden_key ); ?>" data-field="<?php echo esc_attr( wp_json_encode( $hidden_field ) ); ?>" />
					<?php
				}
			endforeach;
			?>
		</tr>
		<?php
	}

	/**
	 * Generate the table rates tfoot (footer row).
	 *
	 * Outputs the footer row for the rates table containing:
	 * - Add Rate button with data attributes for the rate form fields
	 *
	 * @since 3.0
	 *
	 * @return void Outputs HTML directly.
	 */
	private function generate_table_rates_tfoot() {
		$fields_dummy       = $this->get_rates_fields( 'dummy' );
		$fields_dummy_count = count( $fields_dummy );
		$colspan            = $fields_dummy_count + 2;

		$default_advanced = array();
		$fields_advanced  = $this->get_rates_fields( 'advanced' );

		foreach ( $fields_advanced as $key => $field ) {
			$default_advanced[ $key ] = array(
				'field' => $field,
				'value' => $field['default'] ?? '',
			);
		}
		?>
			<tr>
				<td class="<?php echo esc_attr( $this->generate_rate_row_col_class( 'add_rate', array( 'is_persistent' => true ), 'foot' ) ); ?>" colspan="<?php echo esc_attr( $colspan ); ?>">
					<button type="button" class="button button-primary wcsdm-rate-action wcsdm-rate-action--add" title="<?php esc_attr_e( 'Add Rate', 'wcsdm' ); ?>" data-fields="<?php echo esc_attr( wp_json_encode( $default_advanced ) ); ?>">
						<?php esc_html_e( 'Add Rate', 'wcsdm' ); ?>
					</button>
				</td>
			</tr>
		<?php
	}

	/**
	 * Get the display value for a rate row field in the table.
	 *
	 * Retrieves and formats the value for a specific field in the rate table display.
	 * Handles different field types (select, price, decimal) and applies appropriate formatting.
	 * Falls back to the field's default value if no value is set in the rate row.
	 *
	 * @since 3.0
	 *
	 * @param string $key  The field key.
	 * @param array  $data The field configuration data.
	 * @param array  $rate Optional. The rate row data. Default empty array.
	 *
	 * @return string The formatted display value for the field.
	 */
	private function get_rate_row_dummy_value( $key, $data, $rate = array() ):string {
		$data = wp_parse_args(
			$this->populate_field( $key, $data ),
			array(
				'type'    => 'text',
				'default' => '',
				'options' => array(),
			)
		);

		$value = $this->get_rate_row_value( $key, $rate, $data['default'] );

		switch ( $data['type'] ) {
			case 'select':
				if ( isset( $data['options'][ $value ] ) ) {
					$value = $data['options'][ $value ];
				}
				break;

			case 'price':
				$value = wc_format_localized_price( $value );
				break;

			case 'decimal':
				$value = wc_format_localized_decimal( $value );
				break;

			default:
				if ( is_array( $value ) ) {
					$value = implode( ', ', $value );
				}
				break;
		}

		return $value;
	}

	/**
	 * Format an error message with field group context.
	 *
	 * Prepends the field group title to the error message to provide better context
	 * about where the error occurred in the settings interface.
	 *
	 * @since 3.0
	 *
	 * @param string $error_message The original error message.
	 * @param array  $field         The field configuration containing optional 'group' key.
	 *
	 * @return string The formatted error message with group context, or original message if no group found.
	 */
	public function format_error_message( string $error_message, array $field ):string {
		$field_group = $this->fields_group_factory->get_item( $field['group'] ?? '' );

		if ( $field_group ) {
			$group_data  = $field_group->get_data();
			$group_title = $group_data['tab_title'] ?? $group_data['title'] ?? null;

			if ( $group_title ) {
				return $group_title . ' » ' . $error_message;
			}
		}

		return $error_message;
	}

	/**
	 * Validate a WCSDM custom field.
	 *
	 * Performs validation on WCSDM field types with special handling for:
	 * - API provider-specific fields (only validates when provider is selected)
	 * - Required fields
	 * - Custom validation via wcsdm_validate_option() helper
	 *
	 * Adds user-facing errors if validation fails.
	 *
	 * @since 3.0
	 *
	 * @param string $key   The field key.
	 * @param mixed  $value The posted value.
	 *
	 * @return mixed The validated value (may be sanitized/transformed).
	 */
	public function validate_wcsdm_field( $key, $value ) {
		$field        = isset( $this->instance_form_fields[ $key ] ) ? $this->instance_form_fields[ $key ] : false;
		$post_data    = $this->get_post_data();
		$api_provider = $post_data[ $this->get_field_key( 'api_provider' ) ] ?? '';

		if ( $field ) {
			$field              = $this->populate_field( $key, $field );
			$value              = $this->get_field_value( $key, $field, $post_data );
			$api_provider_field = $field['api_provider_field'] ?? null;

			if ( $api_provider_field && $api_provider_field !== $api_provider ) {
				// Skip validation if the field is not for the selected API provider.
				return $value;
			}

			$validation = wcsdm_validate_option( $value, $field, $key, $this );

			if ( is_wp_error( $validation ) ) {
				$this->add_error( $this->format_error_message( $validation->get_error_message(), $field ) );
			}

			return $value;
		}

		return $this->validate_text_field( $key, $value );
	}

	/**
	 * Validate and format the table_rates field.
	 *
	 * Performs comprehensive validation on table rates data including:
	 * - Ensuring table rates are not empty
	 * - Validating each field in each rate row
	 * - Checking for duplicate rate rules
	 *
	 * Adds user-facing errors for any validation failures.
	 *
	 * Developers can modify the validated rates via the 'wcsdm_validate_table_rates' filter.
	 *
	 * @since 3.0
	 *
	 * @param string $key The field key for table_rates.
	 *
	 * @return array The validated and filtered table rates data.
	 */
	public function validate_table_rates_field( string $key ) {
		$is_error = false;
		$rates    = $this->get_table_rates_form_post_data( $this->get_post_data(), $key );
		$field    = isset( $this->instance_form_fields[ $key ] ) ? $this->instance_form_fields[ $key ] : array();

		if ( empty( $rates ) ) {
			$this->add_error( $this->format_error_message( __( 'Add at least one shipping rate.', 'wcsdm' ), $field ) );
			$is_error = true;
		}

		$rates_rule_fields = array();
		$rate_fields       = $this->get_rates_fields( 'hidden' );

		if ( ! $is_error ) {
			foreach ( $rates as $index => $rate ) {
				$item_rule = array();

				foreach ( $rate_fields as $rate_field_key => $rate_field ) {
					$rate_field_value = $rate[ $rate_field_key ] ?? null;

					if ( isset( $rate_field['is_rule'] ) && $rate_field['is_rule'] ) {
						$item_rule[ $rate_field_key ] = $rate_field_value;
					}

					$field_error = wcsdm_validate_option( $rate_field_value, $rate_field, $rate_field_key, $this );

					if ( is_wp_error( $field_error ) ) {
						// translators: %1$d = row number, %2$s = error message.
						$this->add_error( $this->format_error_message( wp_sprintf( __( 'Row #%1$d » %2$s', 'wcsdm' ), ( $index + 1 ), $field_error->get_error_message() ), $field ) );
						$is_error = true;
					}
				}

				$rates_rule_fields[ $index ] = wp_json_encode( $item_rule );
			}
		}

		if ( ! $is_error ) {
			foreach ( $rates_rule_fields as $index => $rate_rules ) {
				if ( 0 === $index ) {
					continue;
				}

				$sliced = array_slice( $rates_rule_fields, 0, $index, true );

				$duplicate_index = array_search( $rate_rules, $sliced, true );

				if ( false !== $duplicate_index ) {
					// translators: %1$d = row number, %2$d = duplicate row number.
					$this->add_error( $this->format_error_message( wp_sprintf( __( 'Row #%1$d » Rules is duplicate of row #%2$d', 'wcsdm' ), ( $index + 1 ), ( $duplicate_index + 1 ) ), $field ) );
					$is_error = true;
				}
			}
		}

		/**
		 * Developers can modify the $filtered_values var via filter hooks.
		 *
		 * @since 3.0
		 *
		 * This example shows how you can modify the filtered table rates data via custom function:
		 *
		 *      add_filter( 'wcsdm_validate_table_rates', 'my_wcsdm_validate_table_rates', 10, 2 );
		 *
		 *      function my_wcsdm_validate_table_rates( $filtered_values, $instance_id ) {
		 *          return array();
		 *      }
		 */
		return apply_filters( 'wcsdm_validate_table_rates', $rates, $this->get_instance_id(), $is_error );
	}

	/**
	 * Validate number field value.
	 *
	 * Validates a number field by delegating to the parent's price field validation.
	 * This ensures numeric values are properly sanitized and validated.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Field value to validate.
	 *
	 * @return string Validated field value.
	 */
	public function validate_number_field( $key, $value ) {
		return parent::validate_price_field( $key, $value );
	}

	/**
	 * Populate field data with defaults and metadata.
	 *
	 * Merges field data with defaults and adds metadata attributes including:
	 * - CSS classes for field types, contexts, and requirements
	 * - Data attributes for JavaScript access
	 * - Field configuration data
	 *
	 * @since 3.0
	 *
	 * @param string $key  The field key.
	 * @param array  $data The field configuration data.
	 *
	 * @return array The populated field data with all defaults and metadata.
	 */
	private function populate_field( $key, $data ) {
		// Merge field data with default field template to ensure all required properties exist.
		$data = wp_parse_args( $data, $this->field_default );

		// Extract existing CSS classes into an array for manipulation.
		$data_classes = isset( $data['class'] ) ? explode( ' ', $data['class'] ) : array();

		// Add base CSS classes for JavaScript targeting and styling.
		array_push( $data_classes, 'wcsdm-field', 'wcsdm-field-key--' . $key, 'wcsdm-field-type--' . $data['type'] );

		// Add rate-specific CSS classes if this field is used in rate configurations.
		if ( isset( $data['is_rate'] ) && $data['is_rate'] ) {
			array_push( $data_classes, 'wcsdm-field--rate' );
			array_push( $data_classes, 'wcsdm-field--rate--' . $data['type'] );
			array_push( $data_classes, 'wcsdm-field--rate--' . $key );
		}

		// Add rule-specific CSS classes if this field is part of shipping rules logic.
		if ( isset( $data['is_rule'] ) && $data['is_rule'] ) {
			array_push( $data_classes, 'wcsdm-field--rule' );
			array_push( $data_classes, 'wcsdm-field--rule--' . $data['type'] );
			array_push( $data_classes, 'wcsdm-field--rule--' . $key );
		}

		// Add context-specific CSS classes for different field contexts (advanced, dummy, hidden).
		if ( isset( $data['rate_context'] ) && $data['rate_context'] ) {
			foreach ( $data['rate_context'] as $context ) {
				array_push( $data_classes, 'wcsdm-field--context--' . $context );
				array_push( $data_classes, 'wcsdm-field--context--' . $context . '--' . $data['type'] );
				array_push( $data_classes, 'wcsdm-field--context--' . $context . '--' . $key );
			}
		}

		// Add required field CSS class for client-side validation styling.
		$data_is_required = isset( $data['is_required'] ) && $data['is_required'];

		if ( $data_is_required ) {
			array_push( $data_classes, 'wcsdm-field--is-required' );
		}

		// Clean up and reassemble the CSS classes string.
		// Remove duplicates, empty values, and trim whitespace.
		$data['class'] = implode( ' ', array_map( 'trim', array_unique( array_filter( $data_classes ) ) ) );

		// Build data attributes for JavaScript access to field metadata.
		$custom_attributes = array(
			'data-key'   => $key,
			'data-id'    => $this->get_field_key( $key ),
			'data-title' => isset( $data['title'] ) ? $data['title'] : $key,
		);

		// List of field properties that should be exposed as data attributes.
		$data_keys = array(
			'type',
			'is_rate',
			'is_required',
			'is_rule',
			'rate_context',
			'options',
		);

		// Add data attributes for each property, converting arrays and booleans appropriately.
		foreach ( $data_keys as $data_key ) {
			if ( ! isset( $data[ $data_key ] ) ) {
				continue;
			}

			if ( is_array( $data[ $data_key ] ) ) {
				// JSON encode arrays for JavaScript parsing.
				$custom_attributes[ 'data-' . $data_key ] = wp_json_encode( $data[ $data_key ] );
			} elseif ( is_bool( $data[ $data_key ] ) ) {
				// Convert boolean to 1/0 for data attributes.
				$custom_attributes[ 'data-' . $data_key ] = $data[ $data_key ] ? 1 : 0;
			} else {
				// Use value as-is for strings and numbers.
				$custom_attributes[ 'data-' . $data_key ] = $data[ $data_key ];
			}
		}

		// Merge custom attributes with existing ones, preserving any manually set attributes.
		$data['custom_attributes'] = array_merge( $data['custom_attributes'], $custom_attributes );

		return $data;
	}

	/**
	 * Extract table rates data from POST request.
	 *
	 * Parses the posted form data to reconstruct table rates array from individual
	 * field arrays. Each rate field is posted as an array, and this method combines
	 * them back into rate row objects.
	 *
	 * @since 3.0
	 *
	 * @param array  $post_data The complete POST data array.
	 * @param string $key       The field key for table_rates.
	 *
	 * @return array Array of rate objects, each containing all field values for that rate.
	 */
	public function get_table_rates_form_post_data( array $post_data, string $key ):array {
		$post_data_key = $this->get_field_key( $key );
		$rate_fields   = $this->get_rates_fields( 'hidden' );
		$rates         = array();

		foreach ( $rate_fields as $rate_field_key => $rate_field ) {
			$field_key = $post_data_key . '__' . $rate_field_key;

			$values = isset( $post_data[ $field_key ] ) ? (array) $post_data[ $field_key ] : array();

			foreach ( $values as $index => $value ) {
				$rates[ $index ][ $rate_field_key ] = $this->get_field_value(
					$rate_field_key,
					$rate_field,
					array(
						$this->get_field_key( $rate_field_key ) => $value,
					)
				);
			}
		}

		return $rates;
	}

	/**
	 * Processes and saves shipping method instance options in the admin area.
	 *
	 * Overrides the parent method to provide custom handling for instance settings:
	 * - Validates the correct instance is being processed
	 * - Applies custom field validation via validate_wcsdm_field()
	 * - Prevents success notice display if errors occur
	 * - Adds data version to saved settings
	 *
	 * On validation errors, filters are added to restore original values and hide success notices.
	 *
	 * @since 3.0
	 *
	 * @return bool True if settings were saved successfully, false if validation errors occurred.
	 */
	public function process_admin_options() {
		if ( ! $this->instance_id ) {
			return parent::process_admin_options();
		}

		// Check we are processing the correct form for this instance.
		if ( ! isset( $_REQUEST['instance_id'] ) || absint( $_REQUEST['instance_id'] ) !== $this->instance_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		$this->init_instance_settings();

		$post_data = $this->get_post_data();

		foreach ( $this->get_instance_form_fields() as $key => $field ) {
			$field_type = $this->get_field_type( $field );

			if ( ! in_array( $field_type, array( 'title', 'tab_title' ), true ) ) {
				$field['type'] = 'wcsdm';

				try {
					$this->instance_settings[ $key ] = $this->get_field_value( $key, $field, $post_data );
				} catch ( Exception $e ) {
					$this->add_error( $this->format_error_message( $e->getMessage(), $field ) );
				}
			}
		}

		if ( $this->get_errors() ) {
			// Show the save outcome before the individual field errors in WooCommerce's notice.
			array_unshift(
				$this->errors,
				'<strong>' . esc_html__( 'Your WooReer changes were not saved.', 'wcsdm' ) . '</strong> ' .
				esc_html__( 'Fix the errors below and click Save changes again before leaving this page.', 'wcsdm' )
			);

			add_filter( 'woocommerce_shipping_' . $this->id . '_instance_option', array( $this, 'instance_option_on_saving' ), 999, 3 );
			add_action( 'admin_footer', array( $this, 'hide_success_notice' ), 10 );

			return false;
		}

		$instance_settings = apply_filters(
			'wcsdm_instance_settings_values',
			array_merge(
				$this->instance_settings,
				array(
					'data_version' => WCSDM_DATA_VERSION,
				)
			),
			$this
		);

		return update_option( $this->get_instance_option_key(), $instance_settings, 'yes' );
	}

	/**
	 * Filter callback to restore instance option values when save fails.
	 *
	 * Used as a filter on 'woocommerce_shipping_{id}_instance_option' to restore
	 * the original POST values when validation errors prevent saving. This ensures
	 * the user's input is preserved in the form for correction.
	 *
	 * @since 3.0
	 *
	 * @param mixed                 $option   The current option value.
	 * @param string                $key      The option key.
	 * @param Wcsdm_Shipping_Method $instance The shipping method instance.
	 *
	 * @return mixed The value from POST data or the original option value.
	 */
	public function instance_option_on_saving( $option, string $key, Wcsdm_Shipping_Method $instance ) {
		$post_data = $instance->get_post_data();

		switch ( $key ) {
			case 'table_rates':
				return $this->get_table_rates_form_post_data( $post_data, $key );

			default:
				$field = $this->instance_form_fields[ $key ] ?? null;

				if ( $field ) {
					return $this->get_field_value( $key, $field, $post_data ) ?? $option;
				}

				return $post_data[ $this->get_field_key( $key ) ] ?? $option;
		}
	}
}
