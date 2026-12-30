<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The formatted texts people write in the editor (<x-rich-text />).
 *
 * They arrive as HTML from the browser, which can send anything it likes, so
 * they are reduced to the elements and attributes listed here - when they are
 * saved, and again when they are printed.
 */
class RichText
{
    private const array ELEMENTS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'mark', 'sub', 'sup', 'blockquote', 'ul', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'code', 'pre', 'hr',
        'table', 'thead', 'tbody', 'tr',
    ];

    /**
     * Elements that go together with their content. Of any other element that
     * is not allowed only the tags go, and the text inside stays.
     */
    private const array DROPPED = [
        'script', 'style', 'template', 'noscript', 'iframe', 'object', 'embed', 'svg', 'math',
        'title', 'textarea', 'select',
    ];

    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * The safe HTML to store. A text without any content becomes an empty
     * string, which is what the pages check for.
     */
    public static function clean(?string $html): string
    {
        self::$sanitizer ??= new HtmlSanitizer(self::config());

        $clean = trim(self::$sanitizer->sanitize($html ?? ''));

        return self::text($clean) === '' && ! preg_match('/<(img|hr|table)\b/', $clean) ? '' : $clean;
    }

    /**
     * The safe HTML to print; Blade does not escape it again.
     */
    public static function toHtml(?string $html): HtmlString
    {
        return new HtmlString(self::clean($html));
    }

    /**
     * What a reader sees of it, without any markup.
     */
    public static function text(?string $html): string
    {
        $text = html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES | ENT_HTML5);

        return (string) preg_replace('/^[\s\x{A0}]+|[\s\x{A0}]+$/u', '', $text);
    }

    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('ol', ['start'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            // The default silently cuts off after 20,000 characters, which a
            // privacy policy exceeds. The forms limit the length instead.
            ->withMaxInputLength(-1);

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        return $config;
    }
}
