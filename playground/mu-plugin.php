<?php
/**
 * Plugin Name: Jot Library Playground helpers
 * Description: Lets the WordPress Playground demo save links. Playground has no DNS, so a host that cannot be resolved is treated as a public address. Never install this on a real site: it bypasses the private-network check.
 */

declare(strict_types=1);

add_filter(
	'jot_library_resolved_ips',
	static function (array $addresses): array {
		// 93.184.216.34 is a public address; used only so URL validation can pass.
		return array() === $addresses ? array('93.184.216.34') : $addresses;
	}
);
