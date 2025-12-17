<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Support
 * @brief    Support utility for HtmlSanitizer.
 */
namespace App\Support;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'em', 'u', 'ul', 'ol', 'li',
        'blockquote', 'a', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'h1', 'h2', 'h3', 'h4', 'span'
    ];

    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'table' => ['border', 'cellpadding', 'cellspacing'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'span' => ['class'],
    ];

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $doc->documentElement;
        if (!$root) {
            return '';
        }

        self::sanitizeNode($root);
        $output = $doc->saveHTML($root);
        return $output ?: '';
    }

    private static function sanitizeNode(\DOMNode $node): void
    {
        if ($node->nodeType === XML_ELEMENT_NODE) {
            $tag = strtolower($node->nodeName);
            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                $node->parentNode?->removeChild($node);
                return;
            }
            if ($node->hasAttributes()) {
                $allowedAttrs = self::ALLOWED_ATTRS[$tag] ?? [];
                $attrs = iterator_to_array($node->attributes);
                foreach ($attrs as $attr) {
                    $attrName = strtolower($attr->nodeName);
                    $value = $attr->nodeValue ?? '';
                    if (!in_array($attrName, $allowedAttrs, true)) {
                        $node->removeAttributeNode($attr);
                        continue;
                    }
                    if ($attrName === 'href' && preg_match('#^javascript:#i', $value)) {
                        $node->removeAttributeNode($attr);
                    }
                }
            }
        }

        if ($node->hasChildNodes()) {
            foreach (iterator_to_array($node->childNodes) as $child) {
                self::sanitizeNode($child);
            }
        }
    }
}
