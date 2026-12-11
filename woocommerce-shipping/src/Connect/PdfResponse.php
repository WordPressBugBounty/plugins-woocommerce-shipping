<?php
/**
 * Class PdfResponse
 *
 * @package Automattic\WCShipping
 */

namespace Automattic\WCShipping\Connect;

use WP_Error;

// No direct access please.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks a Connect Server response that must hold a PDF document.
 */
final class PdfResponse {

	/**
	 * Largest response body the API client downloads from the Connect Server.
	 */
	public const MAX_BYTES = 10 * MB_IN_BYTES;

	/**
	 * Returns the response when it holds a PDF below the size limit.
	 *
	 * @param mixed $response Result of WC_Connect_API_Client::request().
	 * @return array|WP_Error The unchanged response, or an error.
	 */
	public static function validate( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = is_array( $response ) ? wp_remote_retrieve_body( $response ) : '';

		// WordPress cuts a body at the size limit and reports no error, so a body of that length is incomplete.
		if (
			0 !== strpos( $body, '%PDF' ) ||
			strlen( $body ) >= self::MAX_BYTES ||
			'application/pdf' !== strtolower( trim( explode( ';', wp_remote_retrieve_header( $response, 'content-type' ) )[0] ) )
		) {
			return new WP_Error(
				'wcc_server_invalid_pdf',
				__( 'Error: The WooCommerce Shipping server returned an invalid PDF.', 'woocommerce-shipping' )
			);
		}

		return $response;
	}
}
