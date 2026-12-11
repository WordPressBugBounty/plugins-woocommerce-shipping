<?php
/**
 * Golden master cases: a fixed set of carts whose packing result must not change.
 *
 * Every case is packed and reduced to a digest of the full result: for every package, in output
 * order, the box id and type, the exact weight, volume, dimensions, value and `percent`, and which
 * lines are in `packed` and `unpacked`. No consumer uses `percent` for rates, but Flat Rate Boxes
 * writes it to its debug log, and the Speed Packer fast path computes it itself.
 *
 * The expected digests in `expected-<library>.txt` (plus `expected-<library>-php7.txt`, the cases
 * that differ on PHP 7) were produced by box-packer 1.3.0. To check a
 * change to the packers, run the test. Only regenerate the files when a change to the packing
 * result is intended, and say so in the changelog (see `generate.php`).
 *
 * @package WooCommerce\BoxPacker
 */

namespace WooCommerce\BoxPacker\UnitTests;

use WooCommerce\BoxPacker\Abstract_Packer;
use WooCommerce\BoxPacker\WC_Boxpack;

class Golden_Cases {

	/**
	 * Scenarios: [ box set, prefer_packets, lines: [ l, w, h, weight, value, (qty) ] ..., (quantities) ].
	 * A line without its own qty gets the case quantity.
	 */
	const SCENARIOS = array(
		'fedex-cube2'          => array( 'fedex', true, array( array( 2, 2, 2, 0.5, 10 ) ) ),
		'fedex-thin'           => array( 'fedex', true, array( array( 10, 8, 0.5, 0.1, 5 ) ) ),
		'fedex-heavy'          => array( 'fedex', true, array( array( 3, 3, 3, 7.5, 5 ) ) ),
		'fedex-toolarge'       => array( 'fedex', true, array( array( 60, 40, 30, 1, 5 ) ) ),
		'fedex-tooheavy'       => array( 'fedex', true, array( array( 2, 2, 2, 90, 5 ) ) ),
		'usps-fr-priority'     => array( 'usps-priority', false, array( array( 4, 4, 4, 0.5, 10 ) ) ),
		'usps-fr-priority-hv'  => array( 'usps-priority', false, array( array( 1, 1, 1, 3.3, 10 ) ) ),
		'usps-fr-express-flat' => array( 'usps-express', false, array( array( 9, 6, 0.3, 0.2, 10 ) ) ),
		'custom-cube'          => array( 'custom', false, array( array( 3, 3, 3, 1, 7 ) ) ),
		'custom-cube-pp'       => array( 'custom', true, array( array( 3, 3, 3, 1, 7 ) ) ),
		'custom-long'          => array( 'custom', false, array( array( 30, 2, 2, 0.4, 3 ) ) ),
		'custom-thin-pp'       => array( 'custom', true, array( array( 10, 8, 0.4, 0.3, 3 ) ) ),
		'custom-card-pp'       => array( 'custom', true, array( array( 6, 4, 0.1, 0.02, 1 ) ) ),
		'custom-noweight'      => array( 'custom-no-max-weight', false, array( array( 3, 2, 1, 0.7, 2 ) ) ),
		'custom-2same-lines'   => array( 'custom', false, array( array( 3, 3, 3, 1, 7 ), array( 3, 3, 3, 1, 9 ) ) ),
		'custom-2lines'        => array( 'custom', false, array( array( 5, 4, 3, 2, 7 ), array( 2, 2, 1, 0.3, 9 ) ) ),
		// A packet keeps the dimensions an unpacked item tried (maybe_packed_*) until the next pack()
		// call, so the first iteration over the thin items packs differently from the next ones.
		'packet-trap-thin'     => array( 'packet-trap', false, array( array( 9.5, 9.5, 0.1, 1, 1 ), array( 2, 2, 2, 1000, 1, 1 ) ), array( 1, 2, 3, 9, 10, 11, 12, 29, 30, 31, 64, 400 ) ),
		'packet-trap-tall'     => array( 'packet-trap', false, array( array( 8, 8, 1.2, 1, 1 ), array( 2, 2, 2, 1000, 1, 1 ) ), array( 1, 2, 3, 9, 10, 11, 12, 29, 30, 31, 64, 400 ) ),
		// When 4,290 units remain, only NEAR-CUBE-B holds their volume, so dvdoug tries it first
		// (Packer::getBoxList()), and it wins the tie: both boxes round to the same utilisation.
		'near-cube'            => array( 'near-cube', false, array( array( 1, 1, 1, 2, 1 ) ), array( 1, 10, 11, 4300 ) ),
	);

