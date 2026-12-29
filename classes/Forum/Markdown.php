<?php

/**
 * @module Forum
 */

/**
 * Minimal safe Markdown renderer for forum posts. Covers the subset of Markdown
 * that matters for forum content: bold, italic, inline code, code blocks,
 * links, images, headings, lists, blockquotes, horizontal rules, and line breaks.
 *
 * All HTML in the input is escaped before rendering, so user content cannot
 * inject scripts or markup. The output is safe to embed in an HTML page.
 *
 * @class Forum_Markdown
 */
class Forum_Markdown
{
	/**
	 * Render Markdown text to HTML.
	 * @method render
	 * @static
	 * @param {string} $text Raw Markdown
	 * @return {string} Safe HTML
	 */
	static function render($text)
	{
		if (!is_string($text) || $text === '') return '';

		// Normalize line endings
		$text = str_replace(array("\r\n", "\r"), "\n", $text);

		// Escape all HTML first — this is what makes it safe
		$text = htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		// Fenced code blocks (``` ... ```)
		$text = preg_replace_callback(
			'/^```(\w*)\n(.*?)\n```$/ms',
			function ($m) {
				$lang = $m[1] ? ' class="language-' . $m[1] . '"' : '';
				return '<pre><code' . $lang . '>' . $m[2] . '</code></pre>';
			},
			$text
		);

		// Inline code (`code`)
		$text = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $text);

		// Headings (### Heading)
		$text = preg_replace('/^######\s+(.+)$/m', '<h6>$1</h6>', $text);
		$text = preg_replace('/^#####\s+(.+)$/m', '<h5>$1</h5>', $text);
		$text = preg_replace('/^####\s+(.+)$/m', '<h4>$1</h4>', $text);
		$text = preg_replace('/^###\s+(.+)$/m', '<h3>$1</h3>', $text);
		$text = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $text);
		$text = preg_replace('/^#\s+(.+)$/m', '<h1>$1</h1>', $text);

		// Blockquotes (> text)
		$text = preg_replace_callback(
			'/(?:^&gt;\s?(.*)$\n?)+/m',
			function ($m) {
				$lines = preg_replace('/^&gt;\s?/m', '', $m[0]);
				return '<blockquote>' . trim($lines) . '</blockquote>';
			},
			$text
		);

		// Horizontal rules
		$text = preg_replace('/^[-*_]{3,}$/m', '<hr>', $text);

		// Only web, mail and same-site addresses may be linked or shown: never javascript: or data:
		$text = preg_replace(
			'~\]\((?!https?://|mailto:|/|\#)[^)\s]*~i', '](#', $text
		);

		// Images ![alt](url)
		$text = preg_replace(
			'/!\[([^\]]*)\]\(([^)\s]+?)(?:\s+&quot;([^&]*)&quot;)?\)/',
			'<img src="$2" alt="$1" title="$3" style="max-width:100%">',
			$text
		);

		// Links [text](url)
		$text = preg_replace(
			'/\[([^\]]+)\]\(([^)\s]+?)(?:\s+&quot;([^&]*)&quot;)?\)/',
			'<a href="$2" title="$3" rel="nofollow noopener" target="_blank">$1</a>',
			$text
		);

		// Autolink bare URLs (but not ones already inside href or src)
		$text = preg_replace(
			'~(?<!href="|src="|">)(https?://[^\s<&]+)~',
			'<a href="$1" rel="nofollow noopener" target="_blank">$1</a>',
			$text
		);

		// Bold + italic (***text*** or ___text___)
		$text = preg_replace('/\*\*\*(.+?)\*\*\*/', '<strong><em>$1</em></strong>', $text);
		$text = preg_replace('/___(.+?)___/', '<strong><em>$1</em></strong>', $text);

		// Bold (**text** or __text__)
		$text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
		$text = preg_replace('/__(.+?)__/', '<strong>$1</strong>', $text);

		// Italic (*text* or _text_)
		$text = preg_replace('/\*([^\s*](?:[^*]*[^\s*])?)\*/', '<em>$1</em>', $text);
		$text = preg_replace('/_([^\s_](?:[^_]*[^\s_])?)_/', '<em>$1</em>', $text);

		// Strikethrough (~~text~~)
		$text = preg_replace('/~~(.+?)~~/', '<del>$1</del>', $text);

		// Unordered lists (- item or * item)
		$text = preg_replace_callback(
			'/(?:^[\-\*]\s+.+$\n?)+/m',
			function ($m) {
				$items = preg_split('/^[\-\*]\s+/m', trim($m[0]));
				$items = array_filter($items, 'strlen');
				$html = '<ul>';
				foreach ($items as $item) {
					$html .= '<li>' . trim($item) . '</li>';
				}
				return $html . '</ul>';
			},
			$text
		);

		// Ordered lists (1. item)
		$text = preg_replace_callback(
			'/(?:^\d+\.\s+.+$\n?)+/m',
			function ($m) {
				$items = preg_split('/^\d+\.\s+/m', trim($m[0]));
				$items = array_filter($items, 'strlen');
				$html = '<ol>';
				foreach ($items as $item) {
					$html .= '<li>' . trim($item) . '</li>';
				}
				return $html . '</ol>';
			},
			$text
		);

		// Paragraphs: double newlines become paragraph breaks
		$text = preg_replace('/\n{2,}/', '</p><p>', trim($text));
		// Single newlines become <br>
		$text = preg_replace('/\n/', '<br>', $text);

		// Wrap in paragraph if not already a block element
		if (!preg_match('/^<(h[1-6]|pre|ul|ol|blockquote|hr|p)/', $text)) {
			$text = '<p>' . $text . '</p>';
		}

		// Clean up empty paragraphs
		$text = preg_replace('/<p>\s*<\/p>/', '', $text);
		// Clean up paragraphs around block elements
		$text = preg_replace('/<p>\s*(<(?:h[1-6]|pre|ul|ol|blockquote|hr)[^>]*>)/', '$1', $text);
		$text = preg_replace('/(<\/(?:h[1-6]|pre|ul|ol|blockquote)>)\s*<\/p>/', '$1', $text);

		return $text;
	}
}
