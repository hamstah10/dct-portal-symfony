<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use App\Entity\Abo;
use App\Entity\AboAuswahlPreisstaffel;
use App\Entity\Kunde;
use App\Entity\LexwareInvoice;
use App\Service\Lexware\LexwareApiException;
use App\Service\Lexware\LexwareService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Email;

/**
 * Erstellt beim Buchen im Buchungsportal eine Rechnung in Lexoffice,
 * speichert das PDF außerhalb von public/ und schickt es per E-Mail an den Kunden.
 *
 * Verknüpfung Abo <-> Rechnung über eine Markierung in Abo::notizen:
 * [lexoffice:<invoiceId>:<emailStatus>]
 */
final class PortalInvoiceService
{
    public const TAX_RATE = 19.0;
    private const PDF_DIR = '/var/portal-invoices/tuningfiles_download';
    private const MARKER = '/\[lexoffice:([0-9a-f-]{36}):(sent|failed)\]/';

    public function __construct(
        private readonly LexwareService $lexwareService,
        private readonly EntityManagerInterface $entityManager,
        private readonly PortalMailer $mailer,
        private readonly LoggerInterface $logger,
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * Erstellt Rechnung, PDF und E-Mail. Fehler werden geloggt, die Buchung bleibt bestehen.
     */
    public function createForAbo(Abo $abo): void
    {
        $customer = $abo->getKunde();
        $staffel = $abo->getPreisstaffel();
        if (!$customer instanceof Kunde || !$staffel instanceof AboAuswahlPreisstaffel) {
            return;
        }

        try {
            $contactId = $this->ensureContact($customer);
            $response = $this->lexwareService->invoices()->create($this->payload($customer, $abo, $staffel, $contactId), true);
            $invoiceId = trim((string) ($response['id'] ?? ''));
            if ($invoiceId === '') {
                throw new \RuntimeException('Keine Lexoffice-Rechnungs-ID erhalten.');
            }
            $details = $this->lexwareService->invoices()->get($invoiceId);
            $number = trim((string) ($details['voucherNumber'] ?? ''));
            $pdf = $this->downloadPdf($invoiceId);

            $record = (new LexwareInvoice())
                ->setKunde($customer)
                ->setLexwareInvoiceId($invoiceId)
                ->setVoucherNumber($number !== '' ? $number : null)
                ->setStatus(trim((string) ($details['status'] ?? 'open')) ?: 'open')
                ->setFilePath($pdf !== null ? ltrim(substr($pdf, strlen($this->projectDir)), '/') : null);
            $this->entityManager->persist($record);

            $mailStatus = $this->sendMail($customer, $abo, $number, $pdf);
            $abo->setNotizen(trim((string) $abo->getNotizen() . "\n" . sprintf('Lexoffice-Rechnung %s [lexoffice:%s:%s]', $number, $invoiceId, $mailStatus)));
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            $this->logger->error('TFD-Buchungsportal: Lexoffice-Rechnung fehlgeschlagen.', [
                'abo' => $abo->getId(),
                'kunde' => $customer->getId(),
                'error' => $e->getMessage(),
                'details' => $e instanceof LexwareApiException ? $e->getResponseBody() : null,
            ]);
            $abo->setNotizen(trim((string) $abo->getNotizen() . "\nLexoffice-Rechnung konnte nicht erstellt werden: " . mb_substr($e->getMessage(), 0, 300)));
            $this->entityManager->flush();
        }
    }

    /** @return array{number: string, emailStatus: string, invoiceId: string, paymentStatus: string}|null */
    public function invoiceForAbo(Abo $abo): ?array
    {
        if (!preg_match(self::MARKER, (string) $abo->getNotizen(), $m)) {
            return null;
        }
        $record = $this->entityManager->getRepository(LexwareInvoice::class)->findOneBy(['lexwareInvoiceId' => $m[1]]);

        return [
            'invoiceId' => $m[1],
            'number' => (string) ($record?->getVoucherNumber() ?? ''),
            'emailStatus' => $m[2],
            'paymentStatus' => $record instanceof LexwareInvoice ? $this->paymentStatus($record) : 'unpaid',
        ];
    }

    /**
     * Zahlstatus aus Lexoffice. Offene Rechnungen werden höchstens alle 5 Minuten
     * bei Lexoffice nachgefragt und der Status in der Verwaltung gespeichert.
     */
    private function paymentStatus(LexwareInvoice $record): string
    {
        $map = static fn (string $s): string => match (strtolower($s)) {
            'paid', 'paidoff', 'bezahlt' => 'paid',
            'voided', 'void', 'cancelled', 'canceled', 'storniert' => 'cancelled',
            default => 'unpaid',
        };
        $status = $map($record->getStatus());
        if ($status !== 'unpaid') {
            return $status;
        }

        $item = $this->cache->getItem('tfdl_invoice_status_' . preg_replace('/[^0-9a-f-]/', '', $record->getLexwareInvoiceId()));
        if ($item->isHit()) {
            return (string) $item->get();
        }
        try {
            $remote = strtolower((string) ($this->lexwareService->invoices()->get($record->getLexwareInvoiceId())['voucherStatus'] ?? ''));
            if ($remote !== '' && $remote !== strtolower($record->getStatus())) {
                $record->setStatus($remote);
                $this->entityManager->flush();
            }
            $status = $map($remote !== '' ? $remote : $record->getStatus());
        } catch (\Throwable $e) {
            $this->logger->warning('TFD-Buchungsportal: Rechnungsstatus nicht abrufbar.', ['invoice' => $record->getLexwareInvoiceId(), 'error' => $e->getMessage()]);
        }
        $item->set($status)->expiresAfter(300);
        $this->cache->save($item);

        return $status;
    }

    public function pdfPathForAbo(Abo $abo): ?string
    {
        $invoice = $this->invoiceForAbo($abo);
        if ($invoice === null) {
            return null;
        }
        $path = $this->projectDir . self::PDF_DIR . '/' . $invoice['invoiceId'] . '.pdf';
        if (!is_file($path)) {
            $path = $this->downloadPdf($invoice['invoiceId']);
        }

        return $path !== null && is_file($path) ? $path : null;
    }

    /** @return array<string, mixed> */
    private function payload(Kunde $customer, Abo $abo, AboAuswahlPreisstaffel $staffel, ?string $contactId): array
    {
        $person = trim((string) $customer->getVorname() . ' ' . (string) $customer->getNachname());
        $name = trim((string) $customer->getFirmenname()) ?: $person;
        $street = trim((string) $customer->getStrasse() . ' ' . (string) $customer->getHausnummer());
        $zip = trim((string) $customer->getPlz());
        $city = trim((string) $customer->getStadt());
        if ($street === '' || $zip === '' || $city === '') {
            throw new \RuntimeException('Kundenadresse ist unvollständig (Straße, PLZ, Ort).');
        }

        $address = ['street' => $street, 'zip' => $zip, 'city' => $city, 'countryCode' => $this->countryCode($customer->getLand())];
        if ($name !== '') {
            $address['name'] = $name;
        }
        if ($contactId !== null) {
            $address['contactId'] = $contactId;
        }

        $months = max(1, $staffel->getLaufzeitMonate());
        $title = (string) $staffel->getAboAuswahl()?->getName();
        $period = sprintf('%s bis %s', $abo->getStartDatum()?->format('d.m.Y'), $abo->getEndDatum()?->format('d.m.Y'));
        $yearly = $abo->getZahlweise() === 'jaehrlich' && (float) $staffel->getPreisJaehrlich() > 0;
        $rabatt = $staffel->getRabatt();
        $billedMonths = $rabatt !== null && $rabatt['art'] === 'monate' ? $months - (int) $rabatt['wert'] : $months;
        $note = $yearly ? ', jährliche Zahlung' : '';
        if ($rabatt !== null && $rabatt['art'] === 'monate') {
            $note .= sprintf(', davon %d %s gratis', $rabatt['wert'], (int) $rabatt['wert'] === 1 ? 'Monat' : 'Monate');
        }
        $main = $this->line(sprintf('%s – Laufzeit %d Monate (%s)%s', $title, $months, $period, $note), (float) $billedMonths, 'Monat', (float) ($yearly ? $staffel->getPreisJaehrlich() : $staffel->getPreisMonatlich()));
        if ($rabatt !== null && $rabatt['art'] === 'prozent') {
            $main['discountPercentage'] = round($rabatt['wert'], 2);
        }
        $lineItems = [$main];
        if ((float) $staffel->getPreisEinrichtung() > 0) {
            $lineItems[] = $this->line(sprintf('%s – Einrichtung', $title), 1.0, 'Pauschal', (float) $staffel->getPreisEinrichtung());
        }

        return [
            'archived' => false,
            'voucherDate' => (new \DateTimeImmutable('today'))->format('Y-m-d\\T00:00:00.000P'),
            'address' => $address,
            'lineItems' => $lineItems,
            'totalPrice' => ['currency' => 'EUR'],
            'taxConditions' => ['taxType' => 'net'],
            'shippingConditions' => ['shippingType' => 'serviceperiod', 'shippingDate' => $abo->getStartDatum()?->format('Y-m-d\\T00:00:00.000P'), 'shippingEndDate' => $abo->getEndDatum()?->format('Y-m-d\\T00:00:00.000P')],
            'paymentConditions' => ['paymentTermLabel' => 'Zahlbar innerhalb von 14 Tagen ohne Abzug.', 'paymentTermDuration' => 14],
            'title' => 'Rechnung',
            'introduction' => 'Vielen Dank für deine Buchung im TuningFiles Kundenportal.',
            'remark' => 'Die Freischaltung erfolgt nach Prüfung der Buchung.',
        ];
    }

    /** @return array<string, mixed> */
    private function line(string $name, float $quantity, string $unit, float $net): array
    {
        return [
            'type' => 'custom',
            'name' => $name,
            'quantity' => $quantity,
            'unitName' => $unit,
            'unitPrice' => ['currency' => 'EUR', 'netAmount' => round($net, 4), 'taxRatePercentage' => self::TAX_RATE],
        ];
    }

    private function downloadPdf(string $invoiceId): ?string
    {
        try {
            try {
                $file = $this->lexwareService->invoices()->downloadFile($invoiceId);
            } catch (LexwareApiException $e) {
                if ($e->getStatusCode() !== 406) {
                    throw $e;
                }
                $this->lexwareService->invoices()->renderDocument($invoiceId);
                $file = $this->lexwareService->invoices()->downloadFile($invoiceId);
            }
            $content = (string) ($file['content'] ?? '');
            if (!str_starts_with($content, '%PDF')) {
                return null;
            }
            $dir = $this->projectDir . self::PDF_DIR;
            if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
                throw new \RuntimeException('PDF-Verzeichnis konnte nicht angelegt werden.');
            }
            $path = $dir . '/' . $invoiceId . '.pdf';
            file_put_contents($path, $content);

            return $path;
        } catch (\Throwable $e) {
            $this->logger->warning('TFD-Buchungsportal: Rechnungs-PDF nicht geladen.', ['invoiceId' => $invoiceId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function sendMail(Kunde $customer, Abo $abo, string $number, ?string $pdf): string
    {
        if ($pdf === null) {
            return 'failed';
        }
        $name = trim((string) $customer->getVorname() . ' ' . (string) $customer->getNachname()) ?: (trim((string) $customer->getFirmenname()) ?: 'Kunde');
        $paket = (string) $abo->getAboAuswahl()?->getName();
        try {
            $this->mailer->send((new Email())
                ->to((string) $customer->getEmail())
                ->subject(sprintf('Deine Rechnung %s – %s', $number, $paket))
                ->text(sprintf("Hallo %s,\n\nvielen Dank für deine Buchung von „%s“. Im Anhang findest du die Rechnung %s.\n\nSobald die Buchung geprüft ist, schalten wir deinen Zugang frei und du bekommst eine weitere E-Mail.\n\nTuningFiles-Download.com", $name, $paket, $number))
                ->attachFromPath($pdf, sprintf('Rechnung-%s.pdf', preg_replace('/[^A-Za-z0-9_-]/', '_', $number ?: 'TFD')), 'application/pdf'));

            return 'sent';
        } catch (\Throwable $e) {
            $this->logger->error('TFD-Buchungsportal: Rechnungs-Mail fehlgeschlagen.', ['abo' => $abo->getId(), 'error' => $e->getMessage()]);

            return 'failed';
        }
    }

    private function ensureContact(Kunde $customer): ?string
    {
        $existing = trim((string) $customer->getLexwareContactId());
        if ($existing !== '') {
            try {
                $this->lexwareService->contacts()->get($existing);

                return $existing;
            } catch (LexwareApiException $e) {
                if (!in_array($e->getStatusCode(), [404, 406], true)) {
                    throw $e;
                }
            }
        }

        $email = trim((string) $customer->getEmail());
        if ($email !== '') {
            $list = $this->lexwareService->contacts()->list(['customer' => 'true', 'email' => $email]);
            $content = $list['content'] ?? $list['items'] ?? $list['data'] ?? [];
            $id = is_array($content) && $content !== [] ? trim((string) ($content[0]['id'] ?? '')) : '';
            if ($id !== '') {
                $customer->setLexwareContactId($id);

                return $id;
            }
        }

        $company = trim((string) $customer->getFirmenname());
        $payload = ['version' => 0, 'roles' => ['customer' => new \stdClass()]];
        if ($company !== '') {
            $payload['company'] = ['name' => $company];
        } else {
            $first = trim((string) $customer->getVorname());
            $last = trim((string) $customer->getNachname());
            if ($first === '' && $last === '') {
                throw new \RuntimeException('Kunde hat keinen Namen für Lexoffice.');
            }
            $payload['person'] = ['firstName' => $first, 'lastName' => $last !== '' ? $last : $first];
        }
        if ($email !== '') {
            $payload['emailAddresses'] = ['business' => [$email]];
        }
        $street = trim((string) $customer->getStrasse() . ' ' . (string) $customer->getHausnummer());
        if ($street !== '' && trim((string) $customer->getPlz()) !== '' && trim((string) $customer->getStadt()) !== '') {
            $payload['addresses'] = ['billing' => [['street' => $street, 'zip' => trim((string) $customer->getPlz()), 'city' => trim((string) $customer->getStadt()), 'countryCode' => $this->countryCode($customer->getLand())]]];
        }
        $id = trim((string) ($this->lexwareService->contacts()->create($payload)['id'] ?? ''));
        if ($id === '') {
            throw new \RuntimeException('Lexoffice-Kontakt konnte nicht angelegt werden.');
        }
        $customer->setLexwareContactId($id);

        return $id;
    }

    private function countryCode(?string $country): string
    {
        $c = mb_strtolower(trim((string) $country));

        return match (true) {
            $c === '' || str_contains($c, 'deutsch') => 'DE',
            strlen($c) === 2 => strtoupper($c),
            str_contains($c, 'österreich') || str_contains($c, 'austria') => 'AT',
            str_contains($c, 'schweiz') || str_contains($c, 'switzerland') => 'CH',
            str_contains($c, 'niederlande') || str_contains($c, 'netherlands') => 'NL',
            default => 'DE',
        };
    }
}
