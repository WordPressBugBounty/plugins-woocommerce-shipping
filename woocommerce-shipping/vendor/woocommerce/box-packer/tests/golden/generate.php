<?php
/**
 * Prints "<label> <digest>" for every golden master case.
 *
 *   php tests/golden/generate.php <original|dvdoug> [<box-packer-dir>] [<shard>/<shards>]
 *
 * <box-packer-dir> is the checkout whose packers are run (default: this one). To rebuild the
 * expected files from a release, check that release out in a separate directory, run
 * `composer install` there, and pass its path:
 *
 *   php tests/golden/generate.php original /tmp/box-packer-1.3.0 > tests/golden/expected-original.txt
 *
 * Run it again with PHP 7.4 and keep only the lines that differ from the PHP 8 output, in
 * tests/golden/expected-<library>-php7.txt (PHP 7 sorts are not stable, so 1.3.0 packs some carts
 * differently there).
 *
 * Switch Xdebug off (`-d xdebug.mode=off`): with Xdebug on, the large 1.3.0 cases take hours.
 * The 1.3.0 Speed Packer needs about 10 minutes for the 3,200-unit cases even then, so pass a
 * shard (for example 3/12) and run the shards in parallel.
 *
 * @package WooCommerce\BoxPacker
 */

if ( $argc < 2 ) {
	fwrite( STDERR, "Usage: php tests/golden/generate.php <original|dvdoug> [<box-packer-dir>] [<shard>/<shards>]\n" );
	exit( 1 );
}

$library = $argv[1];
$dir     = rtrim( $argv[2] ?? dirname( __DIR__, 2 ), '/' );
list( $shard, $shards ) = array_map( 'intval', explode( '/', $argv[3] ?? '1/1' ) );

ini_set( 'memory_limit', '-1' );

require_once $dir . '/tests/inc/functions-wordpress.php';
require_once $dir . '/tests/inc/functions-woocommerce.php';
require_once $dir . '/vendor/autoload_packages.php';
require_once $dir . '/src/class-wc-boxpack.php';
require_once __DIR__ . '/class-golden-cases.php';

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability ) {
		return false;
	}
}

if ( ! function_exists( 'get_boxes_data' ) ) {
	function get_boxes_data( $name ) {
		return include dirname( __DIR__ ) . '/data/' . $name . '.php';
	}
}

$index = 0;
foreach ( WooCommerce\BoxPacker\UnitTests\Golden_Cases::all( $library ) as $label => $make_packer ) {
	if ( $index++ % $shards !== $shard - 1 ) {
		continue;
	}
	// Sharded output carries the case index, so the shards can be merged back in order with `sort -n | cut -d' ' -f2-`.
	echo $shards > 1 ? ( $index - 1 ) . ' ' : '', $label, ' ', WooCommerce\BoxPacker\UnitTests\Golden_Cases::pack_and_digest( $make_packer() ), "\n";
}
