<?php
/**
 * php-scoper configuration.
 *
 * Prefixes ONLY the third-party dependencies that box-packer bundles
 * (dvdoug/boxpacker and its psr/log requirement). The library's own public
 * API namespace, WooCommerce\BoxPacker, is left untouched so consuming
 * extensions do not have to change a single line.
 *
 * @package WooCommerce\BoxPacker
 */

declare( strict_types = 1 );

use Isolated\Symfony\Component\Finder\Finder;

return array(
	'prefix'             => 'WooCommerce\\BoxPacker\\Vendor',

	'finders'            => array(
		// The third-party packer itself.
		Finder::create()
			->files()
			->ignoreVCS( true )
			->name( '*.php' )
			->in( 'vendor/dvdoug/boxpacker/src' ),

		// psr/log 1.x - the actual source of the Roots/Acorn collision.
		Finder::create()
			->files()
			->ignoreVCS( true )
			->name( '*.php' )
			->in( 'vendor/psr/log/Psr' ),
	),

	// Keep the public API global: WooCommerce\BoxPacker\* class names must not move.
	'exclude-namespaces' => array(
		'WooCommerce\\BoxPacker',
	),

	'exclude-files'      => array(),

	'patchers'           => array(),
);
