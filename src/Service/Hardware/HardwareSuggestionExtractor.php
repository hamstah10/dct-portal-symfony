<?php

declare(strict_types=1);

namespace App\Service\Hardware;

use App\Entity\HardwareManufacturer;
use App\Entity\SuperadminEngineBookmark;
use App\Entity\User;
use App\Entity\VehicleStage;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Erkennt Hardware-Teile in den gespeicherten Motor-Daten (KI-Analyse „Hardware für Stage 2 und mehr“ und
 * persönliche Merkliste) und liefert sie als Vorschläge. Es wird nichts gespeichert; die Übernahme in die Stage
 * erfolgt bewusst durch den Nutzer.
 *
 * Preise in Analysen sind Endkundenpreise (brutto); Vorschläge enthalten daher den umgerechneten Nettopreis.
 */
final class HardwareSuggestionExtractor
{
    public const TEMPLATE = 'hardware';
    public const SOURCE_ANALYSIS = 'motor_analysis';
    public const SOURCE_BOOKMARK = 'bookmark';

    private const TAX_RATE = 19.0;

    /** Überschriften und Zwischenüberschriften, unter denen keine Teile aufgelistet werden (gilt auch für untergeordnete Überschriften). */
    private const SKIP_HEADING = '/zusammenfassung|fazit|empfehlung|empfohlen|reihenfolge|gesamtkosten|kosten|preisaufstellung|aufstellung|tabelle|übersicht|stage-paket|warn|hinweis|risik|rechtlich|eintragung|vorsicht|wichtig|leistungsgewinn|\bleistung\b|vorteile|nachteile|quellen/iu';

    /** Namen, die keine Hardware sind (Software, Arbeitsleistung, Summenzeilen). */
    private const SKIP_NAME = '/software|ecu-unlock|remap|montage|abstimmung|einbau|gesamt|summe|paket|^stage\b/iu';

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function suggestionsForStage(VehicleStage $stage, ?User $user): array
    {
        $engine = $stage->getVehicleEngine();
        if (null === $engine) {
            return [];
        }

        $manufacturers = array_map(
            static fn (HardwareManufacturer $manufacturer): string => $manufacturer->getName(),
            $this->entityManager->getRepository(HardwareManufacturer::class)->findBy(['active' => true])
        );

        $fromAnalyses = [];
        $analyses = $engine->getAiAnalysisData()['analyses'] ?? [];
        foreach (array_reverse(is_array($analyses) ? $analyses : []) as $analysis) {
            if (!is_array($analysis) || self::TEMPLATE !== ($analysis['template'] ?? null) || !is_string($analysis['result'] ?? null)) {
                continue;
            }

            $savedAt = is_string($analysis['savedAt'] ?? null) ? $analysis['savedAt'] : '';
            $label = '' !== $savedAt && false !== strtotime($savedAt)
                ? 'Analyse vom '.date('d.m.Y', (int) strtotime($savedAt))
                : 'Analyse';
            $fromAnalyses = array_merge($fromAnalyses, $this->parse($analysis['result'], self::SOURCE_ANALYSIS, 'analysis:'.$savedAt, $label, $manufacturers));
        }

        // Gemerkte Textstellen kommen zuerst: der Nutzer hat sie bewusst ausgewählt.
        $fromBookmarks = [];
        if (null !== $user) {
            $bookmarks = $this->entityManager->getRepository(SuperadminEngineBookmark::class)
                ->findBy(['engine' => $engine, 'user' => $user], ['createdAt' => 'DESC']);
            foreach ($bookmarks as $bookmark) {
                if (false === mb_stripos($bookmark->getCategory(), 'hardware')) {
                    continue;
                }
                $ref = 'bookmark:'.$bookmark->getId();
                $found = $this->parse($bookmark->getContent(), self::SOURCE_BOOKMARK, $ref, 'Merkliste', $manufacturers);
                $fromBookmarks = array_merge($fromBookmarks, [] !== $found ? $found : $this->parsePlainText($bookmark->getContent(), $ref, $manufacturers));
            }
        }
        $suggestions = array_merge($fromBookmarks, $fromAnalyses);

        $existingNames = [];
        $existingRefs = [];
        foreach ($stage->getHardwareItems() as $item) {
            $existingNames[self::normalize($item->getEffectiveName())] = true;
            if (null !== $item->getSourceRef()) {
                $existingRefs[$item->getSourceRef()] = true;
            }
        }

        $unique = [];
        foreach ($suggestions as $suggestion) {
            if (isset($unique[$suggestion['key']])) {
                continue;
            }
            $suggestion['alreadyAdded'] = isset($existingNames[self::normalize($suggestion['name'])]) || isset($existingRefs[$suggestion['sourceRef']]);
            $unique[$suggestion['key']] = $suggestion;
        }

        return array_values($unique);
    }

