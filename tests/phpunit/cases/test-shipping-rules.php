<?php
/**
 * Tests for the table rate rule engine (which rate row matches).
 *
 * @group rates
 * @group rules
 */
class Test_Wcsdm_Shipping_Rules extends Wcsdm_Unit_Test_Case {

	/**
	 * Run the private rule matcher for a distance in km.
	 *
	 * @param Wcsdm_Shipping_Method $method  Method.
	 * @param string                $km      Distance in km.
	 * @param array                 $package Package.
	 *
	 * @return array|null
	 */
	private function match( Wcsdm_Shipping_Method $method, string $km, array $package ) {
		return $this->call_private( $method, 'get_rate_row_match_rules', array( Wcsdm_Distance::from_km( $km ), $package ) );
	}

	/**
	 * Package with $quantity pieces of one product priced $price.
	 *
	 * @param int       $quantity Quantity.
	 * @param float|int $price    Price.
	 *
	 * @return array
	 */
	private function package_with( int $quantity, $price = 10 ):array {
		return $this->fill_cart( array( array( $this->create_product( $price ), $quantity ) ) );
	}

	// ---------------------------------------------------------------------
	// Min Order Quantity (fixed in 3.1.5).
	// ---------------------------------------------------------------------

	/**
	 * Data for min order quantity.
	 *
	 * @return array
	 */
	public function data_min_order_quantity():array {
		return array(
			'below minimum'      => array( 2, '3', false ),
			'equal to minimum'   => array( 3, '3', true ),
			'above minimum'      => array( 5, '3', true ),
			'rule blank'         => array( 1, '', true ),
			'rule zero'          => array( 1, '0', true ),
		);
	}

