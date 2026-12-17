<?php

declare(strict_types=1);

namespace JotLibrary;

use WP_Query;
use WP_Term;

/**
 * A dedicated RSS 2.0 feed of published library entries at /feed/library/
 * (?feed=jot-library without pretty permalinks).
 *
 * Items link to the saved page itself (link-blog style), carry the curator note,
 * the short link, topics as categories and the preview image. The site's main
 * feed is untouched: WordPress only puts regular posts in it.
 */
final class Feed {
	/**
	 * Internal feed name. WordPress also maps every feed name to a top-level path,
	 * so a plain "library" would take over a /library/ page; the public address
	 * /feed/library/ comes from its own rewrite rule instead.
	 */
	public const NAME = 'jot-library';
	private const REWRITE_OPTION = 'jot_library_feed_rewrite';

	public static function register(): void {
		add_feed(self::NAME, array(self::class, 'render'));
		add_rewrite_rule('^feed/library/?$', 'index.php?feed=' . self::NAME, 'top');
	}

	/**
	 * Existing sites get the /feed/library/ rewrite once after an update,
	 * because activation (which flushes rules) does not run on plugin updates.
	 */
	public static function maybe_flush_rewrites(): void {
		if (JOT_LIBRARY_VERSION !== get_option(self::REWRITE_OPTION)) {
			flush_rewrite_rules(false);
			update_option(self::REWRITE_OPTION, JOT_LIBRARY_VERSION, false);
		}
	}

	public static function forget_rewrites(): void {
		delete_option(self::REWRITE_OPTION);
	}

	/** Point the main feed query at published entries, optionally limited to one topic. */
	public static function filter_query(WP_Query $query): void {
		if (! $query->is_main_query() || ! $query->is_feed(self::NAME)) {
			return;
		}
		$query->set('post_type', Post_Type::TYPE);
		$query->set('post_status', 'publish');
		$query->set('ignore_sticky_posts', true);
		$query->set('orderby', 'date');
		$query->set('order', 'DESC');
		$query->set('posts_per_rss', (int) get_option('posts_per_rss', 10));
		$topic = self::requested_topic();
		if ('' !== $topic) {
			$query->set('tax_query', array(array('taxonomy' => Post_Type::TAXONOMY, 'field' => 'slug', 'terms' => $topic)));
		}
	}

	/** The feed URL, optionally filtered to a topic slug. */
	public static function url(string $topic = ''): string {
		$url = '' !== (string) get_option('permalink_structure')
			? home_url('/feed/library/')
			: add_query_arg('feed', self::NAME, home_url('/'));
		return '' !== $topic ? add_query_arg('jot_topic', $topic, $url) : $url;
	}

	/** Autodiscovery on pages that show the library and on single entries. */
	public static function discovery_link(): void {
		if (! is_singular() || (! is_singular(Post_Type::TYPE) && ! has_block('jot/library'))) {
			return;
		}
		printf(
			'<link rel="alternate" type="application/rss+xml" title="%s" href="%s">' . "\n",
			esc_attr(self::title()),
			esc_url(self::url())
		);
	}

