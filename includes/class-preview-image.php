<?php

declare(strict_types=1);

namespace JotLibrary;

use InvalidArgumentException;

/**
 * Preview images for library entries.
 *
 * The plugin stores only the address of a page's Open Graph image and the browser
 * loads it from the source site. Nothing is downloaded into the Media Library.
 * A featured image an editor sets by hand still takes precedence.
 *
 * Versions 0.6.0–0.7.0 downloaded preview images into the Media Library and marked
 * them with META_MARKER. A background migration replaces those with the stored
 * image address and deletes the downloaded copies.
 */
final class Preview_Image {
	/** Address of the entry's Open Graph image on the source site. */
	public const META_URL = '_jot_image_url';
	/** Marks attachments that older versions downloaded, so cleanup never touches media an editor chose. */
	public const META_MARKER = '_jot_preview_image';
	public const MIGRATION_HOOK = 'jot_library_migrate_preview_images';
	private const MIGRATION_OPTION = 'jot_library_preview_migration';
	private const MIGRATION_BATCH = 10;

	/** Resolve a possibly relative image reference against the page it was found on. */
	public static function resolve(string $image, string $page_url): string {
		$image = trim(html_entity_decode($image, ENT_QUOTES | ENT_HTML5));
		if ('' === $image || str_starts_with($image, 'data:')) {
			return '';
		}
		if (str_starts_with($image, '//')) {
			$scheme = (string) wp_parse_url($page_url, PHP_URL_SCHEME);
			return ('' !== $scheme ? $scheme : 'https') . ':' . $image;
		}
		if (preg_match('#^https?://#i', $image)) {
			return $image;
		}
		$parts = wp_parse_url($page_url);
		if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
			return '';
		}
		$origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
		if (str_starts_with($image, '/')) {
			return $origin . $image;
		}
		$path = (string) ($parts['path'] ?? '/');
		$directory = substr($path, 0, (int) strrpos($path, '/') + 1);
		return $origin . ('' !== $directory ? $directory : '/') . $image;
	}

	/**
	 * Store the image address for an entry that has none yet.
	 * Only public HTTP(S) addresses are kept, so visitors' browsers are never sent to private hosts.
	 */
	public static function remember(int $post_id, string $image_url): bool {
		if ('' !== (string) get_post_meta($post_id, self::META_URL, true)) {
			return false;
		}
		return self::store($post_id, $image_url);
	}

	/** Replace or clear the image address, as an editor does in the entry's details box. */
	public static function store(int $post_id, string $image_url): bool {
		$image_url = trim($image_url);
		if ('' === $image_url) {
			delete_post_meta($post_id, self::META_URL);
			return true;
		}
		try {
			$image_url = URL::validate_for_storage($image_url);
		} catch (InvalidArgumentException) {
			return false;
		}
		return false !== update_post_meta($post_id, self::META_URL, mb_substr($image_url, 0, URL::MAX_LENGTH));
	}

	/**
	 * The image to show for an entry: a hand-picked featured image first, then the source site's image.
	 *
	 * @return array{url:string,width:int,height:int,attachment_id:int}|null
	 */
	public static function for_entry(int $post_id): ?array {
		$thumbnail_id = (int) get_post_thumbnail_id($post_id);
		if ($thumbnail_id > 0) {
			$source = wp_get_attachment_image_src($thumbnail_id, 'medium_large');
			if (is_array($source)) {
				return array('url' => (string) $source[0], 'width' => (int) $source[1], 'height' => (int) $source[2], 'attachment_id' => $thumbnail_id);
			}
		}
		$url = (string) get_post_meta($post_id, self::META_URL, true);
		try {
			$url = '' !== $url ? URL::validate_stored($url) : '';
		} catch (InvalidArgumentException) {
			$url = '';
		}
		return '' !== $url ? array('url' => $url, 'width' => 0, 'height' => 0, 'attachment_id' => 0) : null;
	}

	/** Start the migration of downloaded preview images once, in the background. */
	public static function register_migration(): void {
		add_action(self::MIGRATION_HOOK, array(self::class, 'migrate'));
		if ('done' === get_option(self::MIGRATION_OPTION) || false !== wp_next_scheduled(self::MIGRATION_HOOK)) {
			return;
		}
		if (array() === self::downloaded_ids(0, 1)) {
			update_option(self::MIGRATION_OPTION, 'done', false);
			return;
		}
		wp_schedule_single_event(time() + 10, self::MIGRATION_HOOK);
	}

	/**
	 * Replace a batch of downloaded preview images with the source image address,
	 * then delete the downloaded copies. Entries whose page no longer names an
	 * image fall back to their glyph; editors can add an address by hand.
	 */
	public static function migrate(): void {
		$fetcher = new Metadata_Fetcher();
		foreach (self::downloaded_ids(0, self::MIGRATION_BATCH) as $attachment_id) {
			$entry_id = (int) wp_get_post_parent_id($attachment_id);
			if ($entry_id > 0 && Post_Type::TYPE === get_post_type($entry_id)) {
				$page_url = (string) get_post_meta($entry_id, Entry_Service::META_URL, true);
				if ('' === (string) get_post_meta($entry_id, self::META_URL, true) && '' !== $page_url) {
					self::remember($entry_id, $fetcher->fetch($page_url)['image']);
				}
				if ($attachment_id === (int) get_post_thumbnail_id($entry_id)) {
					delete_post_thumbnail($entry_id);
				}
			}
			wp_delete_attachment($attachment_id, true);
		}

		if (array() === self::downloaded_ids(0, 1)) {
			update_option(self::MIGRATION_OPTION, 'done', false);
		} else {
			wp_schedule_single_event(time() + 30, self::MIGRATION_HOOK);
		}
	}

	public static function clear_schedule(): void {
		wp_clear_scheduled_hook(self::MIGRATION_HOOK);
	}

	/** Delete images older versions downloaded for an entry that is being permanently deleted. */
	public static function delete_for_entry(int $post_id): void {
		if (Post_Type::TYPE !== get_post_type($post_id)) {
			return;
		}
		foreach (self::downloaded_ids($post_id) as $attachment_id) {
			wp_delete_attachment($attachment_id, true);
		}
	}

	/**
	 * IDs of attachments older versions downloaded, optionally limited to one entry.
	 *
	 * @return list<int>
	 */
	public static function downloaded_ids(int $parent = 0, int $limit = -1): array {
		$args = array(
			'post_type' => 'attachment',
			'post_status' => 'inherit',
			'posts_per_page' => $limit,
			'fields' => 'ids',
			'no_found_rows' => true,
			'meta_key' => self::META_MARKER,
			'meta_value' => '1',
		);
		if ($parent > 0) {
			$args['post_parent'] = $parent;
		}
		return array_map('intval', get_posts($args));
	}

	/** Let editors see the Featured image panel even when a classic theme limits thumbnail support. */
	public static function ensure_theme_support(): void {
		$support = get_theme_support('post-thumbnails');
		if (true === $support) {
			return;
		}
		$types = is_array($support) && isset($support[0]) && is_array($support[0]) ? $support[0] : array();
		if (! in_array(Post_Type::TYPE, $types, true)) {
			// Core merges this list with the post types the theme already declared.
			add_theme_support('post-thumbnails', array(Post_Type::TYPE));
		}
	}
}
