<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Security;

use App\Entity\Kunde;

/**
 * Nur Kunden der Firma Tuningfiles-Download.com (Kürzel TFD) dürfen ins Buchungsportal.
 */
final class TuningfilesDownloadPortalAccessChecker
{
    public const COMPANY_CODE = 'TFD';

    public function canAccess(Kunde $customer): bool
    {
        if ($customer->isGesperrt() || trim((string) $customer->getEmail()) === '') {
            return false;
        }

        return strtoupper(trim((string) $customer->getFirma()?->getKuerzel())) === self::COMPANY_CODE;
    }
}
