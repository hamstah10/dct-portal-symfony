<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use App\Entity\Abo;
use App\Entity\AboAuswahl;
use App\Entity\AboAuswahlPreisstaffel;
use App\Entity\Kunde;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Pakete, Zugang und Buchungen des Buchungsportals auf Basis der Abos
 * (AboAuswahl + Preisstaffel) aus der Verwaltung.
 *
 * Ablauf: Kunde bucht im Portal -> neues Abo mit Status "angefragt".
 * Die Verwaltung setzt das Abo auf "aktiv" (= Rechnung bestätigt). Danach konfiguriert
 * der Kunde sein Website-Widget im Portal (Seite /widget).
 */
final class PortalAboService
{
    public const STATUS_REQUESTED = 'angefragt';
    public const STATUS_ACTIVE = 'aktiv';
    private const PACKAGE_PREFIX = 'staffel-';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PortalInvoiceService $invoiceService,
        private readonly PortalWidgetService $widgetService,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function packages(Kunde $customer): array
    {
        $rows = [];
        foreach ($this->entityManager->getRepository(AboAuswahl::class)->findBy(['aktiv' => true], ['id' => 'ASC']) as $auswahl) {
            $staffeln = $auswahl->getPreisstaffeln()->toArray();
            usort($staffeln, static fn (AboAuswahlPreisstaffel $a, AboAuswahlPreisstaffel $b) => $a->getLaufzeitMonate() <=> $b->getLaufzeitMonate());
            foreach ($staffeln as $staffel) {
                $features = [];
                if ($staffel->getPreisEinrichtung() !== null && (float) $staffel->getPreisEinrichtung() > 0) {
                    $features[] = 'Einrichtung einmalig ' . $this->money($staffel->getPreisEinrichtung());
                }
                $yearly = (float) $staffel->getPreisJaehrlich() > 0;
                $base = $yearly ? (float) $staffel->getPreisJaehrlich() : (float) $staffel->getPreisMonatlich();
                if ($yearly) {
                    $features[] = 'Jährliche Zahlung';
                }
                $rabatt = $staffel->getRabatt();
                if ($rabatt !== null) {
                    $features[] = $this->discountLabel($rabatt);
                }
                $features[] = 'Gesamt ' . $this->money($this->totalPrice($staffel, $yearly)) . ' für ' . $this->months($staffel->getLaufzeitMonate());

                $rows[] = [
                    'id' => self::PACKAGE_PREFIX . $staffel->getId(),
                    'groupId' => $auswahl->getId(),
                    'months' => $staffel->getLaufzeitMonate(),
                    'monthly' => $base,
                    'yearly' => null,
                    'billing' => $yearly ? 'yearly' : 'monthly',
                    'setup' => (float) $staffel->getPreisEinrichtung(),
                    'discount' => $rabatt === null ? null : ['type' => $rabatt['art'] === 'prozent' ? 'percent' : 'months', 'value' => $rabatt['wert'], 'label' => $this->discountLabel($rabatt)],
                    'monthlyAfterDiscount' => $rabatt !== null && $rabatt['art'] === 'prozent' ? round($base * (1 - $rabatt['wert'] / 100), 2) : $base,
                    'total' => (float) $this->totalPrice($staffel, $yearly),
                    'title' => (string) $auswahl->getName(),
                    'description' => $this->plain($auswahl->getBeschreibung()),
                    'priceLabel' => $this->money(number_format($rabatt !== null && $rabatt['art'] === 'prozent' ? $base * (1 - $rabatt['wert'] / 100) : $base, 2, '.', '')) . ' / Monat' . ($yearly ? ', jährliche Zahlung' : ''),
                    'durationLabel' => $this->months($staffel->getLaufzeitMonate()) . ' Laufzeit',
                    'features' => $features,
                    'bookable' => true,
                ];
            }
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public function access(Kunde $customer): array
    {
        $now = new \DateTimeImmutable();
        $active = null;
        $pending = false;
        $expired = false;
        foreach ($this->abos($customer) as $abo) {
            if ($abo->getStatus() === self::STATUS_ACTIVE && ($abo->getEndDatum() === null || $abo->getEndDatum() > $now)) {
                if ($active === null || ($active->getEndDatum() !== null && ($abo->getEndDatum() === null || $abo->getEndDatum() > $active->getEndDatum()))) {
                    $active = $abo;
                }
            } elseif ($abo->getStatus() === self::STATUS_REQUESTED) {
                $pending = true;
            } else {
                $expired = true;
            }
        }

        if ($active instanceof Abo) {
            return [
                'status' => 'active',
                'validUntil' => $active->getEndDatum()?->format(\DATE_ATOM),
                'invoiceApproval' => 'confirmed',
                // "Paket konfigurieren" führt auf die Widget-Seite im Portal.
                'configuration' => ['status' => 'ready', 'url' => '/widget', 'emailStatus' => null],
            ];
        }

        return [
            'status' => $pending ? 'pending' : ($expired ? 'expired' : 'inactive'),
            'validUntil' => null,
            'invoiceApproval' => 'pending',
            'configuration' => null,
        ];
    }

    /** @return list<Abo> aktive Abos (bestätigt, nicht abgelaufen), älteste zuerst */
    public function activeAbos(Kunde $customer): array
    {
        $now = new \DateTimeImmutable();
        $abos = array_values(array_filter($this->abos($customer), static fn (Abo $abo) => $abo->getStatus() === self::STATUS_ACTIVE && ($abo->getEndDatum() === null || $abo->getEndDatum() > $now)));
        usort($abos, static fn (Abo $a, Abo $b) => $a->getId() <=> $b->getId());

        return $abos;
    }

    public function hasActiveAccess(Kunde $customer): bool
    {
        return $this->access($customer)['status'] === 'active';
    }

    /** @return list<array<string, mixed>> */
    public function bookings(Kunde $customer): array
    {
        $abos = $this->abos($customer);
        usort($abos, static fn (Abo $a, Abo $b) => $b->getCreatedAt() <=> $a->getCreatedAt());

        return array_map(fn (Abo $abo) => $this->booking($abo), $abos);
    }

    /**
     * @return array{0: int, 1: array<string, mixed>|string} HTTP-Status und Buchung oder Fehlermeldung
     */
    public function book(Kunde $customer, string $packageId, string $billing = 'monthly'): array
    {
        if (!str_starts_with($packageId, self::PACKAGE_PREFIX) || !ctype_digit(substr($packageId, strlen(self::PACKAGE_PREFIX)))) {
            return [422, 'Unbekanntes Paket.'];
        }
        $staffel = $this->entityManager->getRepository(AboAuswahlPreisstaffel::class)->find((int) substr($packageId, strlen(self::PACKAGE_PREFIX)));
        if (!$staffel instanceof AboAuswahlPreisstaffel || !$staffel->getAboAuswahl()?->isAktiv()) {
            return [422, 'Dieses Paket kann nicht gebucht werden.'];
        }
        // Zurzeit gibt es nur jährliche Zahlung: ist ein Jahrespreis gepflegt, gilt immer er.
        $yearly = (float) $staffel->getPreisJaehrlich() > 0;
        $start = new \DateTimeImmutable();
        $abo = (new Abo())
            ->setKunde($customer)
            ->setPreisstaffel($staffel)
            ->setLeistungen((string) $staffel->getAboAuswahl()->getName() . ' (' . $this->months($staffel->getLaufzeitMonate()) . ')')
            ->setStatus(self::STATUS_REQUESTED)
            ->setZahlweise($yearly ? 'jaehrlich' : 'monatlich')
            ->setPreis($this->totalPrice($staffel, $yearly))
            ->setStartDatum($start)
            ->setEndDatum($start->modify('+' . max(1, $staffel->getLaufzeitMonate()) . ' months'))
            ->setNotizen('Gebucht über buchung.tuningfiles-download.com am ' . $start->format('d.m.Y H:i') . '. Auf Rechnung, Status nach Rechnungsfreigabe auf "aktiv" setzen.');

        $this->entityManager->persist($abo);
        $this->entityManager->flush();

        $this->invoiceService->createForAbo($abo);
        $this->widgetService->ensureForAbo($abo);

        return [201, $this->booking($abo)];
    }

    public function findAboForCustomer(Kunde $customer, int $aboId): ?Abo
    {
        foreach ($this->abos($customer) as $abo) {
            if ($abo->getId() === $aboId) {
                return $abo;
            }
        }

        return null;
    }

    public function findBookingForCustomer(Kunde $customer, int $aboId): ?array
    {
        foreach ($this->abos($customer) as $abo) {
            if ($abo->getId() === $aboId) {
                return $this->booking($abo);
            }
        }

        return null;
    }

    /** @return list<Abo> */
    private function abos(Kunde $customer): array
    {
        return array_values(array_filter(
            $this->entityManager->getRepository(Abo::class)->findBy(['kunde' => $customer]),
            static fn (Abo $abo) => $abo->getAboAuswahl() !== null,
        ));
    }

    private function isOpen(Abo $abo): bool
    {
        if ($abo->getStatus() === self::STATUS_REQUESTED) {
            return true;
        }

        return $abo->getStatus() === self::STATUS_ACTIVE && ($abo->getEndDatum() === null || $abo->getEndDatum() > new \DateTimeImmutable());
    }

    /** @return array<string, mixed> */
    private function booking(Abo $abo): array
    {
        $staffel = $abo->getPreisstaffel();
        $invoice = $this->invoiceService->invoiceForAbo($abo);
        $status = match (true) {
            $abo->getStatus() === self::STATUS_REQUESTED => 'pending',
            $this->isOpen($abo) => 'active',
            default => 'expired',
        };

        return [
            'id' => 'abo-' . $abo->getId(),
            'status' => $status,
            'packageTitle' => (string) $abo->getAboAuswahl()?->getName(),
            'priceLabel' => $staffel ? $this->money($abo->getZahlweise() === 'jaehrlich' && (float) $staffel->getPreisJaehrlich() > 0 ? $staffel->getPreisJaehrlich() : $staffel->getPreisMonatlich()) . ' / Monat' . ($abo->getZahlweise() === 'jaehrlich' ? ' (jährliche Zahlung)' : '') : $this->money($abo->getPreis()),
            'durationLabel' => $staffel ? $this->months($staffel->getLaufzeitMonate()) . ' Laufzeit' : '',
            'createdAt' => $abo->getCreatedAt()?->format(\DATE_ATOM),
            'validFrom' => $abo->getStartDatum()?->format(\DATE_ATOM),
            'validUntil' => $abo->getEndDatum()?->format(\DATE_ATOM),
            'widgetId' => $status === 'active' ? $this->widgetService->linkedWidgetId($abo) : null,
            'paymentStatus' => $invoice['paymentStatus'] ?? null,
            'invoice' => $invoice === null ? null : [
                'number' => $invoice['number'],
                'pdfUrl' => '/api/portal/rechnungen/abo-' . $abo->getId() . '/pdf',
                'emailStatus' => $invoice['emailStatus'],
            ],
        ];
    }

    private function totalPrice(AboAuswahlPreisstaffel $staffel, bool $yearly = false): string
    {
        $monthly = $yearly && (float) $staffel->getPreisJaehrlich() > 0 ? (float) $staffel->getPreisJaehrlich() : (float) $staffel->getPreisMonatlich();
        $months = max(1, $staffel->getLaufzeitMonate());
        $rabatt = $staffel->getRabatt();
        if ($rabatt !== null && $rabatt['art'] === 'prozent') {
            $monthly = round($monthly * (1 - $rabatt['wert'] / 100), 2);
        } elseif ($rabatt !== null) {
            $months -= (int) $rabatt['wert'];
        }
        $total = $monthly * $months + (float) $staffel->getPreisEinrichtung();

        return number_format($total, 2, '.', '');
    }

    private function discountLabel(array $rabatt): string
    {
        if ($rabatt['art'] === 'prozent') {
            return sprintf('%s %% Rabatt auf den Monatspreis', rtrim(rtrim(number_format($rabatt['wert'], 2, ',', ''), '0'), ','));
        }

        return sprintf('%d %s gratis', $rabatt['wert'], (int) $rabatt['wert'] === 1 ? 'Monat' : 'Monate');
    }

    private function money(?string $value): string
    {
        return number_format((float) $value, 2, ',', '.') . ' €';
    }

    private function months(int $months): string
    {
        return $months === 1 ? '1 Monat' : $months . ' Monate';
    }

    /**
     * Paket-Details für die Detailseite (Daten aus Finanzen -> Abo -> Erstellen).
     * Die Beschreibung kommt als Textblöcke, nie als HTML, damit nichts ungeprüft ins Portal gelangt.
     *
     * @return list<array<string, mixed>>
     */
    public function packageGroups(): array
    {
        $groups = [];
        foreach ($this->entityManager->getRepository(AboAuswahl::class)->findBy(['aktiv' => true], ['id' => 'ASC']) as $auswahl) {
            $software = [];
            foreach ($auswahl->getSoftware() as $item) {
                $software[] = [
                    'name' => trim((string) $item->getName() . ' ' . (string) $item->getVersion()),
                    'description' => mb_strimwidth($this->plain($item->getBeschreibung()), 0, 400, ' …'),
                ];
            }
            $groups[] = [
                'id' => $auswahl->getId(),
                'title' => (string) $auswahl->getName(),
                'type' => $auswahl->getArt() === 'trial' ? 'Testpaket' : 'Paket',
                'summary' => mb_strimwidth($this->plain($auswahl->getBeschreibung()), 0, 180, ' …'),
                'blocks' => $this->blocks($auswahl->getBeschreibung()),
                'software' => $software,
                'category' => $auswahl->getKategorie() === null ? null : [
                    'id' => $auswahl->getKategorie()->getId(),
                    'name' => (string) $auswahl->getKategorie()->getName(),
                    'sort' => $auswahl->getKategorie()->getSortierung(),
                ],
            ];
        }

        return $groups;
    }

    /** @return list<array{type: string, text: string}> */
    private function blocks(?string $html): array
    {
        $html = trim((string) $html);
        if ($html === '') {
            return [];
        }
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', \LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $blocks = [];
        $walk = function (\DOMNode $node) use (&$walk, &$blocks): void {
            foreach ($node->childNodes as $child) {
                if (!$child instanceof \DOMElement) {
                    $text = trim((string) preg_replace('/\s+/u', ' ', $child->textContent));
                    if ($text !== '' && $node->nodeName === 'div') {
                        $blocks[] = ['type' => 'p', 'text' => $text];
                    }
                    continue;
                }
                $name = strtolower($child->nodeName);
                $text = trim((string) preg_replace('/\s+/u', ' ', $child->textContent));
                if (in_array($name, ['ul', 'ol', 'div', 'section', 'blockquote', 'figure', 'table', 'tbody', 'thead', 'tr'], true)) {
                    $walk($child);
                } elseif ($text === '') {
                    continue;
                } elseif ($name === 'li' || $name === 'td') {
                    $blocks[] = ['type' => 'li', 'text' => $text];
                } elseif (preg_match('/^h[1-6]$/', $name)) {
                    $blocks[] = ['type' => 'h', 'text' => $text];
                } else {
                    $blocks[] = ['type' => 'p', 'text' => $text];
                }
            }
        };
        $root = $doc->getElementsByTagName('div')->item(0);
        if ($root !== null) {
            $walk($root);
        }

        return array_slice($blocks, 0, 80);
    }

    private function plain(?string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['</li>', '<br>', '<br/>', '<br />', '</p>'], ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
