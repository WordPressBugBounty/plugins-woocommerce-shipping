<?php
/**
 * Erases the personal data WooCommerce Shipping stores in order fulfillments.
 *
 * @package Automattic\WCShipping\Fulfillments
 */

declare( strict_types=1 );

namespace Automattic\WCShipping\Fulfillments;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Fulfillments privacy class.
 *
 * WooCommerce's own fulfillment eraser (11.4+) only clears the tracking number and URL. The
 * label records and the destination address this plugin adds to a fulfillment are erased here.
 */
class FulfillmentsPrivacy {

	/**
	 * Fulfillment meta holding the customer's name, address and phone.
	 */
	const DESTINATION_META_KEY = '_shipping_label_destination';

	/**
	 * Fulfillment meta holding the label records, tracking number included.
	 */
	const LABELS_META_KEY = '_shipping_labels';

	/**
	 * Register the hooks.
	 */
	public function init(): void {
		add_action( 'woocommerce_privacy_before_remove_order_personal_data', array( $this, 'erase_order_fulfillment_data' ) );
	}

	/**
	 * Anonymize the labels and remove the destination address and tracking data from every
	 * fulfillment of an order, soft-deleted fulfillments included.
	 *
	 * @param mixed $order Order being anonymized.
	 */
	public function erase_order_fulfillment_data( $order ): void {
		if ( ! $order instanceof WC_Order || ! $this->fulfillment_tables_exist() ) {
			return;
		}

		global $wpdb;

		/**
		 * Core disables the data store with the feature and rejects meta writes on deleted
		 * fulfillments. Redact the stored rows directly so neither can prevent erasure.
		 */
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Fulfillment privacy must also work without the feature's data store and on soft-deleted records. Core has no fulfillment meta cache to invalidate.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.meta_id, m.meta_key, m.meta_value FROM {$wpdb->prefix}wc_order_fulfillment_meta m
				INNER JOIN {$wpdb->prefix}wc_order_fulfillments f ON f.fulfillment_id = m.fulfillment_id
				WHERE f.entity_type = %s AND f.entity_id = %s AND m.meta_key IN ( %s, %s, %s, %s )",
				WC_Order::class,
				(string) $order->get_id(),
				self::LABELS_META_KEY,
				self::DESTINATION_META_KEY,
				'_tracking_number',
				'_tracking_url'
			)
		);

		$failed = '' !== $wpdb->last_error;
		foreach ( $rows ?? array() as $row ) {
			$value  = self::LABELS_META_KEY === $row->meta_key
				? $this->anonymize_labels( json_decode( $row->meta_value ?? '', true ) )
				: '';
			$result = $wpdb->update(
				$wpdb->prefix . 'wc_order_fulfillment_meta',
				array( 'meta_value' => wp_json_encode( $value ) ),
				array( 'meta_id' => $row->meta_id ),
				array( '%s' ),
				array( '%d' )
			);
			$failed = false === $result || $failed;
		}
		// phpcs:enable

		if ( $failed ) {
			// Do not log database errors, which may contain the personal data being erased.
			wc_get_logger()->error(
				'Failed to erase fulfillment label data for order ' . $order->get_id(),
				array( 'source' => 'wcshipping' )
			);
		}
	}

	/**
	 * Blank the tracking number of each label and mark it as anonymized, as the order meta eraser does.
	 *
	 * @param mixed $labels Stored label records.
	 * @return array
	 */
	private function anonymize_labels( $labels ): array {
		if ( ! is_array( $labels ) ) {
			return array();
		}

		// Discard corrupt entries while retaining valid label records.
		$labels = array_values( array_filter( $labels, 'is_array' ) );
		foreach ( $labels as $index => $label ) {
			$labels[ $index ]['tracking'] = '';
			$labels[ $index ]['status']   = 'ANONYMIZED';
		}

		return $labels;
	}

	/**
	 * Whether this store ever created the fulfillment tables. Stores that never enabled
	 * fulfillments have none.
	 *
	 * Reads the marker option WooCommerce sets when it creates the tables, as its own eraser does.
	 *
	 * @return bool
	 */
	private function fulfillment_tables_exist(): bool {
		return (bool) get_option( 'woocommerce_fulfillments_db_tables_created', false );
	}
}