	/**
	 * Custom box set: [ length, width, height, box weight, max weight, type ].
	 */
	const CUSTOM_BOXES = array(
		'S'     => array( 8, 6, 4, 0.3, 20, 'box' ),
		'M'     => array( 12, 10, 6, 0.6, 40, 'box' ),
		'L'     => array( 18, 14, 10, 1.2, 50, 'box' ),
		'XL'    => array( 24, 18, 18, 2.0, 70, 'box' ),
		'FLAT'  => array( 15, 12, 3, 0.4, 20, 'box' ),
		'LONG'  => array( 36, 8, 8, 1.0, 40, 'box' ),
		'CUBE'  => array( 14, 14, 14, 1.0, 50, 'box' ),
		// Same volume as CUBE, different shape: exercises the tie-breaks.
		'CUBE2' => array( 28, 7, 14, 1.0, 50, 'box' ),
		'TUBE'  => array( 38, 6, 6, 0.5, 20, 'tube' ),
		'PKT'   => array( 14, 11, 1, 0.1, 5, 'packet' ),
		'ENV'   => array( 12, 9, 0.5, 0.05, 1, 'envelope' ),
	);

	/**
	 * Small box sets for the cases above: [ length, width, height, box weight, max weight, type ].
	 */
	const SMALL_BOX_SETS = array(
		'packet-trap' => array(
			'PKT' => array( 10, 10, 1, 0, 10, 'packet' ),
			'BOX' => array( 2, 2, 2, 0, 0, 'box' ),
		),
		'near-cube'   => array(
			'NEAR-CUBE-A' => array( 16, 16, 16, 0, 20, 'box' ),
			'NEAR-CUBE-B' => array( 16, 16, 16.04, 0, 20, 'box' ),
		),
	);

	/**
	 * All cases, as label => function that returns a packer ready to pack.
	 *
	 * @param string $library 'original' or 'dvdoug'.
	 *
	 * @return \Generator
	 */
	public static function all( string $library ): \Generator {
		// Every quantity up to 64 covers the box capacities and the fast-path thresholds; the
		// larger ones cover the multi-quantity carts that made 1.3.0 slow. Carts with two lines
		// stop earlier, because they never take the single-line fast path and cost the most time.
		$single_line = array_merge( range( 1, 64 ), range( 65, 1000, 13 ), array( 1024, 1600, 2048, 3200 ) );
		$two_lines   = array_merge( range( 1, 64 ), range( 65, 400, 13 ), array( 1024 ) );

		foreach ( self::SCENARIOS as $name => $scenario ) {
			list( $box_set, $prefer_packets, $lines ) = $scenario;
			foreach ( $scenario[3] ?? ( 1 === count( $lines ) ? $single_line : $two_lines ) as $qty ) {
				yield "{$name}@{$qty}" => function () use ( $library, $box_set, $prefer_packets, $lines, $qty ) {
					$packer = self::new_packer( $library, $box_set, $prefer_packets );
					foreach ( $lines as $i => $line ) {
						$packer->add_item( $line[0], $line[1], $line[2], $line[3], $line[4], array( 'line' => $i ), $line[5] ?? $qty );
					}

					return $packer;
				};
			}
		}

		// Random mixed carts: 1-6 lines, some with repeated dimensions.
		foreach ( array( 'fedex', 'custom', 'usps-priority' ) as $box_set ) {
			foreach ( array( 60 => range( 1, 60 ), 400 => range( 61, 66 ) ) as $max_qty => $seeds ) {
				foreach ( $seeds as $seed ) {
					yield "{$box_set}#{$seed}" => function () use ( $library, $box_set, $max_qty, $seed ) {
						$random = self::random( $seed );
						$packer = self::new_packer( $library, $box_set, (bool) ( $seed % 2 ) );
						$count  = $random( 1, 6 );
						$dims   = null;
						for ( $i = 0; $i < $count; $i++ ) {
							if ( null === $dims || 1 !== $random( 1, 4 ) ) {
								$dims = array( $random( 1, 160 ) / 10, $random( 1, 120 ) / 10, $random( 1, 80 ) / 10, $random( 1, 60 ) / 10 );
							}
							$packer->add_item( $dims[0], $dims[1], $dims[2], $dims[3], $random( 1, 50 ), array( 'line' => $i ), $random( 1, $max_qty ) );
						}

						return $packer;
					};
				}
			}
		}
	}

