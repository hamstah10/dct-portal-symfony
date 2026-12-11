<?php

declare(strict_types=1);

namespace App\Service\Hardware;

/**
 * Standard-Kategorien für Hardware-Teile samt Schlüsselwörtern; wird vom Seed-Befehl und von der
 * Vorschlags-Erkennung gemeinsam genutzt, damit beide dieselben Slugs verwenden.
 */
final class HardwareCategoryDefaults
{
    /**
     * Reihenfolge = Priorität bei der Erkennung (spezifischere Begriffe zuerst).
     *
     * @var array<string, array{name: string, keywords: list<string>}>
     */
    public const CATEGORIES = [
        'downpipe' => ['name' => 'Downpipe', 'keywords' => ['downpipe', 'downpipes', 'fallrohr']],
        'abgasanlage' => ['name' => 'Abgasanlage', 'keywords' => ['auspuff', 'abgasanlage', 'endschalldämpfer', 'endschalldaempfer', 'mittelschalldämpfer', 'sportauspuff', 'catback', 'cat-back', 'klappenauspuff', 'klappenanlage', 'exhaust']],
        'katalysator' => ['name' => 'Katalysator / Sportkat', 'keywords' => ['sportkat', 'katalysator', 'rußpartikelfilter', 'partikelfilter', 'dpf']],
        'ladeluftkuehler' => ['name' => 'Ladeluftkühler', 'keywords' => ['ladeluftkühler', 'ladeluftkuehler', 'ladeluftkühlung', 'intercooler', 'ldk']],
        'ladeluftschlaeuche' => ['name' => 'Ladeluftschläuche', 'keywords' => ['ladeluftschlauch', 'ladeluftschläuche', 'ladeluftschlaeuche', 'ladeluftrohr', 'ladedruckschlauch', 'ladeluftleitung', 'ladedruckrohr', 'charge pipe', 'boost pipe', 'charge/boost']],
        'turbolader' => ['name' => 'Turbolader', 'keywords' => ['turbolader', 'lader', 'hybridturbo', 'upgrade-turbo', 'turbo ', 'turbos', 'turbocharger']],
        'ansaugung' => ['name' => 'Ansaugung / Luftfilter', 'keywords' => ['ansaugung', 'ansaugsystem', 'luftfilter', 'sportluftfilter', 'airbox', 'ansaugrohr', 'ansaugkrümmer', 'ansaugbrücke', 'intake', 'cold air']],
        'kraftstoffsystem' => ['name' => 'Kraftstoffsystem', 'keywords' => ['kraftstoffpumpe', 'hochdruckpumpe', 'hdp', 'spritpumpe', 'kraftstoffsystem', 'kraftstoffleitung', 'benzinpumpe', 'lpfp', 'hpfp', 'einspritzung', 'port injection', 'port-injection', 'fuel pump']],
        'injektoren' => ['name' => 'Injektoren / Einspritzdüsen', 'keywords' => ['injektor', 'injektoren', 'einspritzdüse', 'einspritzventil', 'düsen', 'duesen', 'injector']],
        'kruemmer' => ['name' => 'Krümmer', 'keywords' => ['krümmer', 'kruemmer', 'fächerkrümmer', 'abgaskrümmer']],
        'kupplung' => ['name' => 'Kupplung / Schwungrad', 'keywords' => ['kupplung', 'schwungrad', 'zweimassenschwungrad', 'zms']],
        'wassereinspritzung' => ['name' => 'Wassereinspritzung / Kühlung', 'keywords' => ['wassereinspritzung', 'wasserkühler', 'ölkühler', 'kühler', 'kuehler']],
        'sonstiges' => ['name' => 'Sonstiges', 'keywords' => []],
    ];

    /** Slug der Kategorie, die zu einem Text passt; 'sonstiges', wenn nichts erkannt wird. */
    public static function guessSlug(string $text): string
    {
        $haystack = ' '.mb_strtolower($text).' ';
        foreach (self::CATEGORIES as $slug => $definition) {
            foreach ($definition['keywords'] as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $slug;
                }
            }
        }

        return 'sonstiges';
    }
}