	/**
	 * @dataProvider data_min_order_quantity
	 *
	 * @param int    $quantity Cart quantity.
	 * @param string $min      Min order quantity rule value.
	 * @param bool   $matches  Whether the row should match.
	 */
	public function test_min_order_quantity( int $quantity, string $min, bool $matches ):void {
		$row    = $this->rate_row( 10, 1, array( 'min_order_quantity' => $min ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$result = $this->match( $method, '5', $this->package_with( $quantity ) );

		if ( $matches ) {
			$this->assertSame( $row, $result );
		} else {
			$this->assertNull( $result );
		}
	}

	public function test_min_order_quantity_counts_pieces_across_cart_lines():void {
		$row    = $this->rate_row( 10, 1, array( 'min_order_quantity' => '4' ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$package = $this->fill_cart(
			array(
				array( $this->create_product(), 2 ),
				array( $this->create_product(), 2 ),
			)
		);

		$this->assertSame( $row, $this->match( $method, '5', $package ) );
	}

	public function test_min_order_quantity_falls_through_to_next_row():void {
		$bulk    = $this->rate_row( 10, 1, array( 'min_order_quantity' => '10', 'title' => 'Bulk' ) );
		$regular = $this->rate_row( 10, 2, array( 'title' => 'Regular' ) );
		$method  = $this->create_method( array( 'table_rates' => array( $bulk, $regular ) ) );

		$this->assertSame( $regular, $this->match( $method, '5', $this->package_with( 3 ) ) );
		$this->assertSame( $bulk, $this->match( $method, '5', $this->package_with( 12 ) ) );
	}

	// ---------------------------------------------------------------------
	// Max Order Quantity.
	// ---------------------------------------------------------------------

	/**
	 * Data for max order quantity.
	 *
	 * @return array
	 */
	public function data_max_order_quantity():array {
		return array(
			'below maximum'    => array( 2, '3', true ),
			'equal to maximum' => array( 3, '3', true ),
			'above maximum'    => array( 4, '3', false ),
			'rule blank'       => array( 99, '', true ),
			'rule zero'        => array( 99, '0', true ),
		);
	}

	/**
	 * @dataProvider data_max_order_quantity
	 *
	 * @param int    $quantity Cart quantity.
	 * @param string $max      Max order quantity rule value.
	 * @param bool   $matches  Whether the row should match.
	 */
	public function test_max_order_quantity( int $quantity, string $max, bool $matches ):void {
		$row    = $this->rate_row( 10, 1, array( 'max_order_quantity' => $max ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$result = $this->match( $method, '5', $this->package_with( $quantity ) );

		$matches ? $this->assertSame( $row, $result ) : $this->assertNull( $result );
	}

	public function test_min_and_max_order_quantity_together_form_a_range():void {
		$row    = $this->rate_row( 10, 1, array( 'min_order_quantity' => '2', 'max_order_quantity' => '4' ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$this->assertNull( $this->match( $method, '5', $this->package_with( 1 ) ) );
		$this->assertSame( $row, $this->match( $method, '5', $this->package_with( 2 ) ) );
		$this->assertSame( $row, $this->match( $method, '5', $this->package_with( 4 ) ) );
		$this->assertNull( $this->match( $method, '5', $this->package_with( 5 ) ) );
	}

	// ---------------------------------------------------------------------
	// Min / Max Order Amount (cart subtotal).
	// ---------------------------------------------------------------------

	/**
	 * Data for order amount rules.
	 *
	 * @return array
	 */
	public function data_order_amount():array {
		return array(
			'min: below'        => array( 'min_order_amount', '50', 40, false ),
			'min: equal'        => array( 'min_order_amount', '50', 50, true ),
			'min: above'        => array( 'min_order_amount', '50', 60, true ),
			'min: blank'        => array( 'min_order_amount', '', 1, true ),
			'max: below'        => array( 'max_order_amount', '50', 40, true ),
			'max: equal'        => array( 'max_order_amount', '50', 50, true ),
			'max: above'        => array( 'max_order_amount', '50', 60, false ),
			'max: zero'         => array( 'max_order_amount', '0', 1000, true ),
			'min: decimal edge' => array( 'min_order_amount', '49.99', 49.99, true ),
		);
	}

	/**
	 * @dataProvider data_order_amount
	 *
	 * @param string $rule     Rule key.
	 * @param string $value    Rule value.
	 * @param float  $subtotal Cart subtotal (one item at this price).
	 * @param bool   $matches  Whether the row should match.
	 */
	public function test_order_amount( string $rule, string $value, $subtotal, bool $matches ):void {
		$row    = $this->rate_row( 10, 1, array( $rule => $value ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$result = $this->match( $method, '5', $this->package_with( 1, $subtotal ) );

		$matches ? $this->assertSame( $row, $result ) : $this->assertNull( $result );
	}

	// ---------------------------------------------------------------------
	// Max Distance and row ordering.
	// ---------------------------------------------------------------------

	/**
	 * Data for max distance.
	 *
	 * @return array
	 */
	public function data_max_distance():array {
		return array(
			'inside'         => array( '4.9', true ),
			'on the boundary' => array( '5', true ),
			'just outside'   => array( '5.01', false ),
		);
	}

	/**
	 * @dataProvider data_max_distance
	 *
	 * @param string $km      Distance in km.
	 * @param bool   $matches Whether the row should match.
	 */
	public function test_max_distance( string $km, bool $matches ):void {
		$row    = $this->rate_row( 5, 1 );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$result = $this->match( $method, $km, $this->package_with( 1 ) );

		$matches ? $this->assertSame( $row, $result ) : $this->assertNull( $result );
	}

	public function test_max_distance_uses_configured_unit():void {
		$row    = $this->rate_row( 5, 1 );
		$method = $this->create_method(
			array(
				'distance_unit' => 'mi',
				'table_rates'   => array( $row ),
			)
		);

		// 7 km is ~4.35 mi, inside a 5 mi limit even though it is over 5 km.
		$this->assertSame( $row, $this->match( $method, '7', $this->package_with( 1 ) ) );
		// 9 km is ~5.59 mi.
		$this->assertNull( $this->match( $method, '9', $this->package_with( 1 ) ) );
	}

	public function test_first_matching_row_wins():void {
		$near   = $this->rate_row( 5, 1, array( 'title' => 'Near' ) );
		$mid    = $this->rate_row( 10, 2, array( 'title' => 'Mid' ) );
		$far    = $this->rate_row( 20, 3, array( 'title' => 'Far' ) );
		$method = $this->create_method( array( 'table_rates' => array( $near, $mid, $far ) ) );

		$package = $this->package_with( 1 );

		$this->assertSame( $near, $this->match( $method, '3', $package ) );
		$this->assertSame( $mid, $this->match( $method, '7', $package ) );
		$this->assertSame( $far, $this->match( $method, '15', $package ) );
		$this->assertNull( $this->match( $method, '25', $package ) );
	}

	public function test_no_table_rates_returns_null():void {
		$method = $this->create_method( array( 'table_rates' => array() ) );

		$this->assertNull( $this->match( $method, '1', $this->package_with( 1 ) ) );
	}

	public function test_all_rules_must_pass():void {
		$row    = $this->rate_row(
			10,
			1,
			array(
				'min_order_quantity' => '2',
				'min_order_amount'   => '30',
			)
		);
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		// Quantity ok, amount too low.
		$this->assertNull( $this->match( $method, '5', $this->package_with( 2, 10 ) ) );
		// Amount ok, quantity too low.
		$this->assertNull( $this->match( $method, '5', $this->package_with( 1, 40 ) ) );
		// Both ok.
		$this->assertSame( $row, $this->match( $method, '5', $this->package_with( 2, 20 ) ) );
		// Both ok, distance too far.
		$this->assertNull( $this->match( $method, '11', $this->package_with( 2, 20 ) ) );
	}

	// ---------------------------------------------------------------------
	// Filters.
	// ---------------------------------------------------------------------

	public function test_pre_filter_short_circuits_matching():void {
		$custom = $this->rate_row( 1, 99, array( 'title' => 'Custom' ) );
		$method = $this->create_method( array( 'table_rates' => array( $this->rate_row( 10, 1 ) ) ) );

		$callback = static function () use ( $custom ) {
			return $custom;
		};

		add_filter( 'wcsdm_rate_row_match_rules_pre', $callback );

		$this->assertSame( $custom, $this->match( $method, '50', $this->package_with( 1 ) ) );

		remove_filter( 'wcsdm_rate_row_match_rules_pre', $callback );
	}

	public function test_post_filter_can_replace_match():void {
		$method = $this->create_method( array( 'table_rates' => array( $this->rate_row( 10, 1 ) ) ) );

		$callback = static function () {
			return null;
		};

		add_filter( 'wcsdm_rate_row_match_rules', $callback );

		$this->assertNull( $this->match( $method, '5', $this->package_with( 1 ) ) );

		remove_filter( 'wcsdm_rate_row_match_rules', $callback );
	}

	// ---------------------------------------------------------------------
	// Min Distance.
	// ---------------------------------------------------------------------

	/**
	 * Data for min distance.
	 *
	 * @return array
	 */
	public function data_min_distance():array {
		return array(
			'below minimum'   => array( '1.99', '2', false ),
			'on the boundary' => array( '2', '2', true ),
			'above minimum'   => array( '4', '2', true ),
			'rule blank'      => array( '0.5', '', true ),
			'rule zero'       => array( '0.5', '0', true ),
		);
	}

	/**
	 * @dataProvider data_min_distance
	 *
	 * @param string $km      Distance in km.
	 * @param string $min     Min distance rule value.
	 * @param bool   $matches Whether the row should match.
	 */
	public function test_min_distance( string $km, string $min, bool $matches ):void {
		$row    = $this->rate_row( 5, 1, array( 'min_distance' => $min ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		$result = $this->match( $method, $km, $this->package_with( 1 ) );

		$matches ? $this->assertSame( $row, $result ) : $this->assertNull( $result );
	}

	public function test_min_distance_uses_configured_unit():void {
		$row    = $this->rate_row( 10, 1, array( 'min_distance' => '2' ) );
		$method = $this->create_method(
			array(
				'distance_unit' => 'mi',
				'table_rates'   => array( $row ),
			)
		);

		// 3 km is ~1.86 mi, below a 2 mi minimum.
		$this->assertNull( $this->match( $method, '3', $this->package_with( 1 ) ) );
		// 4 km is ~2.49 mi.
		$this->assertSame( $row, $this->match( $method, '4', $this->package_with( 1 ) ) );
	}

	public function test_min_distance_leaves_a_no_delivery_gap():void {
		$row    = $this->rate_row( 10, 1, array( 'min_distance' => '1' ) );
		$method = $this->create_method( array( 'table_rates' => array( $row ) ) );

		// No row covers distances under 1 km, so there is no rate there.
		$this->assertNull( $this->match( $method, '0.5', $this->package_with( 1 ) ) );
		$this->assertSame( $row, $this->match( $method, '1.5', $this->package_with( 1 ) ) );
	}
}
