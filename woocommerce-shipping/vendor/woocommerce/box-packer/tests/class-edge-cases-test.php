<?php

namespace WooCommerce\BoxPacker\UnitTests;

use PHPUnit\Framework\TestCase;
use WooCommerce\BoxPacker\DVDoug\Item;
use WooCommerce\BoxPacker\Vendor\DVDoug\BoxPacker\ItemList;
use WooCommerce\BoxPacker\WC_Boxpack;

/**
 * Inputs that box-packer 1.3.0 accepted and the 1.4.0 changes must keep accepting.
 */
class Edge_Cases_Test extends TestCase {

	public function test_speed_packer_skips_a_line_with_no_quantity() {
		$packer = ( new WC_Boxpack( 'in', 'lbs', 'original' ) )->get_packer();
		$packer->add_box( 10, 10, 10 );

		// Empty dimensions would make the Item constructor throw a TypeError on PHP 8.
		$packer->add_item( '', '', '', '', '', array(), 0 );
		ob_start();
		$packer->pack();
		ob_end_clean();

		$this->assertSame( array(), $packer->get_packages() );
	}

	public function test_speed_packer_packs_one_unit_for_a_fractional_quantity() {
		$packer = ( new WC_Boxpack( 'in', 'lbs', 'original' ) )->get_packer();
		$packer->add_box( 10, 10, 10 );

		// 1.3.0 packed one unit for qty 0.5; keep that.
		$packer->add_item( 1, 1, 1, 1, '', array(), 0.5 );
		ob_start();
		$packer->pack();
		ob_end_clean();

		$packages = $packer->get_packages();
		$this->assertCount( 1, $packages );
		$this->assertCount( 1, $packages[0]->packed );
	}

	public function test_item_list_from_array_accepts_any_keys() {
		$small = new Item( 'in', 'lbs', 1, 1, 1, 1 );
		$large = new Item( 'in', 'lbs', 2, 2, 2, 1 );

		$list = ItemList::fromArray( array( 5 => $small, 9 => $large ) );

		$this->assertSame( 2, $list->count() );
		$this->assertSame( array( $large, $small ), iterator_to_array( $list, false ) );
	}
}
