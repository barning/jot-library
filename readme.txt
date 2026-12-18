=== Jot Library ===
Contributors: barning
Tags: bookmarks, library, links, block
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Save links with short codes you can write in a paper notebook, and show them on your site as a public library.

== Description ==

Jot Library gives each link you save a five-character code, short enough to write in a paper notebook beside your notes. Once you publish the entry, your site address plus `/j/CODE` takes you back to the page.

You save links from the WordPress admin, a browser bookmarklet or an iOS Shortcut. Each link becomes a library entry with a title, a short description, your notes and topics. Jot Library can fetch a missing title and description in the background and suggest topics from the page's own keywords.

Two blocks show your library to visitors:

* **Jot Library** lays out published entries as a pinboard with search, topic filters and an RSS feed.
* **Saved Links by Date** lists the links you saved between two dates, for a weekly or monthly digest post.

Entries live in WordPress posts, post meta and a topic taxonomy. Draft and private entries stay out of the blocks, the feed and the short links. The plugin adds no analytics, cookies or trackers, and saving a link requires a logged-in account. Visitors' browsers load preview images straight from the source sites.

CSV import and export move a library between sites. README.md covers installation, security, privacy and testing.

== Installation ==

1. Upload and activate the plugin.
2. Create a page and insert the Jot Library block.
3. Use Jot Library → Add library entry to curate entries.
4. Move libraries through Jot Library → Import / Export when needed.
5. Insert Saved Links by Date in a post when you want a date-based digest.
6. Publish individual entries when they are ready for public display and `/j/{CODE}` redirects.

== Frequently Asked Questions ==

= Does deactivation delete the library? =

No. Deactivation preserves all data. Uninstall also preserves data unless an administrator explicitly enables permanent cleanup in Jot Library settings first.

= Can an iOS Shortcut save a link directly? =

Yes. Send an authenticated JSON POST to `/wp-json/jot-library/v1/entries` using a dedicated WordPress Application Password. The endpoint requires permission to create Jot entries, always saves drafts, and queues missing metadata and topic suggestions by default. See README.md for REST API details.

== Changelog ==

= 0.8.1 =

* The Entries per page setting now applies to Jot Library blocks that don't set their own number. Before, the block always used 12.
* Saved Links by Date shows at most 100 entries and says so when a date range holds more. The `jot_library_saved_links_limit` filter changes the limit.
* Only entries added by Load more animate in. The first page appears without motion.
* Topic chips on cards stay at least 24px tall, whatever line height the theme sets.
* Cards show the saved date in the site's date format.

= 0.8.0 =

* Stop downloading Open Graph images into the Media Library. Only the image address is stored, and visitors' browsers load it from the source site without a referrer. A missing or blocked image falls back to the entry's glyph.
* Editors can change or clear the preview image address in the Jot details box; a featured image set by hand takes precedence.
* After updating, a background task replaces images downloaded by 0.6.0–0.7.0 with their source address and removes the downloaded copies from the Media Library.

= 0.7.0 =

* Add a dedicated RSS feed of published library entries at /feed/library/, with per-topic feeds via ?jot_topic=slug. Items link to the saved page and include the curator note, short link, topics and preview image.
* Announce the feed in the page head on library pages and entries, and show an RSS link next to the entry count.

= 0.6.1 =

* Remove the unread reading-status feature: the Unread marker, the editor dropdown, the Shortcut reading_status parameter, and the CSV reading_status column.
* Pinboard hover effects apply only on devices with real hover, so a tap on a phone no longer leaves a print lifted.

= 0.6.0 =

* Redesign the library block as a pinboard of tilted preview prints with theme-derived colours, a code stamp that copies the short link, curator notes, saved dates and linked topic chips.
* Download a page's Open Graph image once into the Media Library and use it as the entry's featured image. Themes that show featured images on single posts now show it on entry pages too.
* Replace numbered pagination with lazy loading and a Load more fallback that works without JavaScript.
* Fold less-used topics behind a "+N more" chip.
* The library block now defaults to wide alignment.
* Uninstall cleanup also removes preview images the plugin downloaded.

= 0.5.1 =

* Refresh plugin and block asset versions for the updated public-library copy button.

= 0.5.0 =

* Add an authenticated REST endpoint for iOS Shortcuts and other trusted personal clients.
* Save Shortcut entries as drafts, return stable reference details, and queue background enrichment.

= 0.4.0 =

* Enrich CSV imports in safe background batches with missing page titles, descriptions, and topic suggestions.
* Read Open Graph metadata and preserve every explicitly curated CSV value.

= 0.3.0 =

* Add a dynamic Saved Links by Date block with inclusive From and To controls.
* Display published entries in the selected site-timezone range, newest first.

= 0.2.0 =

* Add administrator CSV checking, import, and export with round-trip entry fields and conflict protection.
* Suggest topics from page metadata and existing library topics without an external AI service.
* Make the repository plugin-first and publish tagged ZIP files through GitHub releases.

= 0.1.3 =

* Make public-list short codes copy their complete short URL with accessible tooltip feedback.

= 0.1.2 =

* Lead public library entries with their titles and provide a compact “Copy short link CODE” action in the reference footer.
* Adapt search and topic controls to wide, medium, and narrow block containers.
* Keep pagination links anchored to the library page.

= 0.1.1 =

* Consolidate entry creation into one admin flow.
* Arrange public library cards to follow the original Jot identity-first layout while inheriting the active theme.

= 0.1.0 =

* Initial Jot Library plugin.
