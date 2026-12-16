<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Oblikovano besedilo (HTML iz urejevalnika): čiščenje pred shranjevanjem in pretvorbe v navadno besedilo.
 */
class RichText
{
    public const MAX_LENGTH = 20000;

    private const ELEMENTS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'hr'];

    /** Dovoli samo osnovno oblikovanje in povezave; prazno besedilo vrne kot null. */
    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $clean = trim(self::sanitizer()->sanitize($html));

        return self::isEmpty($clean) ? null : $clean;
    }

    public static function isEmpty(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES | ENT_HTML5), " \t\n\r\0\x0B\u{A0}") === '';
    }

    /** Navadno besedilo v odstavke (prazna vrstica loči odstavke). */
    public static function fromPlain(?string $text): ?string
    {
        $text = trim(str_replace("\r\n", "\n", $text ?? ''));

        if ($text === '') {
            return null;
        }

        return collect(preg_split("/\n\s*\n/", $text))
            ->map(fn (string $p) => '<p>'.str_replace("\n", '<br>', e(trim($p))).'</p>')
            ->implode('');
    }

    /** HTML v navadno besedilo (za mobilno aplikacijo in povzetke). */
    public static function toPlain(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $text = preg_replace('#<br\s*/?>#i', "\n", $html);
        $text = preg_replace('#</(p|h2|h3|blockquote|ul|ol)>#i', "\n\n", $text);
        $text = preg_replace('#<li[^>]*>#i', '• ', $text);
        $text = preg_replace('#</li>#i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);
        $text = trim(preg_replace("/\n{3,}/", "\n\n", preg_replace("/[ \t]+\n/", "\n", $text)));

        return $text === '' ? null : $text;
    }

    private static function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks(false)
            ->allowElement('a', ['href'])
            ->forceAttribute('a', 'target', '_blank')
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->withMaxInputLength(self::MAX_LENGTH * 2);

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        return new HtmlSanitizer($config);
    }
}
