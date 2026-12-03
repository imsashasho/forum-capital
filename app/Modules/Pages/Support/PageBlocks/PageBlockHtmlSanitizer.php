<?php

namespace App\Modules\Pages\Support\PageBlocks;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

class PageBlockHtmlSanitizer
{
    /**
     * @param  array<string, array<int, string>>  $allowedAttributes
     */
    public function sanitize(?string $html, array $allowedTags, array $allowedAttributes = []): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="root">'.$html.'</div></body></html>';

        if (! $dom->loadHTML('<?xml encoding="UTF-8">' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
            return '';
        }

        foreach ($dom->childNodes as $childNode) {
            if ($childNode->nodeType === XML_PI_NODE) {
                $dom->removeChild($childNode);
                break;
            }
        }

        /** @var DOMElement|null $root */
        $root = $dom->getElementById('root');
        if (! $root) {
            return '';
        }

        $this->sanitizeNode($root, $allowedTags, $allowedAttributes);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        libxml_clear_errors();

        return trim($output);
    }

    /**
     * @param  array<int, string>  $allowedTags
     * @param  array<string, array<int, string>>  $allowedAttributes
     */
    protected function sanitizeNode(DOMNode $node, array $allowedTags, array $allowedAttributes): void
    {
        if ($node instanceof DOMElement && strtolower($node->tagName) !== 'div') {
            $tag = strtolower($node->tagName);

            if (! in_array($tag, $allowedTags, true)) {
                $this->unwrapNode($node);

                return;
            }

            $allowedForTag = $allowedAttributes[$tag] ?? [];
            if ($node->hasAttributes()) {
                $attrs = [];
                foreach ($node->attributes as $attribute) {
                    $attrs[] = $attribute->name;
                }

                foreach ($attrs as $attributeName) {
                    if (! in_array($attributeName, $allowedForTag, true)) {
                        $node->removeAttribute($attributeName);
                        continue;
                    }

                    $value = trim((string) $node->getAttribute($attributeName));

                    if (in_array($attributeName, ['href', 'src'], true) && ! $this->isSafeUrl($value)) {
                        $node->removeAttribute($attributeName);
                    }
                }
            }
        }

        $children = [];
        foreach ($node->childNodes as $childNode) {
            $children[] = $childNode;
        }

        foreach ($children as $child) {
            $this->sanitizeNode($child, $allowedTags, $allowedAttributes);
        }
    }

    protected function unwrapNode(DOMElement $node): void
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

    protected function isSafeUrl(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        if (Str::startsWith($value, ['#', '/', './', '../'])) {
            return true;
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);
        if (! is_string($scheme)) {
            return true;
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true);
    }
}
