<?php

namespace WooCommerce\BoxPacker\UnitTests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/golden/class-golden-cases.php';

/**
 * The packing result must stay identical to box-packer 1.3.0. See tests/golden/class-golden-cases.php.
 */
class Golden_Master_Test extends TestCase {

	/**
	 * Some carts have more units than the default limit for their path (3,000 for the Accurate
	 * Packer on PHP 7.4). This test checks how carts pack, so it lifts the unit limit;
	 * Cart_Size_Limit_Test checks the limit.
	 */
	protected function setUp(): void {
		add_filter( 'woocommerce_box_packer_max_units', function () {
			return PHP_INT_MAX;
		} );
	}

	protected function tearDown(): void {
		cleanup_test_wordpress_data();
	}

	public function library_provider(): array {
		return array(
			'original' => array( 'original' ),
			'dvdoug'   => array( 'dvdoug' ),
		);
	}

	/**
	 * @dataProvider library_provider
	 */
	public function test_packing_matches_1_3_0( string $library ) {
		$expected = $this->load_expected( $library );

		$differences = array();
		$actual      = array();
		foreach ( Golden_Cases::all( $library ) as $label => $make_packer ) {
			$actual[ $label ] = Golden_Cases::pack_and_digest( $make_packer() );
			if ( ! isset( $expected[ $label ] ) || $expected[ $label ] !== $actual[ $label ] ) {
				$differences[] = $label;
			}
		}

		$this->assertSame( array_keys( $expected ), array_keys( $actual ), 'The golden master cases changed; regenerate the expected files from box-packer 1.3.0.' );
		$this->assertSame(
			array(),
			array_slice( $differences, 0, 20 ),
			sprintf( '%d of %d carts pack differently from box-packer 1.3.0 (%s). The first 20 are listed.', count( $differences ), count( $actual ), $library )
		);
	}

	private function load_expected( string $library ): array {
		$expected = $this->read_digests( __DIR__ . "/golden/expected-{$library}.txt" );

		// PHP 7 sorts are not stable, so 1.3.0 itself packs some carts differently there. Those
		// cases, and only those, are listed in the -php7 file.
		if ( PHP_VERSION_ID < 80000 ) {
			$overrides = $this->read_digests( __DIR__ . "/golden/expected-{$library}-php7.txt" );
			$this->assertSame( array(), array_diff_key( $overrides, $expected ), 'The PHP 7 overrides name cases that do not exist.' );
			$expected = array_replace( $expected, $overrides );
		}

		return $expected;
	}

	private function read_digests( string $file ): array {
		$digests = array();
		foreach ( file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
			list( $label, $digest ) = explode( ' ', $line, 2 );
			$digests[ $label ] = $digest;
		}

		return $digests;
	}
}
