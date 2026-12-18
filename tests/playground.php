<?php
/**
 * Boots the WordPress site that Playground CLI prepared and runs the
 * integration suite in it. See "Develop with WordPress Playground" in README.md.
 */

if (! isset($_SERVER['HTTP_HOST'])) {
	$_SERVER['HTTP_HOST'] = 'localhost';
}
define('WP_USE_THEMES', false);
require '/wordpress/wp-load.php';
require __DIR__ . '/integration.php';