    /**
     * Zerlegt Markdown (Überschrift je Kategorie, „- **Teil**“ mit Unterpunkten, optional Tabellen) in Vorschläge.
     *
     * @param list<string> $manufacturers bekannte Hersteller-Namen aus dem Katalog
     *
     * @return list<array<string, mixed>>
     */
    public function parse(string $text, string $source, string $sourceRef, string $sourceLabel, array $manufacturers = []): array
    {
        $items = [];
        $heading = '';
        $label = '';
        $active = true;
        $sectionSkipped = false;
        $skipLevel = null;
        $current = null;
        $tableHeader = null;
        $index = 0;

        $flush = static function () use (&$current, &$items): void {
            if (null !== $current) {
                $items[] = $current;
                $current = null;
            }
        };

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $trimmed = trim($line);
            if ('' === $trimmed) {
                continue;
            }

            if (preg_match('/^(#{1,6})\s+(.*)$/u', $trimmed, $match)) {
                $flush();
                $tableHeader = null;
                $level = strlen($match[1]);
                $heading = self::clean($match[2]);
                $label = '';
                if (null === $skipLevel || $level <= $skipLevel) {
                    $skipLevel = 1 === preg_match(self::SKIP_HEADING, $heading) ? $level : null;
                }
                $sectionSkipped = null !== $skipLevel;
                $active = !$sectionSkipped;
                continue;
            }

            if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trimmed)) {
                $flush();
                $tableHeader = null;
                continue;
            }

            if (str_starts_with($trimmed, '|')) {
                $flush();
                $cells = array_map(static fn (string $cell): string => self::clean($cell), explode('|', trim($trimmed, '| ')));
                if (preg_match('/^[\s:|-]+$/', $trimmed)) {
                    continue;
                }
                if (null === $tableHeader) {
                    $tableHeader = array_map('mb_strtolower', $cells);
                    continue;
                }
                if ($active) {
                    $row = $this->itemFromTableRow($tableHeader, $cells);
                    if (null !== $row) {
                        $items[] = $row + ['heading' => trim($heading.' '.$label)];
                    }
                }
                continue;
            }
            $tableHeader = null;

            if (preg_match('/^(\s*)(?:[-*•]|\d+\.)\s+(.*)$/u', $line, $match)) {
                $indent = strlen($match[1]);
                $content = $match[2];

                if ($indent >= 2) {
                    if (null !== $current) {
                        $current['details'][] = self::clean($content);
                    }
                    continue;
                }

                if (!preg_match('/^\*\*(.+?)\*\*(.*)$/u', $content, $bold)) {
                    continue;
                }

                $name = self::clean($bold[1]);
                $rest = trim($bold[2]);
                $flush();

                if (str_ends_with(rtrim($bold[1]), ':') || str_starts_with($rest, ':') && '' === trim(substr($rest, 1))) {
                    $label = rtrim($name, ': ');
                    $active = !$sectionSkipped && 1 !== preg_match(self::SKIP_HEADING, $label);
                    continue;
                }

                if (!$active || '' === $name || preg_match('/^(\+|ca\.|bis zu|\d)/iu', $name) || preg_match(self::SKIP_NAME, $name)) {
                    continue;
                }

                $current = ['name' => $name, 'rest' => self::clean($rest), 'details' => [], 'heading' => trim($heading.' '.$label)];
                continue;
            }

            if (preg_match('/^\*\*(.+?)\*\*(.*)$/u', $trimmed, $match)) {
                $flush();
                $label = rtrim(self::clean($match[1]), ': ');
                $active = !$sectionSkipped && 1 !== preg_match(self::SKIP_HEADING, $label);
            }
        }
        $flush();

        $suggestions = [];
        foreach ($items as $item) {
            ++$index;
            $suggestions[] = $this->toSuggestion($item, $source, $sourceRef.'#'.$index, $sourceLabel, $manufacturers);
        }

        return $suggestions;
    }

    /**
     * Fallback für Merkliste-Texte ohne Listenstruktur: der markierte Text wird zu einem Vorschlag.
     *
     * @param list<string> $manufacturers
     *
     * @return list<array<string, mixed>>
     */
    public function parsePlainText(string $text, string $sourceRef, array $manufacturers = []): array
    {
        $cleaned = self::clean($text);
        if ('' === $cleaned) {
            return [];
        }

        // Name = Text bis zum ersten Preis bzw. „ca.“; der vollständige Text bleibt als Hinweis erhalten.
        $name = trim((string) preg_replace('/[\s,;:(–—-]*(?:ca\.\s*)?\d[\d.,]*\s*(?:[-–—]\s*\d[\d.,]*\s*)?(?:€|eur\b|euro\b|ps\b).*$/iu', '', $cleaned), " \t,;:(–—-");
        if ('' === $name || preg_match(self::SKIP_NAME, $name)) {
            $name = $cleaned;
        }
        if (mb_strlen($name) > 120) {
            $name = rtrim(mb_substr($name, 0, 117)).'…';
        }

        return [$this->toSuggestion(['name' => $name, 'rest' => $cleaned, 'details' => [], 'heading' => ''], self::SOURCE_BOOKMARK, $sourceRef, 'Merkliste', $manufacturers)];
    }

    /**
     * @param array{name: string, rest: string, details: list<string>, heading: string} $item
     * @param list<string>                                                              $manufacturers
     *
     * @return array<string, mixed>
     */
    private function toSuggestion(array $item, string $source, string $sourceRef, string $sourceLabel, array $manufacturers): array
    {
        $name = mb_substr($item['name'], 0, 255);
        $slug = HardwareCategoryDefaults::guessSlug($name);
        if ('sonstiges' === $slug) {
            $slug = HardwareCategoryDefaults::guessSlug($item['heading']);
        }

        $details = $item['details'];
        $all = trim($item['rest'].' '.implode(' ', $details));
        $priceLine = '';
        foreach ($details as $detail) {
            if (preg_match('/^preis/iu', $detail)) {
                $priceLine = $detail;
                break;
            }
        }
        $price = self::parseGross('' !== $priceLine ? $priceLine : $all);

        $gain = null;
        if (preg_match('/\+\s*(\d{1,3})(?:\s*[-–]\s*\d{1,3})?\s*PS/iu', $all, $gainMatch)) {
            $gain = (int) $gainMatch[1];
        }

        $note = trim(implode("\n", array_filter([$item['rest'], ...$details], static fn (string $part): bool => '' !== $part)));
        if (self::normalize($note) === self::normalize($name)) {
            $note = '';
        }

        return [
            'key' => sha1(self::normalize($name).'|'.$slug),
            'name' => $name,
            'categorySlug' => $slug,
            'categoryName' => HardwareCategoryDefaults::CATEGORIES[$slug]['name'] ?? 'Sonstiges',
            'manufacturer' => self::matchManufacturer($name, $manufacturers),
            'priceNet' => null !== $price ? number_format($price / (1 + self::TAX_RATE / 100), 2, '.', '') : null,
            'hpGain' => $gain,
            'note' => '' !== $note ? mb_substr($note, 0, 1000) : null,
            'source' => $source,
            'sourceRef' => mb_substr($sourceRef, 0, 255),
            'sourceLabel' => $sourceLabel,
            'alreadyAdded' => false,
        ];
    }

    /**
     * @param list<string> $header
     * @param list<string> $cells
     *
     * @return array{name: string, rest: string, details: list<string>}|null
     */
    private function itemFromTableRow(array $header, array $cells): ?array
    {
        $name = '';
        $details = [];
        foreach ($cells as $position => $cell) {
            $column = $header[$position] ?? '';
            if ('' === $cell) {
                continue;
            }
            if ('' === $name && 1 === preg_match('/^(teil|bezeichnung|produkt|artikel|komponente|name)\b/iu', $column)) {
                $name = $cell;
                continue;
            }
            $details[] = ('' !== $column ? ucfirst($column).': ' : '').$cell;
        }

        if ('' === $name || 1 === preg_match(self::SKIP_NAME, $name)) {
            return null;
        }

        return ['name' => $name, 'rest' => '', 'details' => $details];
    }

    /** Erster Betrag mit €-Zeichen (bei Spannen der untere Wert) als Zahl; Fremdwährungen ohne € werden ignoriert. */
    private static function parseGross(string $text): ?float
    {
        if (!preg_match('/(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,2}))?(?:\s*[-–—]\s*(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?)?\s*(?:€|eur\b|euro\b)/iu', $text, $match)) {
            return null;
        }

        $value = (float) (str_replace('.', '', $match[1]).('' !== ($match[2] ?? '') ? '.'.$match[2] : ''));

        return $value > 0 ? $value : null;
    }

    /**
     * @param list<string> $manufacturers
     */
    private static function matchManufacturer(string $name, array $manufacturers): ?string
    {
        $found = null;
        foreach ($manufacturers as $manufacturer) {
            if ('' !== $manufacturer && false !== mb_stripos($name, $manufacturer) && (null === $found || mb_strlen($manufacturer) > mb_strlen($found))) {
                $found = $manufacturer;
            }
        }

        return $found;
    }

    private static function clean(string $text): string
    {
        $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $text) ?? $text;
        $text = str_replace(['**', '__', '`'], '', $text);
        $text = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', '', $text) ?? $text;
        $text = preg_replace('/^\s*\d+\.\s+/u', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text, " \t\n\r\0\x0B*");
    }

    public static function normalize(string $name): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($name)) ?? '';
    }
}
