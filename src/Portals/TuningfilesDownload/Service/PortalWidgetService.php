<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use App\Entity\Abo;
use App\Entity\WebsiteWidgetConfig;
use App\Repository\WebsiteWidgetConfigRepository;
use App\Service\WebsiteWidgetConfigManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Website-Widget des Kunden (gleiche Daten wie /kunden-widget auf portal.dct-files.de).
 * Wird bei der Buchung inaktiv angelegt und beim ersten Öffnen mit aktivem Abo eingeschaltet.
 */
final class PortalWidgetService
{
    /** Vorschau und Einbettung laufen unter der Buchungs-Domain. */
    private const MARKER = '/\[widget:(\d+)\]/';

    private const DEFAULT_POOL_KEY = 'tfd_voll';

    private const WIDGET_BASE_URL = 'https://buchung.tuningfiles-download.com';

    /** @var array<string, array{0: string, 1?: int}> Feld => [Typ, Maximallänge] */
    private const FIELDS = [
        'active' => ['bool'],
        'title' => ['text', 255],
        'subtitle' => ['text', 255],
        'buttonText' => ['text', 100],
        'successTitle' => ['text', 255],
        'successMessage' => ['textarea', 5000],
        'recipientEmailMode' => ['recipient'],
        'customRecipientEmail' => ['email'],
        'templateVariant' => ['template'],
        'iframeHeight' => ['height'],
        'primaryColor' => ['color'],
        'backgroundColor' => ['color'],
        'textColor' => ['color'],
        'selectBackgroundColor' => ['color'],
        'selectOpenBackgroundColor' => ['color'],
        'typeIconColor' => ['icon'],
        'customCss' => ['textarea', 20000],
        'showPhone' => ['bool'],
        'showEmail' => ['bool'],
        'showFinVin' => ['bool'],
        'showLicensePlate' => ['bool'],
        'showMileage' => ['bool'],
        'phoneRequired' => ['bool'],
        'emailRequired' => ['bool'],
        'privacyRequired' => ['bool'],
        'privacyUrl' => ['url'],
        'privacyTextHtml' => ['textarea', 20000],
        'redirectAfterSubmit' => ['url'],
        'allowedDomains' => ['domain'],
        'sendTrackingEvents' => ['bool'],
        'showPerformanceChart' => ['bool'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WebsiteWidgetConfigRepository $repository,
        private readonly WebsiteWidgetConfigManager $manager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * Jede Buchung (Abo) hat ein eigenes Widget. Die Zuordnung steht als [widget:ID] in den Abo-Notizen.
     * Ein noch keinem Abo zugeordnetes Widget des Kunden wird zuerst verwendet, sonst entsteht ein neues (inaktiv).
     */
    /** Widget, das eigens für dieses Abo angelegt wurde (wird beim Löschen des Abos mit entfernt). */
    public static function createdWidgetId(Abo $abo): ?int
    {
        return preg_match('/\[widget-neu:(\d+)\]/', (string) $abo->getNotizen(), $m) ? (int) $m[1] : null;
    }

    public function ensureForAbo(Abo $abo): WebsiteWidgetConfig
    {
        $customer = $abo->getKunde();
        $widget = $this->linkedWidget($abo);
        if ($widget instanceof WebsiteWidgetConfig) {
            return $this->withDefaultPool($widget);
        }

        $linked = [];
        foreach ($this->entityManager->getRepository(Abo::class)->findBy(['kunde' => $customer]) as $other) {
            if (preg_match(self::MARKER, (string) $other->getNotizen(), $m)) {
                $linked[(int) $m[1]] = true;
            }
        }
        foreach ($this->repository->findBy(['kunde' => $customer], ['id' => 'ASC']) as $candidate) {
            if (!isset($linked[$candidate->getId()])) {
                $widget = $candidate;
                break;
            }
        }

        $created = false;
        if (!$widget instanceof WebsiteWidgetConfig) {
            $created = true;
            $widget = $this->manager->createForCustomer($customer)->setActive(false)
                ->setTemplateVariant(WebsiteWidgetConfig::TEMPLATE_TFD_KACHELN);
            $this->manager->prepareForSave($widget, $this->entityManager, true);
            $this->entityManager->persist($widget);
            $this->entityManager->flush();
        }

        $abo->setNotizen(rtrim((string) $abo->getNotizen()) . "\n[widget:" . $widget->getId() . ']' . ($created ? ' [widget-neu:' . $widget->getId() . ']' : ''));
        $this->entityManager->flush();

        return $this->withDefaultPool($widget);
    }

    /** Ohne Datenbestand liefert die Widget-API 404; Buchungsportal-Widgets nutzen den vollen TFD-Bestand. */
    private function withDefaultPool(WebsiteWidgetConfig $widget): WebsiteWidgetConfig
    {
        if (null === $widget->getVehicleDataPool()) {
            $pool = $this->entityManager->getRepository(\App\Entity\VehicleDataPool::class)->findOneBy(['poolKey' => self::DEFAULT_POOL_KEY]);
            if (null !== $pool) {
                $widget->setVehicleDataPool($pool);
                $this->entityManager->flush();
            }
        }

        return $widget;
    }

    /**
     * @param list<Abo> $activeAbos
     *
     * @return list<array<string, mixed>>
     */
    public function listForAbos(array $activeAbos): array
    {
        return array_map(function (Abo $abo): array {
            $widget = $this->ensureForAbo($abo);

            return [
                'id' => $widget->getId(),
                'title' => (string) $widget->getTitle(),
                'packageTitle' => (string) $abo->getAboAuswahl()?->getName(),
                'validUntil' => $abo->getEndDatum()?->format(\DATE_ATOM),
                'active' => $widget->isActive(),
            ];
        }, $activeAbos);
    }

    /**
     * Widget für die Konfigurationsseite, nur wenn es zu einem der aktiven Abos gehört.
     *
     * @param list<Abo> $activeAbos
     */
    public function forConfiguration(array $activeAbos, int $widgetId): ?WebsiteWidgetConfig
    {
        foreach ($activeAbos as $abo) {
            $widget = $this->ensureForAbo($abo);
            if ($widget->getId() !== $widgetId) {
                continue;
            }
            // Automatisch angelegt und noch nie gespeichert: mit dem aktiven Abo einschalten.
            if (!$widget->isActive() && $widget->getCreatedAt() == $widget->getUpdatedAt()) {
                $widget->setActive(true);
                $this->manager->prepareForSave($widget, $this->entityManager, false);
                $this->entityManager->flush();
            }

            return $widget;
        }

        return null;
    }

    public function linkedWidgetId(Abo $abo): ?int
    {
        return $this->linkedWidget($abo)?->getId();
    }

    private function linkedWidget(Abo $abo): ?WebsiteWidgetConfig
    {
        if (!preg_match(self::MARKER, (string) $abo->getNotizen(), $m)) {
            return null;
        }
        $widget = $this->repository->find((int) $m[1]);

        return $widget instanceof WebsiteWidgetConfig && $widget->getKunde()?->getId() === $abo->getKunde()?->getId() ? $widget : null;
    }

    /** @return array<string, mixed> */
    public function payload(WebsiteWidgetConfig $widget): array
    {
        $values = [];
        foreach (self::FIELDS as $field => [$type]) {
            $getter = ($type === 'bool' ? 'is' : 'get') . ucfirst($field);
            $values[$field] = $widget->{$getter}();
        }
        $values['allowedDomains'] = $this->baseDomain($widget);

        $url = $this->url('app_website_widget_show', $widget);
        $script = $this->url('app_website_widget_embed_js', $widget);

        return [
            'id' => $widget->getId(),
            'values' => $values,
            'choices' => [
                'templateVariant' => $this->pairs(WebsiteWidgetConfig::getTemplateChoices()),
                'recipientEmailMode' => $this->pairs(WebsiteWidgetConfig::getRecipientEmailModeChoices()),
                'typeIconColor' => [['label' => 'Weiß', 'value' => 'white'], ['label' => 'Schwarz', 'value' => 'black']],
            ],
            'customerEmail' => (string) $widget->getKunde()?->getEmail(),
            'previewUrl' => $url,
            'javascriptSnippet' => '<div id="tuningfux-widget"></div>' . "\n" . '<script src="' . htmlspecialchars($script, \ENT_QUOTES) . '"></script>',
            'iframeSnippet' => sprintf('<iframe src="%s" width="100%%" height="%d" frameborder="0" style="border:none;"></iframe>', htmlspecialchars($url, \ENT_QUOTES), $widget->getIframeHeight()),
            'updatedAt' => $widget->getUpdatedAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, string> Fehler je Feld (leer = gespeichert)
     */
    public function update(WebsiteWidgetConfig $widget, array $input): array
    {
        $errors = [];
        $clean = [];
        foreach (self::FIELDS as $field => $spec) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            $result = $this->clean($spec, $input[$field]);
            if (is_array($result)) {
                $errors[$field] = $result[0];
                continue;
            }
            $clean[$field] = $result;
        }

        $mode = $clean['recipientEmailMode'] ?? $widget->getRecipientEmailMode();
        $custom = array_key_exists('customRecipientEmail', $clean) ? $clean['customRecipientEmail'] : $widget->getCustomRecipientEmail();
        if ($mode === WebsiteWidgetConfig::RECIPIENT_EMAIL_CUSTOM && ($custom === null || $custom === '') && !isset($errors['customRecipientEmail'])) {
            $errors['customRecipientEmail'] = 'Bitte eine Empfänger-E-Mail angeben.';
        }
        if (!array_key_exists('allowedDomains', $clean) && !isset($errors['allowedDomains']) && $this->baseDomain($widget) === '') {
            $errors['allowedDomains'] = 'Bitte die Domain deiner Website angeben.';
        }
        if ($errors !== []) {
            return $errors;
        }

        foreach ($clean as $field => $value) {
            $widget->{'set' . ucfirst($field)}($value);
        }
        $this->manager->prepareForSave($widget, $this->entityManager, false);
        $this->entityManager->flush();

        return [];
    }

    /**
     * @param array{0: string, 1?: int} $spec
     *
     * @return mixed|array{0: string} bereinigter Wert oder [Fehlermeldung]
     */
    private function clean(array $spec, mixed $value): mixed
    {
        [$type] = $spec;
        if ($type === 'bool') {
            return is_bool($value) ? $value : ['Ungültiger Wert.'];
        }
        if ($type === 'height') {
            return is_int($value) && $value >= 320 && $value <= 4000 ? $value : ['Bitte eine Höhe zwischen 320 und 4000 Pixel angeben.'];
        }
        if ($value !== null && !is_string($value)) {
            return ['Ungültiger Wert.'];
        }
        $value = trim((string) $value);
        if ($type === 'domain') {
            return $this->cleanDomain($value);
        }

        return match ($type) {
            'text' => mb_strlen($value) > ($spec[1] ?? 255) ? ['Der Text ist zu lang.'] : $value,
            'textarea' => mb_strlen($value) > ($spec[1] ?? 5000) ? ['Der Text ist zu lang.'] : ($value === '' ? null : $value),
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : ['Bitte eine Farbe im Format #rrggbb angeben.'],
            'email' => $value === '' ? null : (filter_var($value, \FILTER_VALIDATE_EMAIL) && mb_strlen($value) <= 255 ? $value : ['Bitte eine gültige E-Mail-Adresse angeben.']),
            'url' => $value === '' ? null : (preg_match('~^https?://[^\s<>"]+$~i', $value) && mb_strlen($value) <= 500 ? $value : ['Bitte eine Adresse mit https:// angeben.']),
            'template' => in_array($value, WebsiteWidgetConfig::getTemplateChoices(), true) ? $value : ['Unbekanntes Layout.'],
            'recipient' => in_array($value, WebsiteWidgetConfig::getRecipientEmailModeChoices(), true) ? $value : ['Ungültige Auswahl.'],
            'icon' => in_array($value, ['white', 'black'], true) ? $value : ['Ungültige Auswahl.'],
            default => ['Ungültiger Wert.'],
        };
    }

    /**
     * Genau eine Domain, Pflicht. Gespeichert wird sie mit und ohne "www.",
     * weil der Widget-Check den Hostnamen exakt vergleicht.
     *
     * @return string|array{0: string}
     */
    private function cleanDomain(string $value): string|array
    {
        if ($value === '') {
            return ['Bitte die Domain deiner Website angeben.'];
        }
        if (preg_match('/[\s,;]/', $value)) {
            return ['Bitte genau eine Domain angeben.'];
        }
        $host = strtolower($value);
        $host = preg_replace('~^[a-z][a-z0-9+.-]*://~', '', $host) ?? '';
        $host = preg_replace('~[/?#].*$~', '', $host) ?? '';
        $host = preg_replace('~:\d+$~', '', $host) ?? '';
        $host = preg_replace('~^www\.~', '', rtrim($host, '.')) ?? '';
        if (strlen($host) > 253 || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) {
            return ['Bitte eine gültige Domain angeben, z. B. meine-website.de.'];
        }

        return $host . "\nwww." . $host;
    }

    private function baseDomain(WebsiteWidgetConfig $widget): string
    {
        $first = $widget->getAllowedDomainPatterns()[0] ?? '';

        return (string) preg_replace('~^www\.~', '', $first);
    }

    /** @param array<string, string> $choices */
    private function pairs(array $choices): array
    {
        return array_map(static fn (string $label, string $value) => ['label' => $label, 'value' => $value], array_keys($choices), array_values($choices));
    }

    private function url(string $route, WebsiteWidgetConfig $widget): string
    {
        return self::WIDGET_BASE_URL . $this->urlGenerator->generate($route, ['embedKey' => $widget->getEmbedKey()]);
    }
}
