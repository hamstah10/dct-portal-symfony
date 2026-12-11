<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use App\Entity\Kunde;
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
        'allowedDomains' => ['textarea', 2000],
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

    /** Legt beim Buchen ein (noch inaktives) Widget an, falls der Kunde keins hat. */
    public function ensureForBooking(Kunde $customer): WebsiteWidgetConfig
    {
        $widget = $this->repository->findLatestForCustomer($customer);
        if ($widget instanceof WebsiteWidgetConfig) {
            return $widget;
        }

        $widget = $this->manager->createForCustomer($customer)->setActive(false);
        $this->manager->prepareForSave($widget, $this->entityManager, true);
        $this->entityManager->persist($widget);
        $this->entityManager->flush();

        return $widget;
    }

    /** Widget für die Konfigurationsseite (nur mit aktivem Abo aufrufen). */
    public function forConfiguration(Kunde $customer): WebsiteWidgetConfig
    {
        $widget = $this->repository->findLatestForCustomer($customer) ?? $this->ensureForBooking($customer);

        // Automatisch angelegt und noch nie gespeichert: mit dem aktiven Abo einschalten.
        if (!$widget->isActive() && $widget->getCreatedAt() == $widget->getUpdatedAt()) {
            $widget->setActive(true);
            $this->manager->prepareForSave($widget, $this->entityManager, false);
            $this->entityManager->flush();
        }

        return $widget;
    }

    /** @return array<string, mixed> */
    public function payload(WebsiteWidgetConfig $widget): array
    {
        $values = [];
        foreach (self::FIELDS as $field => [$type]) {
            $getter = ($type === 'bool' ? 'is' : 'get') . ucfirst($field);
            $values[$field] = $widget->{$getter}();
        }

        $url = $this->url('app_website_widget_show', $widget);
        $script = $this->url('app_website_widget_embed_js', $widget);

        return [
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