	/**
	 * Pack and reduce the result to one line: package count, digest of the packages, digest of any output.
	 */
	public static function pack_and_digest( Abstract_Packer $packer ): string {
		ob_start();
		$packer->pack();
		$output = ob_get_clean();

		$lines = function ( $items ) {
			$sequence = '';
			foreach ( $items as $item ) {
				$sequence .= $item->get_meta( 'line' ) . ',';
			}

			return count( $items ) . ':' . md5( $sequence );
		};
		// Exact bits, so float noise is caught and the digest does not depend on precision settings.
		$number = function ( $value ) {
			return bin2hex( pack( 'E', (float) $value ) );
		};

		$packages = array();
		foreach ( $packer->get_packages() as $package ) {
			$packages[] = implode(
				'|',
				array(
					$package->id,
					$package->type,
					$number( $package->weight ),
					$number( $package->volume ),
					$number( $package->length ),
					$number( $package->width ),
					$number( $package->height ),
					$number( $package->value ),
					null === $package->percent ? 'null' : $number( $package->percent ),
					true === $package->unpacked ? 'T' : ( is_array( $package->unpacked ) ? $lines( $package->unpacked ) : var_export( $package->unpacked, true ) ),
					is_array( $package->packed ) ? $lines( $package->packed ) : var_export( $package->packed, true ),
				)
			);
		}

		return count( $packages ) . ' ' . md5( implode( "\n", $packages ) ) . ' ' . substr( md5( $output ), 0, 8 );
	}

	private static function new_packer( string $library, string $box_set, bool $prefer_packets ): Abstract_Packer {
		$packer = ( new WC_Boxpack( 'in', 'lbs', $library, array( 'prefer_packets' => $prefer_packets ) ) )->get_packer();

		switch ( $box_set ) {
			case 'fedex':
				foreach ( get_boxes_data( 'golden-fedex-boxes' ) as $box ) {
					// Domestic: the plugin skips the international-only boxes.
					if ( in_array( $box['id'], array( 'FEDEX_10KG_BOX', 'FEDEX_25KG_BOX' ), true ) ) {
						continue;
					}
					$added = $packer->add_box( $box['length'], $box['width'], $box['height'], $box['box_weight'] );
					$added->set_max_weight( $box['max_weight'] );
					$added->set_id( current( explode( ':', $box['id'] ) ) );
					if ( ! empty( $box['type'] ) ) {
						$added->set_type( $box['type'] );
					}
				}
				break;
			case 'usps-priority':
			case 'usps-express':
				$service = substr( $box_set, 5 );
				foreach ( get_boxes_data( 'golden-usps-flat-rate-boxes' ) as $code => $box ) {
					if ( $box['service'] !== $service || 'd' !== substr( $code, 0, 1 ) ) {
						continue;
					}
					$added = $packer->add_box( $box['length'], $box['width'], $box['height'], (float) $box['weight'], $box['max_weight'] );
					$added->set_id( $code );
					if ( isset( $box['volume'] ) ) {
						$added->set_volume( $box['volume'] );
					}
					if ( isset( $box['type'] ) ) {
						$added->set_type( $box['type'] );
					}
				}
				break;
			default:
				foreach ( self::SMALL_BOX_SETS[ $box_set ] ?? self::CUSTOM_BOXES as $id => $box ) {
					$added = $packer->add_box( $box[0], $box[1], $box[2], $box[3] );
					$added->set_max_weight( 'custom-no-max-weight' === $box_set ? 0 : $box[4] );
					$added->set_id( $id );
					$added->set_type( $box[5] );
				}
		}

		return $packer;
	}

	/**
	 * A small seeded generator, so the carts are the same on every PHP version.
	 *
	 * @return callable (int $min, int $max): int
	 */
	private static function random( int $seed ): callable {
		$state = $seed;

		return function ( int $min, int $max ) use ( &$state ): int {
			$state = ( $state * 1103515245 + 12345 ) & 0x7fffffff;

			return $min + intdiv( $state, 16 ) % ( $max - $min + 1 );
		};
	}
}
