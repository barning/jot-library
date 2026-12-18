<?php
/**
 * Seeds a WordPress Playground site with sample entries, a library page and a
 * saved-links digest. Run it from a Blueprint after the plugin is active.
 * It is not part of the distributable ZIP.
 */

declare(strict_types=1);

use JotLibrary\Entry_Service;

if (! defined('ABSPATH')) {
	exit(2);
}

$jot_demo_entries = array(
	array(
		'url' => 'https://developer.wordpress.org/block-editor/',
		'title' => 'Block Editor Handbook',
		'description' => 'The reference for building blocks and extending the editor.',
		'notes' => 'Start with the dynamic block tutorial.',
		'tags' => array('WordPress', 'Documentation'),
		'days_ago' => 1,
	),
	array(
		'url' => 'https://wordpress.github.io/wordpress-playground/',
		'title' => 'WordPress Playground documentation',
		'description' => 'WordPress running entirely in the browser with WebAssembly.',
		'notes' => 'Blueprints make disposable test sites repeatable.',
		'tags' => array('WordPress', 'Tools'),
		'days_ago' => 2,
	),
	array(
		'url' => 'https://www.w3.org/WAI/standards-guidelines/wcag/',
		'title' => 'WCAG overview',
		'description' => 'Web Content Accessibility Guidelines from the W3C.',
		'tags' => array('Accessibility', 'Documentation'),
		'days_ago' => 4,
	),
	array(
		'url' => 'https://indieweb.org/',
		'title' => 'IndieWeb',
		'description' => 'A people-focused alternative to the corporate web.',
		'notes' => 'Own your links; syndicate elsewhere.',
		'tags' => array('Independent web'),
		'days_ago' => 7,
	),
	array(
		'url' => 'https://practicaltypography.com/',
		'title' => 'Practical Typography',
		'description' => 'Typography for everyday writing.',
		'tags' => array('Typography'),
		'days_ago' => 12,
	),
	array(
		'url' => 'https://www.rfc-editor.org/rfc/rfc9110',
		'title' => 'RFC 9110: HTTP Semantics',
		'tags' => array('Web standards', 'Documentation'),
		'days_ago' => 20,
	),
	array(
		'url' => 'https://example.com/draft-only',
		'title' => 'A draft that stays hidden',
		'description' => 'Drafts never appear in the public library.',
		'status' => 'draft',
		'days_ago' => 0,
	),
);

$jot_service = new Entry_Service();
foreach ($jot_demo_entries as $jot_entry) {
	$jot_entry['status'] ??= 'publish';
	$jot_entry['saved_at'] = gmdate('Y-m-d H:i:s', time() - $jot_entry['days_ago'] * DAY_IN_SECONDS);
	$jot_result = $jot_service->create_or_find($jot_entry);
	if (is_wp_error($jot_result)) {
		fwrite(STDERR, 'Could not create demo entry ' . $jot_entry['url'] . ': ' . $jot_result->get_error_message() . "\n");
		exit(1);
	}
}

if (null === get_page_by_path('library')) {
	wp_insert_post(
		array(
			'post_type' => 'page',
			'post_status' => 'publish',
			'post_title' => 'Library',
			'post_name' => 'library',
			'post_content' => '<!-- wp:jot/library {"postsPerPage":12,"showSearch":true,"align":"wide"} /-->',
		)
	);
}

wp_insert_post(
	array(
		'post_type' => 'post',
		'post_status' => 'publish',
		'post_title' => 'Links from the last two weeks',
		'post_content' => sprintf(
			'<!-- wp:jot/saved-links {"fromDate":"%s","toDate":"%s"} /-->',
			wp_date('Y-m-d', time() - 14 * DAY_IN_SECONDS),
			wp_date('Y-m-d')
		),
	)
);

flush_rewrite_rules();