	public static function render(): void {
		global $wp_query;

		header('Content-Type: ' . feed_content_type('rss2') . '; charset=' . get_option('blog_charset'), true);
		$topic = self::requested_topic();
		$term = '' !== $topic ? get_term_by('slug', $topic, Post_Type::TAXONOMY) : false;
		$title = self::title($term instanceof WP_Term ? $term->name : '');
		$updated = get_lastpostmodified('GMT', Post_Type::TYPE);
		$build_date = is_string($updated) && '' !== $updated ? mysql2date('D, d M Y H:i:s +0000', $updated, false) : gmdate('D, d M Y H:i:s +0000');
		if ($wp_query instanceof WP_Query) {
			update_post_thumbnail_cache($wp_query);
		}

		echo '<?xml version="1.0" encoding="' . esc_attr((string) get_option('blog_charset')) . '"?>' . "\n";
		?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:media="http://search.yahoo.com/mrss/">
<channel>
	<title><?php echo esc_xml($title); ?></title>
	<atom:link href="<?php echo esc_url(self::url($term instanceof WP_Term ? $term->slug : '')); ?>" rel="self" type="application/rss+xml" />
	<link><?php echo esc_url(self::library_url()); ?></link>
	<description><?php echo esc_xml((string) get_bloginfo('description')); ?></description>
	<lastBuildDate><?php echo esc_xml($build_date); ?></lastBuildDate>
	<language><?php echo esc_xml((string) get_bloginfo('language')); ?></language>
	<generator><?php echo esc_xml('Jot Library ' . JOT_LIBRARY_VERSION); ?></generator>
<?php
		while (have_posts()) {
			the_post();
			echo self::item((int) get_the_ID()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building.
		}
		?>
</channel>
</rss>
<?php
	}

	public static function title(string $topic = ''): string {
		$site = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
		return '' !== $topic
			/* translators: 1: site name, 2: topic name. */
			? sprintf(__('%1$s — Library: %2$s', 'jot-library'), $site, $topic)
			/* translators: %s: site name. */
			: sprintf(__('%s — Library', 'jot-library'), $site);
	}

	private static function item(int $post_id): string {
		$url = (string) get_post_meta($post_id, Entry_Service::META_URL, true);
		$code = (string) get_post_meta($post_id, Entry_Service::META_CODE, true);
		$source = (string) get_post_meta($post_id, Entry_Service::META_SOURCE, true);
		$short = home_url('/j/' . rawurlencode($code));
		$description = trim(wp_strip_all_tags((string) get_post_field('post_excerpt', $post_id)));
		$notes = trim((string) get_post_field('post_content', $post_id));
		$link = '' !== $url ? $url : (string) get_permalink($post_id);

		$html = '';
		$image = self::image($post_id);
		if (null !== $image) {
			$html .= '<p><img src="' . esc_url($image['url']) . '" width="' . (int) $image['width'] . '" height="' . (int) $image['height'] . '" alt=""></p>';
		}
		if ('' !== $notes) {
			$html .= wpautop(wp_kses_post($notes));
		}
		if ('' !== $description && wp_strip_all_tags($notes) !== $description) {
			$html .= '<blockquote><p>' . esc_html($description) . '</p></blockquote>';
		}
		/* translators: 1: link to the saved page with its source domain, 2: short link with the entry code. */
		$html .= '<p>' . sprintf(esc_html__('Source: %1$s · Reference: %2$s', 'jot-library'), '<a href="' . esc_url($link) . '">' . esc_html($source) . '</a>', '<a href="' . esc_url($short) . '">' . esc_html($code) . '</a>') . '</p>';

		$summary = '' !== $description ? $description : wp_trim_words(wp_strip_all_tags($notes), 55);
		$categories = '';
		$terms = get_the_terms($post_id, Post_Type::TAXONOMY);
		if (is_array($terms)) {
			foreach ($terms as $term) {
				if ($term instanceof WP_Term) {
					$categories .= "\t\t<category>" . esc_xml($term->name) . "</category>\n";
				}
			}
		}
		$media = null !== $image
			? "\t\t" . '<media:content url="' . esc_url($image['url']) . '" medium="image" type="' . esc_attr($image['type']) . '" width="' . (int) $image['width'] . '" height="' . (int) $image['height'] . '" />' . "\n"
			: '';

		return "\t<item>\n"
			. "\t\t<title>" . esc_xml(wp_specialchars_decode(get_the_title($post_id), ENT_QUOTES)) . "</title>\n"
			. "\t\t<link>" . esc_url($link) . "</link>\n"
			. "\t\t" . '<guid isPermaLink="true">' . esc_url((string) get_permalink($post_id)) . "</guid>\n"
			. "\t\t<pubDate>" . esc_xml((string) get_post_time('D, d M Y H:i:s +0000', true, $post_id)) . "</pubDate>\n"
			. $categories
			. "\t\t<description>" . esc_xml($summary) . "</description>\n"
			. "\t\t<content:encoded><![CDATA[" . str_replace(']]>', ']]]]><![CDATA[>', $html) . "]]></content:encoded>\n"
			. $media
			. "\t</item>\n";
	}

	/** @return array{url:string,width:int,height:int,type:string}|null */
	private static function image(int $post_id): ?array {
		$thumbnail_id = (int) get_post_thumbnail_id($post_id);
		if ($thumbnail_id <= 0) {
			return null;
		}
		$source = wp_get_attachment_image_src($thumbnail_id, 'medium_large');
		if (! is_array($source)) {
			return null;
		}
		return array(
			'url' => (string) $source[0],
			'width' => (int) $source[1],
			'height' => (int) $source[2],
			'type' => (string) get_post_mime_type($thumbnail_id),
		);
	}

	/** The oldest published page with the library block, falling back to the home page. */
	private static function library_url(): string {
		$pages = get_posts(
			array(
				'post_type' => 'page',
				'post_status' => 'publish',
				's' => 'wp:jot/library',
				'search_columns' => array('post_content'),
				'orderby' => 'date',
				'order' => 'ASC',
				'posts_per_page' => 1,
				'fields' => 'ids',
				'no_found_rows' => true,
			)
		);
		return array() !== $pages ? (string) get_permalink((int) $pages[0]) : home_url('/');
	}

	private static function requested_topic(): string {
		return isset($_GET['jot_topic']) ? sanitize_title(wp_unslash((string) $_GET['jot_topic'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only filter.
	}
}
