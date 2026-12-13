<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'a', 'b', 'blockquote', 'br', 'code', 'div', 'em', 'h1', 'h2', 'h3',
        'h4', 'h5', 'h6', 'hr', 'i', 'iframe', 'img', 'li', 'ol', 'p', 'pre',
        'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'th', 'thead',
        'tr', 'u', 'ul',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'iframe' => ['src', 'title', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder'],
        '*' => ['class'],
    ];

    private const ALLOWED_IFRAME_HOSTS = [
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'player.vimeo.com',
    ];

    public static function clean(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        $trimmed = trim($html);
        if ($trimmed === '') {
            return '';
        }

        $previousUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body>'.$trimmed.'</body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            return e($trimmed);
        }

        self::sanitizeNode($body);

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'meta', 'link', 'base'], true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                self::sanitizeNode($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $allowedForTag = array_merge(
                self::ALLOWED_ATTRIBUTES['*'] ?? [],
                self::ALLOWED_ATTRIBUTES[$tag] ?? []
            );

            $attrNames = [];
            foreach ($child->attributes as $attribute) {
                $attrNames[] = $attribute->name;
            }

            foreach ($attrNames as $attrName) {
                $lowerAttr = strtolower($attrName);
                $attrValue = $child->getAttribute($attrName);

                if (strpos($lowerAttr, 'on') === 0 || !in_array($lowerAttr, $allowedForTag, true)) {
                    $child->removeAttribute($attrName);
                    continue;
                }

                if ($lowerAttr === 'href' && !self::isSafeUrl($attrValue, ['http', 'https', 'mailto', 'tel', 'relative'])) {
                    $child->removeAttribute($attrName);
                }

                if ($lowerAttr === 'src') {
                    if ($tag === 'iframe') {
                        if (!self::isAllowedIframeUrl($attrValue)) {
                            $node->removeChild($child);
                            continue 2;
                        }
                    } elseif (!self::isSafeUrl($attrValue, ['http', 'https', 'relative'])) {
                        $child->removeAttribute($attrName);
                    }
                }
            }

            if ($tag === 'a' && strtolower($child->getAttribute('target')) === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            if ($tag === 'iframe' && !$child->hasAttribute('src')) {
                $node->removeChild($child);
                continue;
            }

            self::sanitizeNode($child);
        }
    }

    private static function isSafeUrl(string $url, array $allowedSchemes): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
            return in_array('relative', $allowedSchemes, true);
        }

        if (strpos($url, '#') === 0) {
            return in_array('relative', $allowedSchemes, true);
        }

        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }

        if (!isset($parsed['scheme'])) {
            return in_array('relative', $allowedSchemes, true);
        }

        return in_array(strtolower($parsed['scheme']), $allowedSchemes, true);
    }

    private static function isAllowedIframeUrl(string $url): bool
    {
        $parsed = parse_url(trim($url));
        if (!$parsed || !isset($parsed['scheme'], $parsed['host'])) {
            return false;
        }

        return strtolower($parsed['scheme']) === 'https'
            && in_array(strtolower($parsed['host']), self::ALLOWED_IFRAME_HOSTS, true);
    }
}
