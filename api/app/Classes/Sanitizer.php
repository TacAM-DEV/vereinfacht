<?php

namespace App\Classes;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Sanitizer
{
    protected HtmlSanitizer $htmlSanitizer;

    public function __construct()
    {
        $this->htmlSanitizer = $this->getHtmlSanitizer();
    }

    public function get(string $string): string
    {
        $string = $this->sanitizeHtml($string);

        return $this->hasVisibleContent($string) ? $string : '';
    }

    /**
     * The rich text editor saves an empty field as "<p></p>".
     */
    protected function hasVisibleContent(string $html): bool
    {
        $text = html_entity_decode(strip_tags($html, '<img>'), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/[^\s\x{00A0}]/u', $text) === 1;
    }

    protected function sanitizeHtml(string $string): string
    {
        return $this->htmlSanitizer->sanitize($string);
    }

    protected function getHtmlSanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements();

        return new HtmlSanitizer($config);
    }
}
