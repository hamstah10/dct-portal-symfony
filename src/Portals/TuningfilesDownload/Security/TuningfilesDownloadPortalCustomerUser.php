<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Security;

use App\Entity\Kunde;
use App\Portals\Common\Security\PortalCustomerUserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

final class TuningfilesDownloadPortalCustomerUser implements PortalCustomerUserInterface, PasswordAuthenticatedUserInterface
{
    public function __construct(
        private readonly Kunde $customer,
    ) {
    }

    public function getCustomer(): Kunde
    {
        return $this->customer;
    }

    public function getRoles(): array
    {
        return ['ROLE_PORTAL_CUSTOMER'];
    }

    public function eraseCredentials(): void
    {
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->customer->getEmail();
    }

    /**
     * Teil der Login-Link-Signatur: Nach einer Anmeldung ändert sich der Wert,
     * dadurch werden ältere Links ungültig.
     */
    public function getLastLoginTimestamp(): string
    {
        return (string) ($this->customer->getLastLoginAt()?->getTimestamp() ?? 0);
    }

    /** Gleiches Passwort wie für /kunden-widget auf portal.dct-files.de. */
    public function getPassword(): ?string
    {
        return $this->customer->getPasswort();
    }
}
