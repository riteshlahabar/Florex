<?php

declare(strict_types=1);

namespace App\Support\Html;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * An allow-list cleaner for admin-authored rich text.
 *
 * CMS pages and rich-text home sections are printed unescaped on the shop,
 * and the role that writes them - content editor - is deliberately the
 * narrowest in the panel. Without this, that role could put a `<script>` in
 * front of every customer. Formatting tags survive; scripts, styles, frames,
 * event handlers and `javascript:` links do not.
 *
 * Applied on **save**, so what is stored is what renders and the storefront
 * does no work per request.
 */
final class SafeHtml
{
    /** @var array<string, array<int, string>> tag => allowed attributes */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'hr' => [], 'span' => [], 'div' => [], 'small' => [],
        // The prototype's page blocks (about-split, faq rows) are built from these.
        'article' => [], 'section' => [], 'details' => [], 'summary' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
    ];

    /** Removed with everything inside them, not just unwrapped. */
    private const DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html === null ? null : '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="safe-html-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('safe-html-root');

        if (! $root instanceof DOMElement) {
            return strip_tags($html);
        }

        self::cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROPPED, true)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanChildren($child);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unknown wrapper: keep its text and children, lose the tag.
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            self::cleanAttributes($child, self::ALLOWED[$tag]);
        }
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private static function cleanAttributes(DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);

            // `class` is kept on every allowed tag so seeded prototype blocks
            // survive an admin edit; only plain class tokens, nothing else.
            if ($name === 'class') {
                if (preg_match('/^[A-Za-z0-9_ -]{1,200}$/', $attribute->value) !== 1) {
                    $element->removeAttribute($attribute->name);
                }

                continue;
            }

            if (! in_array($name, $allowed, true)
                || (in_array($name, ['href', 'src'], true) && ! self::isSafeUrl($attribute->value))) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /**
     * Relative paths, anchors, http(s), mailto and tel. Everything else -
     * `javascript:`, `data:`, `vbscript:` - is a way to run script.
     */
    private static function isSafeUrl(string $url): bool
    {
        $url = trim(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');

        if ($url === '' || ! preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            return ! str_starts_with($url, '//');
        }

        return (bool) preg_match('/^(https?|mailto|tel):/i', $url);
    }
}
