<?php
/**
 * Tests for rate cost and label calculation for a matched rate row.
 *
 * @group rates
 * @group cost
 */
class Test_Wcsdm_Rate_Cost extends Wcsdm_Unit_Test_Case {

	/**
	 * Calculate the cost for a row via the private method.
	 *
	 * @param Wcsdm_Shipping_Method $method  Method.
	 * @param array                 $row     Rate row.
	 * @param array                 $package Package.
	 * @param string                $km      Distance in km.
	 *
	 * @return string
	 */
	private function cost( Wcsdm_Shipping_Method $method, array $row, array $package, string $km = '10' ):string {
		return $this->call_private( $method, 'get_rate_cost_by_rate_row', array( $row, Wcsdm_Distance::from_km( $km ), $package ) );
	}

	/**
	 * A cart with two classed products and one unclassed product.
	 *
	 * Per km rates: light = 1, heavy = 3, no class (rate_class_0) = 2.
	 * Quantities: light x2, heavy x1, plain x3.
	 *
	 * @param array $method_settings Extra instance settings.
	 * @param array $row_extra       Extra row values.
	 *
	 * @return array [ method, row, package ]
	 */
	private function mixed_cart_setup( array $method_settings = array(), array $row_extra = array() ):array {
		$light = $this->create_shipping_class( 'light' );
		$heavy = $this->create_shipping_class( 'heavy' );

		$row = $this->rate_row(
			100,
			2,
			array_merge(
				array(
					'rate_class_' . $light => '1',
					'rate_class_' . $heavy => '3',
				),
				$row_extra
			)
		);

		$method = $this->create_method( array_merge( array( 'table_rates' => array( $row ) ), $method_settings ) );

		$package = $this->fill_cart(
			array(
				array( $this->create_product( 10, $light ), 2 ),
				array( $this->create_product( 10, $heavy ), 1 ),
				array( $this->create_product( 10 ), 3 ),
			)
		);

		return array( $method, $row, $package );
	}

	// ---------------------------------------------------------------------
	// Total cost types. Distance is 10 km so item costs are light 10, heavy 30, plain 20.
	// ---------------------------------------------------------------------

	/**
	 * Data for total cost types.
	 *
	 * @return array
	 */
	public function data_total_cost_type():array {
		return array(
			'flat highest'               => array( 'flat__highest', '30' ),
			'flat lowest'                => array( 'flat__lowest', '10' ),
			'flat average'               => array( 'flat__average', '20' ),
			'progressive per class'      => array( 'progressive__per_shipping_class', '60' ),
			'progressive per product'    => array( 'progressive__per_product', '60' ),
			// 10*2 + 30*1 + 20*3.
			'progressive per piece'      => array( 'progressive__per_piece', '110' ),
		);
	}

