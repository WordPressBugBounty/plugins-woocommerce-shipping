<?php

namespace WooCommerce\BoxPacker\UnitTests;

use PHPUnit\Framework\TestCase;
use WooCommerce\BoxPacker\Abstract_Packer;
use WooCommerce\BoxPacker\WC_Boxpack;

/**
 * Both packers refuse carts too large to pack in a few seconds, before any packing runs.
 */
class Cart_Size_Limit_Test extends TestCase {

	protected function tearDown(): void {
		cleanup_test_wordpress_data();
	}

	/**
	 * One line takes the fast paths (1,000 units is more than the Accurate Packer's 266-unit probe
	 * list); a second line forces the normal path.
	 */
	public function library_and_path_provider(): array {
		return array(
			'accurate, one line'  => array( 'dvdoug', false ),
			'accurate, two lines' => array( 'dvdoug', true ),
			'speed, one line'     => array( 'original', false ),
			'speed, two lines'    => array( 'original', true ),
		);
	}

	public function library_provider(): array {
		return array(
			'accurate' => array( 'dvdoug' ),
			'speed'    => array( 'original' ),
		);
	}

	/**
	 * @dataProvider library_and_path_provider
	 */
	public function test_unit_limit_boundary( string $library, bool $two_lines ) {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return 1000;
		} );

		$this->assertCount( 8, $this->pack_cubes( $library, 1000, $two_lines ) );
		$this->assertSame( array(), $this->pack_cubes( $library, 1001, $two_lines ) );
	}

	/**
	 * The filter gets the default for the cart's path, and whether the cart takes the fast path.
	 *
	 * @dataProvider library_and_path_provider
	 */
	public function test_unit_limit_filter_arguments( string $library, bool $two_lines ) {
		$packer = $this->new_mm_packer( $library );
		if ( $two_lines ) {
			$packer->add_item( 10, 10, 10, 1, '', array(), 5 );
		}
		$packer->add_item( 10, 10, 10, 1, '', array(), 5 );

		$calls = array();
		add_filter(
			'woocommerce_box_packer_max_units',
			function ( $max_units, $filtered_packer, $fast_path ) use ( &$calls, $packer ) {
				$this->assertSame( $packer, $filtered_packer );
				$calls[] = array( $max_units, $fast_path );

				return $max_units;
			},
			10,
			3
		);
		$this->pack( $packer );

		// The Accurate Packer's fast path needs PHP 8; the Speed Packer's runs on every version.
		$fast_path = ! $two_lines && ( 'original' === $library || PHP_VERSION_ID >= 80000 );
		$this->assertSame( array( array( $fast_path ? 30000 : 3000, $fast_path ) ), $calls );
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_default_limit_for_one_line( string $library ) {
		if ( 'dvdoug' === $library && PHP_VERSION_ID < 80000 ) {
			$this->assertSame( array(), $this->pack_cubes( $library, 3001, false ) );

			return;
		}

		$this->assertCount( 240, $this->pack_cubes( $library, 30000, false ) );
		$this->assertSame( array(), $this->pack_cubes( $library, 30001, false ) );
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_default_limit_for_two_lines( string $library ) {
		$this->assertCount( 24, $this->pack_cubes( $library, 3000, true ) );
		$this->assertSame( array(), $this->pack_cubes( $library, 3001, true ) );
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_negative_quantity_does_not_offset_other_lines( string $library ) {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return 1000;
		} );

		$packer = $this->new_mm_packer( $library );
		$packer->add_item( 10, 10, 10, 1, '', array(), 1001 );
		$packer->add_item( 10, 10, 10, 1, '', array(), -1 );

		$this->assertSame( array(), $this->pack( $packer ) );
	}

	/**
	 * The Speed Packer stores one entry per unit, so it must not store a cart over the limit at all.
	 *
	 * @dataProvider library_provider
	 */
	public function test_absurd_quantity_returns_quickly( string $library ) {
		$packer = ( new WC_Boxpack( 'in', 'lbs', $library ) )->get_packer();
		$packer->add_box( 12, 12, 12, 0, 50 )->set_id( 'box' );

		$start = microtime( true );
		$packer->add_item( 2, 2, 2, 0.5, '', array(), 100000000 );
		$this->assertSame( array(), $this->pack( $packer ) );
		$this->assertLessThan( 1, microtime( true ) - $start );
	}

	/**
	 * A refusal is logged, not printed: printed text breaks the JSON of Store API responses.
	 *
	 * @dataProvider library_provider
	 */
	public function test_refusal_is_logged_not_printed( string $library ) {
		global $test_log_entries;
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return 1000;
		} );

		$packer = $this->new_mm_packer( $library );
		$packer->add_item( 10, 10, 10, 1, '', array(), 1001 );

		$this->expectOutputString( '' );
		$packer->pack();

		$this->assertSame(
			array( array( 'warning', 'Packing error: Too many items to pack: 1,001 units, the limit is 1,000.', array( 'source' => 'box-packer' ) ) ),
			$test_log_entries
		);
	}

	/**
	 * A cart with nothing in it is not an error, so it writes nothing to the log. Shipping methods
	 * call pack() on every rate calculation, also when they skipped every item.
	 *
	 * @dataProvider library_provider
	 */
	public function test_empty_pack_logs_nothing( string $library ) {
		global $test_log_entries;
		$this->expectOutputString( '' );

		$never_added = $this->new_mm_packer( $library );
		$never_added->pack();
		$this->assertSame( array(), $never_added->get_packages() );

		$cleared = $this->new_mm_packer( $library );
		$cleared->add_item( 10, 10, 10, 1, '', array(), 5 );
		$cleared->clear_items();
		$cleared->pack();
		$this->assertSame( array(), $cleared->get_packages() );

		$no_quantity = $this->new_mm_packer( $library );
		$no_quantity->add_item( 10, 10, 10, 1, '', array(), 0 );
		$no_quantity->pack();
		$this->assertSame( array(), $no_quantity->get_packages() );

		$this->assertEmpty( $test_log_entries );
	}

	public function unusable_limit_provider(): array {
		return array(
			'null'         => array( null ),
			'empty string' => array( '' ),
			'false'        => array( false ),
			'true'         => array( true ),
			'zero'         => array( 0 ),
			'negative'     => array( -5 ),
			'not a number' => array( 'many' ),
			'NAN'          => array( NAN ),
		);
	}

	/**
	 * A callback that returns nothing for some carts must not refuse them, and must not lift the
	 * limit for them either.
	 *
	 * @dataProvider unusable_limit_provider
	 *
	 * @param mixed $value The filtered value.
	 */
	public function test_unusable_unit_limit_keeps_the_default( $value ) {
		add_filter( 'woocommerce_box_packer_max_units', function () use ( $value ) {
			return $value;
		} );

		foreach ( array( 'dvdoug', 'original' ) as $library ) {
			$this->assertCount( 24, $this->pack_cubes( $library, 3000, true ), $library );
			$this->assertSame( array(), $this->pack_cubes( $library, 3001, true ), $library );
		}
	}

	/**
	 * The fast-path default still applies to the Speed Packer's add_item() cap.
	 *
	 * @dataProvider unusable_limit_provider
	 *
	 * @param mixed $value The filtered value.
	 */
	public function test_unusable_unit_limit_keeps_the_fast_path_default( $value ) {
		add_filter( 'woocommerce_box_packer_max_units', function () use ( $value ) {
			return $value;
		} );

		$this->assertCount( 240, $this->pack_cubes( 'original', 30000, false ) );
		$this->assertSame( array(), $this->pack_cubes( 'original', 30001, false ) );
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_callback_that_sets_one_path_only_leaves_the_other_at_its_default( string $library ) {
		add_filter(
			'woocommerce_box_packer_max_units',
			function ( $max_units, $packer, $fast_path ) {
				if ( $fast_path ) {
					return 50000;
				}
			},
			10,
			3
		);

		$this->assertCount( 24, $this->pack_cubes( $library, 3000, true ) );
		$this->assertSame( array(), $this->pack_cubes( $library, 3001, true ) );
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_inf_turns_the_unit_limit_off( string $library ) {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return INF;
		} );

		$this->assertCount( 25, $this->pack_cubes( $library, 3001, true ) );
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_numeric_string_unit_limit_is_used( string $library ) {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return '1000';
		} );

		$this->assertCount( 8, $this->pack_cubes( $library, 1000, true ) );
		$this->assertSame( array(), $this->pack_cubes( $library, 1001, true ) );
	}

	/**
	 * @dataProvider unusable_limit_provider
	 *
	 * @param mixed $value The filtered value.
	 */
	public function test_unusable_volume_limit_keeps_the_default( $value ) {
		add_filter( 'woocommerce_box_packer_max_volume', function () use ( $value ) {
			return $value;
		} );

		// One item of 1e15 mm³ is at the default limit. It fits no box, so it is one unpacked package.
		$packer = $this->new_mm_packer( 'dvdoug' );
		$packer->add_item( 100000, 100000, 100000, 1 );
		$this->assertCount( 1, $this->pack( $packer ) );

		$packer = $this->new_mm_packer( 'dvdoug' );
		$packer->add_item( 100000, 100000, 100000, 1, '', array(), 2 );
		$this->assertSame( array(), $this->pack( $packer ) );
	}

	public function test_speed_packer_counts_from_zero_after_pack() {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return 1000;
		} );

		$packer = $this->new_mm_packer( 'original' );
		$packer->add_item( 10, 10, 10, 1, '', array(), 1000 );
		$this->assertCount( 8, $this->pack( $packer ) );
		$packer->add_item( 10, 10, 10, 1, '', array(), 1000 );
		$this->assertCount( 8, $this->pack( $packer ) );

		// A refused cart leaves no packages from the last one.
		$packer->add_item( 10, 10, 10, 1, '', array(), 1001 );
		$this->assertSame( array(), $this->pack( $packer ) );

		// clear_items() resets the count too.
		$packer->add_item( 10, 10, 10, 1, '', array(), 1000 );
		$packer->clear_items();
		$packer->add_item( 10, 10, 10, 1, '', array(), 1000 );
		$this->assertCount( 8, $this->pack( $packer ) );
	}

	/**
	 * @dataProvider library_and_path_provider
	 */
	public function test_volume_limit_boundary( string $library, bool $two_lines ) {
		if ( 'original' === $library ) {
			$this->markTestSkipped( 'Only the Accurate Packer has a volume limit; the Speed Packer sums volumes as floats.' );
		}
		// 1,000 cubes of 10 mm hold 1,000,000 mm³.
		add_filter( 'woocommerce_box_packer_max_volume', function () {
			return 1000000;
		} );

		$this->assertCount( 8, $this->pack_cubes( $library, 1000, $two_lines ) );
		$this->assertSame( array(), $this->pack_cubes( $library, 1001, $two_lines ) );
	}

	/**
	 * Total item volume over PHP_INT_MAX made ItemList::getVolume() throw a TypeError. Raising both
	 * limits as far as the filters go must not bring it back.
	 */
	public function test_volume_over_int_range_is_refused_even_with_raised_limits() {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return PHP_INT_MAX;
		} );
		add_filter( 'woocommerce_box_packer_max_volume', function () {
			return INF;
		} );

		$packer = ( new WC_Boxpack( 'in', 'lbs', 'dvdoug' ) )->get_packer();
		$packer->add_box( 110, 110, 110, 0, 150 )->set_id( 'box' );
		$packer->add_item( 100, 100, 100, 1, '', array(), 600000000 );

		$start = microtime( true );
		$this->assertSame( array(), $this->pack( $packer ) );
		$this->assertLessThan( 1, microtime( true ) - $start );
	}

	/**
	 * Pack cubes of 10 mm into 50 mm boxes (125 per box).
	 *
	 * @param string $library   Packer library.
	 * @param int    $units     Units in total.
	 * @param bool   $two_lines Split one unit off into a second line.
	 */
	private function pack_cubes( string $library, int $units, bool $two_lines ): array {
		$packer = $this->new_mm_packer( $library );
		if ( $two_lines ) {
			$packer->add_item( 10, 10, 10, 1, '', array(), $units - 1 );
			$packer->add_item( 10, 10, 10, 1, '', array(), 1 );
		} else {
			$packer->add_item( 10, 10, 10, 1, '', array(), $units );
		}

		return $this->pack( $packer );
	}

	private function new_mm_packer( string $library ): Abstract_Packer {
		$packer = ( new WC_Boxpack( 'mm', 'g', $library ) )->get_packer();
		$packer->add_box( 50, 50, 50, 0, 1000000 )->set_id( 'box' );

		return $packer;
	}

	private function pack( Abstract_Packer $packer ): array {
		ob_start();
		$packer->pack();
		ob_end_clean();

		return $packer->get_packages();
	}
}
