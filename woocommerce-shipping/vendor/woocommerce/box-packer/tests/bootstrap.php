<?php

require_once './tests/inc/functions-wordpress.php';
require_once './tests/inc/functions-woocommerce.php';
require_once './vendor/autoload_packages.php';
require_once './src/class-wc-boxpack.php';
require_once './tests/class-box-packing-testcase.php';

function get_boxes_data( $name ) {
	return include './tests/data/' . $name . '.php';
}