	/**
	 * @dataProvider data_total_cost_type
	 *
	 * @param string $type     Total cost type.
	 * @param string $expected Expected cost.
	 */
	public function test_total_cost_type_from_instance( string $type, string $expected ):void {
		list( $method, $row, $package ) = $this->mixed_cart_setup( array( 'total_cost_type' => $type ) );

		$this->assertEqualsWithDelta( (float) $expected, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	/**
	 * @dataProvider data_total_cost_type
	 *
	 * @param string $type     Total cost type.
	 * @param string $expected Expected cost.
	 */
	public function test_total_cost_type_row_overrides_instance( string $type, string $expected ):void {
		list( $method, $row, $package ) = $this->mixed_cart_setup(
			array( 'total_cost_type' => 'flat__lowest' === $type ? 'flat__highest' : 'flat__lowest' ),
			array( 'total_cost_type' => $type )
		);

		$this->assertEqualsWithDelta( (float) $expected, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_row_total_cost_type_inherit_uses_instance():void {
		list( $method, $row, $package ) = $this->mixed_cart_setup(
			array( 'total_cost_type' => 'flat__lowest' ),
			array( 'total_cost_type' => 'inherit' )
		);

		$this->assertEqualsWithDelta( 10, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_per_class_groups_products_of_same_class():void {
		$light = $this->create_shipping_class( 'light' );
		$row   = $this->rate_row( 100, 2, array( 'rate_class_' . $light => '1' ) );

		$method = $this->create_method(
			array(
				'total_cost_type' => 'progressive__per_shipping_class',
				'table_rates'     => array( $row ),
			)
		);

		$package = $this->fill_cart(
			array(
				array( $this->create_product( 10, $light ), 1 ),
				array( $this->create_product( 10, $light ), 1 ),
				array( $this->create_product( 10 ), 1 ),
			)
		);

		// Two light products count once (10), plus the unclassed product (20).
		$this->assertEqualsWithDelta( 30, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_blank_class_rate_falls_back_to_default_rate():void {
		$light = $this->create_shipping_class( 'light' );
		$row   = $this->rate_row( 100, 2, array( 'rate_class_' . $light => '' ) );

		$method  = $this->create_method( array( 'table_rates' => array( $row ) ) );
		$package = $this->fill_cart( array( array( $this->create_product( 10, $light ), 1 ) ) );

		$this->assertEqualsWithDelta( 20, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_zero_class_rate_is_not_a_fallback():void {
		$light = $this->create_shipping_class( 'light' );
		$row   = $this->rate_row( 100, 2, array( 'rate_class_' . $light => '0' ) );

		$method  = $this->create_method( array( 'table_rates' => array( $row ) ) );
		$package = $this->fill_cart( array( array( $this->create_product( 10, $light ), 1 ) ) );

		$this->assertEqualsWithDelta( 0, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_virtual_items_are_ignored():void {
		$row    = $this->rate_row( 100, 2 );
		$method = $this->create_method(
			array(
				'total_cost_type' => 'progressive__per_piece',
				'table_rates'     => array( $row ),
			)
		);

		$virtual = $this->create_product( 10 );
		$virtual->set_virtual( true );
		$virtual->save();

		$package = $this->fill_cart(
			array(
				array( $this->create_product( 10 ), 1 ),
				array( $virtual, 5 ),
			)
		);

		$this->assertEqualsWithDelta( 20, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_rate_is_per_configured_distance_unit():void {
		$row    = $this->rate_row( 100, 2 );
		$method = $this->create_method(
			array(
				'distance_unit' => 'mi',
				'table_rates'   => array( $row ),
			)
		);

		$package = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );

		// 16.0934 km is 10 mi, so 2 per mi = 20.
		$this->assertEqualsWithDelta( 20, (float) $this->cost( $method, $row, $package, '16.0934' ), 0.0001 );
	}

	// ---------------------------------------------------------------------
	// Surcharge, discount, min/max cost. Base cost is 20 (one plain item at 2/km x 10 km).
	// ---------------------------------------------------------------------

	/**
	 * Data for adjustments. Types use the option values the settings screen saves.
	 *
	 * @return array
	 */
	public function data_adjustments():array {
		$sf = array( 'surcharge_type' => 'fixed' );
		$df = array( 'discount_type' => 'fixed' );

		return array(
			'no adjustments'                     => array( array(), array(), '20' ),
			'surcharge with type none is ignored' => array( array( 'surcharge' => '5', 'surcharge_type' => 'none' ), array(), '20' ),
			'surcharge type defaults to none'    => array( array( 'surcharge' => '5' ), array(), '20' ),
			'instance fixed surcharge'           => array( $sf + array( 'surcharge' => '5' ), array(), '25' ),
			'row surcharge overrides'            => array( $sf + array( 'surcharge' => '5' ), array( 'surcharge' => '7' ), '27' ),
			'row surcharge type fixed overrides' => array(
				array( 'surcharge' => '10', 'surcharge_type' => 'none' ),
				array( 'surcharge_type' => 'fixed' ),
				'30',
			),
			'discount with type none is ignored' => array( array( 'discount' => '5', 'discount_type' => 'none' ), array(), '20' ),
			'instance fixed discount'            => array( $df + array( 'discount' => '5' ), array(), '15' ),
			'row discount overrides'             => array( $df + array( 'discount' => '5' ), array( 'discount' => '8' ), '12' ),
			'surcharge before discount'          => array( $sf + $df + array( 'surcharge' => '10', 'discount' => '5' ), array(), '25' ),
			'instance min cost raises'           => array( array( 'min_cost' => '50' ), array(), '50' ),
			'instance max cost caps'             => array( array( 'max_cost' => '10' ), array(), '10' ),
			'row min cost overrides'             => array( array( 'min_cost' => '50' ), array( 'min_cost' => '30' ), '30' ),
			'row max cost overrides'             => array( array( 'max_cost' => '10' ), array( 'max_cost' => '15' ), '15' ),
			'min cost applied after discount'    => array( $df + array( 'discount' => '15', 'min_cost' => '10' ), array(), '10' ),
			'max cost applied after surcharge'   => array( $sf + array( 'surcharge' => '100', 'max_cost' => '40' ), array(), '40' ),
		);
	}

	/**
	 * Data for percentage adjustments, using the 'percentage' option value the settings screen saves.
	 *
	 * @return array
	 */
	public function data_percentage_adjustments():array {
		return array(
			'instance percentage surcharge' => array( array( 'surcharge' => '50', 'surcharge_type' => 'percentage' ), array(), '30' ),
			'row percentage surcharge'      => array( array( 'surcharge' => '10', 'surcharge_type' => 'fixed' ), array( 'surcharge_type' => 'percentage' ), '22' ),
			'instance percentage discount'  => array( array( 'discount' => '25', 'discount_type' => 'percentage' ), array(), '15' ),
			'row percentage discount'       => array( array( 'discount' => '25', 'discount_type' => 'fixed' ), array( 'discount_type' => 'percentage' ), '15' ),
			'surcharge then percentage discount' => array(
				array(
					'surcharge'      => '10',
					'surcharge_type' => 'fixed',
					'discount'       => '50',
					'discount_type'  => 'percentage',
				),
				array(),
				'15',
			),
		);
	}

	/**
	 * Percentage surcharge/discount. The settings screen saves 'percentage'; the calculator
	 * used to compare against 'percent' only, so percentages were never applied.
	 *
	 * @group percentage-bug
	 * @dataProvider data_percentage_adjustments
	 *
	 * @param array  $instance Instance settings.
	 * @param array  $row      Row overrides.
	 * @param string $expected Expected cost.
	 */
	public function test_percentage_adjustments( array $instance, array $row, string $expected ):void {
		$this->test_adjustments( $instance, $row, $expected );
	}

	/**
	 * @dataProvider data_adjustments
	 *
	 * @param array  $instance Instance settings.
	 * @param array  $row      Row overrides.
	 * @param string $expected Expected cost.
	 */
	public function test_adjustments( array $instance, array $row, string $expected ):void {
		$row    = $this->rate_row( 100, 2, $row );
		$method = $this->create_method( array_merge( $instance, array( 'table_rates' => array( $row ) ) ) );

		$package = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );

		$this->assertEqualsWithDelta( (float) $expected, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	// ---------------------------------------------------------------------
	// Label.
	// ---------------------------------------------------------------------

	public function test_label_uses_row_title():void {
		$row    = $this->rate_row( 100, 2, array( 'title' => 'Express' ) );
		$method = $this->create_method( array( 'title' => 'Delivery' ) );

		$this->assertSame( 'Express', $this->call_private( $method, 'get_rate_label_by_rate_row', array( $row, Wcsdm_Distance::from_km( '3' ) ) ) );
	}

	public function test_label_falls_back_to_instance_title():void {
		$row    = $this->rate_row( 100, 2, array( 'title' => '' ) );
		$method = $this->create_method( array( 'title' => 'Delivery' ) );

		$this->assertSame( 'Delivery', $this->call_private( $method, 'get_rate_label_by_rate_row', array( $row, Wcsdm_Distance::from_km( '3' ) ) ) );
	}

	public function test_label_shows_distance_when_enabled():void {
		$row    = $this->rate_row( 100, 2 );
		$method = $this->create_method(
			array(
				'title'         => 'Delivery',
				'show_distance' => 'yes',
			)
		);

		$this->assertSame( 'Delivery (Distance: 3.5 km)', $this->call_private( $method, 'get_rate_label_by_rate_row', array( $row, Wcsdm_Distance::from_km( '3.5' ) ) ) );
	}

	// ---------------------------------------------------------------------
	// Edge cases.
	// ---------------------------------------------------------------------

	/**
	 * @dataProvider data_total_cost_type
	 *
	 * @param string $type Total cost type.
	 */
	public function test_package_without_shippable_items_costs_zero( string $type ):void {
		$row    = $this->rate_row( 100, 2 );
		$method = $this->create_method(
			array(
				'total_cost_type' => $type,
				'table_rates'     => array( $row ),
			)
		);

		$virtual = $this->create_product( 10 );
		$virtual->set_virtual( true );
		$virtual->save();

		// Flat types used to call min()/max() on an empty array, which throws on PHP 8.
		$this->assertEqualsWithDelta( 0, (float) $this->cost( $method, $row, $this->fill_cart( array( array( $virtual, 1 ) ) ) ), 0.0001 );
	}

	public function test_fixed_discount_larger_than_cost_is_clamped_to_zero():void {
		$row    = $this->rate_row( 100, 2 );
		$method = $this->create_method(
			array(
				'discount'      => '50',
				'discount_type' => 'fixed',
				'table_rates'   => array( $row ),
			)
		);

		$package = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );

		$this->assertEqualsWithDelta( 0, (float) $this->cost( $method, $row, $package ), 0.0001 );
	}

	public function test_rate_cost_filter():void {
		$row    = $this->rate_row( 100, 2 );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$package  = $this->fill_cart( array( array( $this->create_product(), 1 ) ) );
		$callback = function ( $cost ) {
			return $cost + 1.5;
		};

		add_filter( 'wcsdm_rate_cost', $callback );

		$this->assertEqualsWithDelta( 21.5, (float) $this->cost( $method, $row, $package ), 0.0001 );

		remove_filter( 'wcsdm_rate_cost', $callback );
	}
}
