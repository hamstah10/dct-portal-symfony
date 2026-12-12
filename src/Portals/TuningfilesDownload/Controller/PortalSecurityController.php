<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

final class PortalSecurityController extends AbstractController
{
    /** Wird vom login_link-Authenticator der Firewall abgefangen. */
    #[Route('/anmelden/bestaetigen', name: 'tfdl_portal_login_check', methods: ['GET'])]
    public function check(): never
    {
        throw new \LogicException('Wird von der Firewall verarbeitet.');
    }

    /** Wird vom Logout der Firewall abgefangen. */
    #[Route('/abmelden', name: 'tfdl_portal_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Wird von der Firewall verarbeitet.');
    }
}
