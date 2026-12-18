<?php
/** @var array<string,mixed> $attributes */

if (! defined('ABSPATH')) {
	exit;
}

echo JotLibrary\Library_Block::render($attributes); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes dynamic values and returns block markup.
