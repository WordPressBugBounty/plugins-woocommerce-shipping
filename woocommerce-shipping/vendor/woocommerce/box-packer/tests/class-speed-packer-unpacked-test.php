<?php

namespace WooCommerce\BoxPacker\UnitTests;

use PHPUnit\Framework\TestCase;
use WooCommerce\BoxPacker\Package;
use WooCommerce\BoxPacker\WC_Boxpack;

/**
 * The Speed Packer's fast path shares one list between the `unpacked` of its packages. Reading
 * `unpacked` must still behave like the plain array property of 1.3.0.
 */
class Speed_Packer_Unpacked_Test extends TestCase {

	/**
	 * 1,000 cubes of 10 mm, 4 per 20x20x10 mm box: 250 packages.
	 *
	 * @return Package[]
	 */
	private function pack_identical_units( int $units ): array {
		$packer = ( new WC_Boxpack( 'mm', 'g', 'original' ) )->get_packer();
		$packer->add_box( 20, 20, 10, 0, 1000000 )->set_id( 'box' );
		$packer->add_item( 10, 10, 10, 1, '', array(), $units );
		ob_start();
		$packer->pack();
		ob_end_clean();

		return $packer->get_packages();
	}

	public function test_unpacked_lists_the_units_left_after_each_package() {
		$packages = $this->pack_identical_units( 1000 );
		$this->assertCount( 250, $packages );

		$item = $packages[0]->packed[0];
		foreach ( $packages as $k => $package ) {
			$left = 1000 - 4 * ( $k + 1 );
			$this->assertTrue( is_array( $package->unpacked ), "package $k" );
			$this->assertSame( array_fill( 0, $left, $item ), $package->unpacked, "package $k" );
			$this->assertSame( $left > 0, isset( $package->unpacked ) && ! empty( $package->unpacked ), "package $k" );
			$this->assertSame( $left > 0, (bool) $package->unpacked, "package $k" );
			$this->assertFalse( true === $package->unpacked, "package $k" );
		}
	}

	public function test_unpacked_can_be_written_and_cloned() {
		$packages = $this->pack_identical_units( 1000 );
		$package  = $packages[100];

		$copy = clone $package;
		$this->assertCount( 1000 - 4 * 101, $copy->unpacked );

		$package->unpacked = true;
		$this->assertTrue( $package->unpacked );
		$this->assertCount( 1000 - 4 * 101, $copy->unpacked );

		$package->unpacked = array();
		$this->assertSame( array(), $package->unpacked );
	}

	public function test_unpacked_can_be_unset() {
		$packages = $this->pack_identical_units( 1000 );
		$package  = $packages[100];

		unset( $package->unpacked );
		$this->assertFalse( isset( $package->unpacked ) );
		$this->assertArrayNotHasKey( 'unpacked', get_object_vars( $package ) );
		$this->assertCount( 1000 - 4 * 102, $packages[101]->unpacked );

		$package->unpacked = array( 'a' );
		$this->assertSame( array( 'a' ), $package->unpacked );
	}

	public function test_unpacked_survives_serialize() {
		$packages = $this->pack_identical_units( 1000 );
		$copies   = unserialize( serialize( $packages ) );
		$this->assertCount( 250, $copies );

		// Within one payload the packages still share their items, as before serialize().
		$item = $copies[0]->packed[0];
		foreach ( $copies as $k => $copy ) {
			$left = 1000 - 4 * ( $k + 1 );
			$this->assertTrue( is_array( $copy->unpacked ), "package $k" );
			$this->assertSame( array_fill( 0, $left, $item ), $copy->unpacked, "package $k" );
			$this->assertSame( $left > 0, isset( $copy->unpacked ) && ! empty( $copy->unpacked ), "package $k" );
			$this->assertEquals( $packages[ $k ], $copy, "package $k" );
		}

		$one = unserialize( serialize( $packages[10] ) );
		$this->assertEquals( $packages[10]->unpacked, $one->unpacked );

		$one->unpacked = true;
		$this->assertTrue( $one->unpacked );
	}

	public function test_serialized_packages_grow_linearly() {
		$bytes = strlen( serialize( $this->pack_identical_units( 9999 ) ) );

		// One list per package would be over 100 MB.
		$this->assertLessThan( 4 * 1024 * 1024, $bytes );
	}

	public function test_packages_serialized_by_1_4_0_still_unserialize() {
		$packages = unserialize( 'a:2:{i:0;O:29:"WooCommerce\BoxPacker\Package":11:{s:2:"id";s:3:"box";s:4:"type";s:3:"box";s:6:"weight";d:1;s:6:"volume";d:2;s:6:"length";d:3;s:5:"width";d:4;s:6:"height";d:5;s:5:"value";d:6;s:8:"unpacked";a:2:{i:0;s:1:"a";i:1;s:1:"b";}s:6:"packed";a:0:{}s:7:"percent";N;}i:1;O:29:"WooCommerce\BoxPacker\Package":11:{s:2:"id";s:0:"";s:4:"type";s:3:"box";s:6:"weight";d:1;s:6:"volume";d:2;s:6:"length";d:3;s:5:"width";d:4;s:6:"height";d:5;s:5:"value";d:6;s:8:"unpacked";b:1;s:6:"packed";a:0:{}s:7:"percent";N;}}' );

		$this->assertEquals( new Package( 'box', 'box', 1, 2, 3, 4, 5, 6, array( 'a', 'b' ) ), $packages[0] );
		$this->assertEquals( new Package( '', 'box', 1, 2, 3, 4, 5, 6, true ), $packages[1] );
		$this->assertSame( array( 'a', 'b' ), $packages[0]->unpacked );
		$this->assertTrue( $packages[1]->unpacked );
	}

	public function test_undefined_property_still_warns() {
		$packages = $this->pack_identical_units( 1000 );
		if ( PHP_VERSION_ID >= 80000 ) {
			$this->expectWarning();
		} else {
			$this->expectNotice();
		}
		$packages[100]->no_such_property;
	}

	public function test_memory_kept_by_packages_grows_linearly() {
		$before   = memory_get_usage();
		$packages = $this->pack_identical_units( 9999 );
		$kept     = memory_get_usage() - $before;

		$this->assertCount( 2500, $packages );
		// One list per package would be about 9,999² / 8 entries of 16 bytes, over 190 MB.
		$this->assertLessThan( 16 * 1024 * 1024, $kept );
	}
}
