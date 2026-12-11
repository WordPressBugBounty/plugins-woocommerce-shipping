<?php
/**
 * Decode package metadata stored on an order shipping line.
 *
 * @package Automattic\WCShipping
 */

namespace Automattic\WCShipping\LabelPurchase;

use Automattic\WCShipping\Connect\WC_Connect_Service_Settings_Store;

/**
 * Supports current package arrays and legacy serialized/JSON metadata.
 */
class PackageMeta {

	/**
	 * Most values normalized per read, far above any real order. Shared references can
	 * expand a few bytes of metadata into millions of copies.
	 */
	private const MAX_NODES = 100000;

	/**
	 * Deepest nesting normalized, to bound stack usage.
	 */
	private const MAX_DEPTH = 64;

	/**
	 * Read packages without instantiating custom classes from editable metadata.
	 *
	 * @param mixed                                  $shipping_method Shipping line or false.
	 * @param WC_Connect_Service_Settings_Store|null $settings_store Settings store for legacy JSON recovery.
	 * @return array
	 */
	public static function read( $shipping_method, ?WC_Connect_Service_Settings_Store $settings_store = null ): array {
		if ( ! $shipping_method || ! isset( $shipping_method['wcshipping_packages'] ) ) {
			return array();
		}

		$data = $shipping_method['wcshipping_packages'];
		if ( is_array( $data ) ) {
			$packages = $data;
		} elseif ( ! is_string( $data ) || '' === $data ) {
			return array();
		} elseif ( is_serialized( $data ) ) {
			// Plain stdClass data has no magic methods; custom classes must never load.
			$packages = @unserialize( trim( $data ), array( 'allowed_classes' => array( \stdClass::class ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- Legacy metadata; only inert stdClass objects are allowed.
		} else {
			$packages = json_decode( $data, true );
			if ( JSON_ERROR_NONE !== json_last_error() && $settings_store ) {
				$packages = json_decode( $settings_store->try_recover_invalid_json_string( 'box_id', $data ), true );
			}
		}

		if ( ! is_array( $packages ) ) {
			return array();
		}

		// Reserve package entries and their own fields before copying shared references.
		$budget = self::MAX_NODES - count( $packages );
		if ( $budget < 0 ) {
			return array();
		}
		foreach ( $packages as $package ) {
			if ( is_array( $package ) || ( is_object( $package ) && \stdClass::class === get_class( $package ) ) ) {
				$budget -= count( (array) $package );
				if ( $budget < 0 ) {
					return array();
				}
			}
		}

		$items = array();
		// Items go first, so oversized data in another field or package cannot use up their budget.
		foreach ( $packages as $key => $package ) {
			if ( is_object( $package ) && \stdClass::class === get_class( $package ) ) {
				$package = (array) $package;
			}
			if ( ! is_array( $package ) ) {
				unset( $packages[ $key ] );
				continue;
			}

			if ( array_key_exists( 'items', $package ) ) {
				// Item collections are JSON lists, including maps with gaps or removed entries.
				$list = self::normalize_data( array( 'items' => $package['items'] ), $budget )['items'] ?? array();
				$list = array_values( array_filter( is_array( $list ) ? $list : array(), 'is_array' ) );
				foreach ( $list as $index => &$item ) {
					if ( ! array_key_exists( 'product_id', $item ) ) {
						if ( $budget <= 0 ) {
							unset( $list[ $index ] );
							continue;
						}
						--$budget;
					}
					// Keep the key so readers need no guard. It must not be 0: that is the variation ID of every simple line item.
					if ( ! isset( $item['product_id'] ) || ! is_scalar( $item['product_id'] ) ) {
						$item['product_id'] = null;
					}
				}
				unset( $item );
				$items[ $key ]    = array_values( $list );
				$package['items'] = null;
			}
			$packages[ $key ] = $package;
		}

		foreach ( $packages as $key => $package ) {
			$package = self::normalize_data( $package, $budget );
			if ( isset( $items[ $key ] ) ) {
				$package['items'] = $items[ $key ];
			}
			$packages[ $key ] = $package;
		}

		return $packages;
	}

	/**
	 * Normalize plain data, dropping custom objects, cyclic branches and anything past the node budget.
	 *
	 * @param array $data      Decoded metadata; depth-zero fields are already reserved in the budget.
	 * @param int   $budget    Values left to normalize in this read.
	 * @param array $ancestors Object and array-reference IDs on the current path.
	 * @param int   $depth     Current nesting depth.
	 * @return array
	 */
	private static function normalize_data( array $data, int &$budget, array $ancestors = array(), int $depth = 0 ): array {
		// Empty the branch that goes too deep or over budget, without discarding the package.
		if ( $depth >= self::MAX_DEPTH || ( $budget <= 0 && $depth > 0 ) ) {
			return array();
		}

		$normalized = array();
		foreach ( $data as $key => $value ) {
			// Depth-zero fields were counted up front, including every shared package reference.
			if ( $depth > 0 && --$budget < 0 ) {
				break;
			}
			$identity = null;
			if ( is_object( $value ) ) {
				if ( \stdClass::class !== get_class( $value ) ) {
					continue;
				}
				$identity = 'object:' . spl_object_id( $value );
				$value    = (array) $value;
			} elseif ( is_array( $value ) ) {
				$reference = \ReflectionReference::fromArrayElement( $data, $key );
				if ( null !== $reference ) {
					$identity = 'array:' . $reference->getId();
				}
			}

			$path = $ancestors;
			if ( null !== $identity ) {
				if ( isset( $path[ $identity ] ) ) {
					continue;
				}
				$path[ $identity ] = true;
			}
			$normalized[ $key ] = is_array( $value ) ? self::normalize_data( $value, $budget, $path, $depth + 1 ) : $value;
		}

		return $normalized;
	}
}
