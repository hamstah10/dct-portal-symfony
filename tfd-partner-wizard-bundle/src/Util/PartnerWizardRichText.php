<?php

namespace Tfd\PartnerWizardBundle\Util;

/**
 * Beschreibungstexte von Antwortoptionen/Leistungen dürfen einfache Formatierung enthalten
 * (WYSIWYG im Admin und im Wizard-Editor). Erlaubt sind nur wenige Tags ohne Attribute.
 */
final class PartnerWizardRichText
{
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li'];

    public static function sanitize(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = preg_replace('#<(script|style|iframe|object|embed|template)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? '';
        $html = strip_tags($html, self::ALLOWED_TAGS);
        // Alle Attribute entfernen: <p class="x" onclick="…"> → <p>
        $html = preg_replace('#<(/?)(' . implode('|', self::ALLOWED_TAGS) . ')\b[^>]*?(/?)>#i', '<$1$2$3>', $html) ?? '';
        $html = trim($html);

        // Leere Editor-Ausgabe ("<p></p>", "<p>&nbsp;</p>") als leer behandeln.
        $plain = trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $plain === '' ? null : $html;
    }

    /**
     * Admin-Formularattribute für den CKEditor (assets/admin.js initialisiert alle Textareas mit data-ea-ckeditor5).
     *
     * @return array<string, string>
     */
    public static function editorAttributes(): array
    {
        return [
            'data-ea-ckeditor5' => '1',
            'data-ea-ckeditor5-config' => json_encode([
                'toolbar' => ['bold', 'italic', '|', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
            ], JSON_THROW_ON_ERROR),
        ];
    }
}
