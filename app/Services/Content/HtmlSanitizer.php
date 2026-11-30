<?php

namespace App\Services\Content;

use DOMCdataSection;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Allow-list sanitizer for the rich text the team edits in the CMS.
 *
 * It runs on save and again on render: stored markup can never be trusted,
 * even when it was written by an administrator.
 */
final class HtmlSanitizer
{
    /** @var array<int, string> */
    private const ALLOWED_TAGS = [
        'p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 'br', 'a', 'blockquote',
    ];

    /** @var array<int, string> */
    private const URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * Elements whose whole content is removed: unwrapping a script would
     * turn its code into visible text on the page.
     *
     * @var array<int, string>
     */
    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'template', 'noscript', 'form', 'input', 'button', 'textarea',
        'select', 'option', 'link', 'meta', 'base', 'head', 'title',
    ];

    public function sanitize(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>',
            LIBXML_NONET,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);

        if (! $loaded || $body === null) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $this->cleanChildren($body, $dom);

        $output = '';

        foreach ($body->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function cleanChildren(DOMNode $parent, DOMDocument $dom): void
    {
        $child = $parent->firstChild;

        while ($child !== null) {
            $next = $child->nextSibling;

            if ($child instanceof DOMCdataSection) {
                $parent->replaceChild($dom->createTextNode($child->nodeValue ?? ''), $child);
            } elseif ($child instanceof DOMText) {
                // Plain text is always safe: it is serialized escaped.
            } elseif ($child instanceof DOMElement) {
                $tag = strtolower($child->nodeName);

                if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                    $parent->removeChild($child);
                } elseif (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    $this->cleanChildren($child, $dom);
                    $this->unwrap($child);
                } else {
                    $this->cleanAttributes($child, $tag);
                    $this->cleanChildren($child, $dom);
                }
            } else {
                // Comments and processing instructions add nothing for readers.
                $parent->removeChild($child);
            }

            $child = $next;
        }
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = $tag === 'a' ? ['href', 'target'] : [];

        foreach (iterator_to_array($element->attributes ?? []) as $attribute) {
            if (! in_array(strtolower($attribute->nodeName), $allowed, true)) {
                $element->removeAttributeNode($attribute);
            }
        }

        if ($tag !== 'a') {
            return;
        }

        $href = $this->cleanUrl($element->getAttribute('href'));

        if ($href === null) {
            $element->removeAttribute('href');
            $element->removeAttribute('target');
            $element->removeAttribute('rel');

            return;
        }

        $element->setAttribute('href', $href);
        $element->setAttribute('rel', 'noopener noreferrer');

        if (strtolower(trim($element->getAttribute('target'))) === '_blank') {
            $element->setAttribute('target', '_blank');
        } else {
            $element->removeAttribute('target');
        }
    }

    private function cleanUrl(string $url): ?string
    {
        $url = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $url) ?? '');

        if ($url === '') {
            return null;
        }

        // Browsers ignore whitespace inside a scheme, so check a compact copy.
        $probe = preg_replace('/\s+/', '', $url) ?? '';

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $probe, $matches) === 1
            && ! in_array(strtolower($matches[1]), self::URL_SCHEMES, true)) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            return null;
        }

        if (str_contains($url, '\\')) {
            return null;
        }

        return $url;
    }
}
