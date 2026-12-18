<?php
/**
 * CI check for the demo Blueprint: installs the Playground helper, seeds the
 * demo content as playground/blueprint.json does, and checks the result.
 */

@mkdir('/wordpress/wp-content/mu-plugins', 0777, true);
copy(__DIR__ . '/mu-plugin.php', '/wordpress/wp-content/mu-plugins/jot-library-playground.php');

if (! isset($_SERVER['HTTP_HOST'])) {
	$_SERVER['HTTP_HOST'] = 'localhost';
}
define('WP_USE_THEMES', false);
require '/wordpress/wp-load.php';

// Mirror Playground in the browser, where DNS lookups return nothing.
add_filter('jot_library_resolved_ips', static fn (): array => array(), 1);

require __DIR__ . '/demo-content.php';

$published = (int) wp_count_posts('jot_entry')->publish;
$library = get_page_by_path('library');
$html = $library ? do_blocks($library->post_content) : '';
if (6 !== $published || ! str_contains($html, 'Block Editor Handbook')) {
	fwrite(STDERR, "Demo check failed: {$published} published entries, library page " . ($library ? 'found' : 'missing') . "\n");
	exit(1);
}
echo "Demo content seeded: {$published} published entries, library page renders.\n";
