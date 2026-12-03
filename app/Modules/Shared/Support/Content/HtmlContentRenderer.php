<?php

namespace App\Modules\Shared\Support\Content;

use Illuminate\Support\HtmlString;

class HtmlContentRenderer
{
    public function render(?string $content): HtmlString
    {
        $content = $this->normalize($content);

        if ($content === '') {
            return new HtmlString('');
        }

        return new HtmlString($content);
    }

    public function normalize(?string $content): string
    {
        $content = trim((string) $content);

        if ($content === '') {
            return '';
        }

        $content = $this->unwrapHtmlCodeBlocks($content);

        return html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    protected function unwrapHtmlCodeBlocks(string $content): string
    {
        $content = (string) preg_replace_callback(
            '/<pre><code(?:\s[^>]*)?>(.*?)<\/code><\/pre>/is',
            function (array $matches): string {
                $decoded = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if ($this->looksLikeHtml($decoded)) {
                    return $decoded;
                }

                return $matches[0];
            },
            $content
        );

        return (string) preg_replace_callback(
            '/<pre(?:\s[^>]*)?>(.*?)<\/pre>/is',
            function (array $matches): string {
                $decoded = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if ($this->looksLikeHtml($decoded)) {
                    return $decoded;
                }

                return $matches[0];
            },
            $content
        );
    }

    protected function looksLikeHtml(string $content): bool
    {
        return preg_match('/<\s*(img|picture|figure|p|br|h[1-6]|ul|ol|li|strong|em|a|blockquote|table|div|section|iframe|video)\b/i', $content) === 1;
    }
}
