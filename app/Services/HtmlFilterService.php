<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Database\Eloquent\Collection;

class HtmlFilterService
{
    public function filterHtml($html)
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }

        $allowedTags = [
            'a', 'b', 'blockquote', 'br', 'code', 'em', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'i', 'li', 'ol', 'p', 'pre', 'span', 'strong', 'u', 'ul',
        ];

        $allowedAttributes = [
            '*' => ['class'],
            'a' => ['href', 'title', 'target', 'rel', 'class'],
        ];

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($doc);
        $nodes = $xpath->query('//*');

        if ($nodes) {
            foreach (iterator_to_array($nodes) as $node) {
                if (! $node instanceof DOMElement) {
                    continue;
                }

                $tag = strtolower($node->nodeName);
                if (! in_array($tag, $allowedTags, true)) {
                    $this->unwrapNode($node);
                    continue;
                }

                $this->sanitizeAttributes($node, $allowedAttributes);
            }
        }

        return (string) $doc->saveHTML();
    }
    
    public function filterHtmlCollectionByField(Collection $collection, string $key)
    {
        return $collection->map(function ($item) use($key){
            $item->$key = $this->filterHtml($item->$key);
            return $item;
        });
    }

    private function sanitizeAttributes(DOMElement $node, array $allowedAttributes): void
    {
        $tag = strtolower($node->nodeName);
        $allowed = array_merge($allowedAttributes['*'] ?? [], $allowedAttributes[$tag] ?? []);

        if ($node->hasAttributes()) {
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->nodeName);

                if ($name === 'style' || str_starts_with($name, 'on') || ! in_array($name, $allowed, true)) {
                    $node->removeAttributeNode($attr);
                    continue;
                }

                if ($tag === 'a' && $name === 'href') {
                    $href = trim((string) $attr->nodeValue);
                    if (! $this->isSafeHref($href)) {
                        $node->removeAttribute('href');
                    }
                }
            }
        }

        if ($tag === 'a') {
            $target = strtolower((string) $node->getAttribute('target'));
            if ($target === '_blank') {
                $rel = trim((string) $node->getAttribute('rel'));
                $relParts = array_filter(preg_split('/\s+/', $rel) ?: []);
                $relParts[] = 'noopener';
                $relParts[] = 'noreferrer';
                $node->setAttribute('rel', implode(' ', array_values(array_unique($relParts))));
            }
        }
    }

    private function isSafeHref(string $href): bool
    {
        if ($href === '' || $href[0] === '#' || $href[0] === '/') {
            return true;
        }

        $parts = parse_url($href);
        if ($parts === false) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    private function unwrapNode(DOMNode $node): void
    {
        $parent = $node->parentNode;
        if (! $parent) {
            return;
        }

        while ($node->firstChild) {
            $parent->insertBefore($node->firstChild, $node);
        }

        $parent->removeChild($node);
    }
}
