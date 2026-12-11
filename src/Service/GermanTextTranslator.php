<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\AI\Agent\Agent;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Uebersetzt fremdsprachige Freitexte (z. B. aus Scraper-Daten) ins Deutsche.
 * Deutsche Texte und technische Kurzbezeichnungen bleiben unveraendert. Ergebnisse werden zwischengespeichert.
 */
final class GermanTextTranslator
{
    private const MODEL = 'gpt-5-mini';

    private const GLOSSARY = [
        'petrol' => 'Benzin',
        'turbo petrol' => 'Turbo-Benzin',
        'gasoline' => 'Benzin',
        'diesel' => 'Diesel',
        'turbo diesel' => 'Turbodiesel',
        'heavy turbo diesel' => 'Turbodiesel (Schwerlast)',
    ];

    public function __construct(
        private readonly PlatformInterface $platform,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function translate(?string $text): ?string
    {
        $text = null === $text ? null : trim($text);
        if (null === $text || '' === $text) {
            return $text;
        }

        $glossary = self::GLOSSARY[mb_strtolower($text)] ?? null;
        if (null !== $glossary) {
            return $glossary;
        }

        if (!$this->looksTranslatable($text)) {
            return $text;
        }

        try {
            return $this->cache->get('german_translation_' . sha1($text), function (ItemInterface $item) use ($text): string {
                $item->expiresAfter(null);

                return $this->askModel($text);
            });
        } catch (\Throwable $exception) {
            $this->logger->warning('Uebersetzung ins Deutsche fehlgeschlagen, Originaltext bleibt erhalten.', ['error' => $exception->getMessage()]);

            return $text;
        }
    }

    private function looksTranslatable(string $text): bool
    {
        // Reine Codes, Zahlen und Kurzbezeichnungen ohne Woerter nicht uebersetzen.
        return 1 === preg_match('/\p{L}{3,}\s+\p{L}{2,}|[a-z]{4,}/u', $text) && 1 === preg_match('/\p{L}{3,}/u', $text);
    }

    private function askModel(string $text): string
    {
        $agent = new Agent($this->platform, self::MODEL);
        $prompt = "Uebersetze den folgenden Text aus der Fahrzeug-Chiptuning-Branche ins Deutsche. "
            . "Ist er bereits Deutsch, gib ihn unveraendert zurueck. Abkuerzungen wie DPF, AGR, DTC, ECU, Stage und Eigennamen bleiben unveraendert. "
            . "Antworte nur mit dem Ergebnistext.\n\n" . $text;

        $result = $agent->call(new MessageBag(Message::ofUser($prompt)));
        $content = method_exists($result, 'getContent') ? $result->getContent() : (string) $result;
        $content = is_string($content) ? trim($content) : '';

        return '' === $content ? $text : $content;
    }
}
