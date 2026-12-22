<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMNode;

final class SafeHtml
{
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote', 'a'];
    private const DROP_CONTENT_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'form', 'input', 'button', 'video', 'audio'];

    public static function sanitize(string $html): string
    {
        if (! class_exists(DOMDocument::class)) {
            return nl2br(htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        $previousErrors = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument('1.0', 'UTF-8');
            // libxml's HTML parser otherwise treats an UTF-8 document as
            // Windows-1252/ISO-8859-1 and silently corrupts accents on save.
            $document->loadHTML(
                '<!doctype html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>',
                LIBXML_NONET | LIBXML_HTML_NODEFDTD,
            );
            $body = $document->getElementsByTagName('body')->item(0);
            if ($body === null) {
                return '';
            }

            $safe = '';
            foreach ($body->childNodes as $child) {
                $safe .= self::renderNode($child);
            }

            return $safe;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private static function renderNode(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars((string) $node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
            return '';
        }

        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= self::renderNode($child);
        }
        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            return $children;
        }
        if ($tag === 'br') {
            return '<br>';
        }

        $attributes = '';
        if ($tag === 'a' && $node->attributes?->getNamedItem('href') !== null) {
            $href = trim($node->attributes->getNamedItem('href')->nodeValue ?? '');
            if (self::isSafeHref($href)) {
                $attributes .= ' href="'.htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" rel="noopener noreferrer"';
            }
            if ($node->attributes->getNamedItem('title') !== null) {
                $title = $node->attributes->getNamedItem('title')->nodeValue ?? '';
                $attributes .= ' title="'.htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
            }
        }

        return '<'.$tag.$attributes.'>'.$children.'</'.$tag.'>';
    }

    private static function isSafeHref(string $href): bool
    {
        if ($href === '' || preg_match('/[\x00-\x20\\\\]/', $href) === 1 || str_starts_with($href, '//')) {
            return false;
        }

        return preg_match('~^(?:/(?!/)|#|https?://|mailto:)~i', $href) === 1;
    }
}
