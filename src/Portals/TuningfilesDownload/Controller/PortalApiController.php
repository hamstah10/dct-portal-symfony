<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Controller;

use App\Entity\Kunde;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalCustomerUser;
use App\Portals\TuningfilesDownload\Service\LoginLinkMailer;
use App\Portals\TuningfilesDownload\Service\PortalAboService;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use App\Portals\TuningfilesDownload\Service\PortalInvoiceService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * JSON-API für das Buchungsportal (Vertrag siehe Frontend-README).
 */
#[Route('/api/portal')]
final class PortalApiController extends AbstractController
{
    private const CSRF_ID = 'tfdl_portal';

    public function __construct(
        private readonly PortalAboService $aboService,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    #[Route('/session', name: 'tfdl_api_session', methods: ['GET'])]
    public function session(): JsonResponse
    {
        $customer = $this->customer();
        if (!$customer instanceof Kunde) {
            return $this->json401();
        }

        $person = trim((string) $customer->getVorname() . ' ' . (string) $customer->getNachname());
        $company = trim((string) $customer->getFirmenname());
        $street = trim((string) $customer->getStrasse() . ' ' . (string) $customer->getHausnummer());
        $city = trim((string) $customer->getPlz() . ' ' . (string) $customer->getStadt());
        $country = trim((string) $customer->getLand());
        $lines = array_values(array_filter([
            $company !== '' && $person !== '' ? $person : null,
            $street,
            $city,
            $country !== '' && $country !== 'Deutschland' ? $country : null,
        ], static fn ($v) => is_string($v) && $v !== ''));

        return $this->private([
            'authenticated' => true,
            'displayName' => $person !== '' ? $person : ($company !== '' ? $company : (string) $customer->getEmail()),
            'hasPassword' => (string) $customer->getPasswort() !== '',
            'csrfToken' => $this->csrfTokenManager->getToken(self::CSRF_ID)->getValue(),
            'billing' => ['recipient' => $company !== '' ? $company : ($person !== '' ? $person : (string) $customer->getEmail()), 'lines' => $lines],
        ]);
    }

    #[Route('/anmeldelink', name: 'tfdl_api_login_request', methods: ['POST'])]
    public function loginRequest(Request $request, LoginLinkMailer $mailer): JsonResponse
    {
        if (!$this->isSameOriginJson($request)) {
            return $this->private(['error' => 'Ungültige Anfrage.'], 400);
        }
        $payload = json_decode((string) $request->getContent(), true);
        $email = is_array($payload) && is_string($payload['email'] ?? null) ? $payload['email'] : '';

        if (!$mailer->request(mb_substr($email, 0, 254), $request)) {
            return $this->private(['error' => 'Zu viele Anfragen.'], 429);
        }

        return $this->private(['status' => 'accepted'], 202);
    }

    #[Route('/pakete', name: 'tfdl_api_packages', methods: ['GET'])]
    public function packages(): JsonResponse
    {
        $customer = $this->customer();

        return $customer instanceof Kunde ? $this->private(['packages' => $this->aboService->packages($customer), 'groups' => $this->aboService->packageGroups()]) : $this->json401();
    }

    #[Route('/zugang', name: 'tfdl_api_access', methods: ['GET'])]
    public function access(): JsonResponse
    {
        $customer = $this->customer();

        return $customer instanceof Kunde ? $this->private($this->aboService->access($customer)) : $this->json401();
    }

    #[Route('/buchungen', name: 'tfdl_api_bookings', methods: ['GET'])]
    public function bookings(): JsonResponse
    {
        $customer = $this->customer();

        return $customer instanceof Kunde ? $this->private(['bookings' => $this->aboService->bookings($customer)]) : $this->json401();
    }

    #[Route('/buchungen', name: 'tfdl_api_bookings_create', methods: ['POST'])]
    public function book(Request $request, CacheItemPoolInterface $cache): JsonResponse
    {
        $customer = $this->customer();
        if (!$customer instanceof Kunde) {
            return $this->json401();
        }
        if (!$this->isSameOriginJson($request)
            || !$this->csrfTokenManager->isTokenValid(new CsrfToken(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token')))) {
            return $this->private(['error' => 'Ungültige Anfrage.'], 403);
        }

        $key = (string) $request->headers->get('Idempotency-Key');
        if (!preg_match('/^[A-Za-z0-9_-]{8,120}$/', $key)) {
            return $this->private(['error' => 'Idempotency-Key fehlt.'], 400);
        }
        $item = $cache->getItem('tfdl_booking_' . $customer->getId() . '_' . hash('sha256', $key));
        if ($item->isHit() && is_int($item->get())) {
            $previous = $this->aboService->findBookingForCustomer($customer, $item->get());
            if ($previous !== null) {
                return $this->private($previous, 200);
            }
        }

        $payload = json_decode((string) $request->getContent(), true);
        $packageId = is_array($payload) && is_string($payload['packageId'] ?? null) ? $payload['packageId'] : '';
        $billing = is_array($payload) && ($payload['billing'] ?? null) === 'yearly' ? 'yearly' : 'monthly';
        [$status, $result] = $this->aboService->book($customer, $packageId, $billing);
        if (!is_array($result)) {
            return $this->private(['error' => $result], $status);
        }

        $item->set((int) substr((string) $result['id'], 4));
        $item->expiresAfter(86400);
        $cache->save($item);

        return $this->private($result, $status);
    }

    #[Route('/rechnungen/abo-{aboId}/pdf', name: 'tfdl_api_invoice_pdf', requirements: ['aboId' => '\d+'], methods: ['GET'])]
    public function invoicePdf(int $aboId, PortalInvoiceService $invoiceService): Response
    {
        $customer = $this->customer();
        if (!$customer instanceof Kunde) {
            return $this->json401();
        }
        $abo = $this->aboService->findAboForCustomer($customer, $aboId);
        $path = $abo !== null ? $invoiceService->pdfPathForAbo($abo) : null;
        if ($path === null) {
            return $this->private(['error' => 'Rechnung nicht gefunden.'], 404);
        }
        $invoice = $invoiceService->invoiceForAbo($abo);
        $response = new BinaryFileResponse($path);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, sprintf('Rechnung-%s.pdf', preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($invoice['number'] ?? $aboId))));

        return $response;
    }

    private function customer(): ?Kunde
    {
        $user = $this->getUser();

        return $user instanceof TuningfilesDownloadPortalCustomerUser ? $user->getCustomer() : null;
    }

    private function isSameOriginJson(Request $request): bool
    {
        if (!str_contains((string) $request->headers->get('Content-Type'), 'application/json')) {
            return false;
        }
        $origin = $request->headers->get('Origin');

        return $origin === null || $origin === $request->getSchemeAndHttpHost();
    }

    private function json401(): JsonResponse
    {
        return $this->private(['authenticated' => false], 401);
    }

    /** @param array<mixed> $data */
    private function private(array $data, int $status = 200): JsonResponse
    {
        $response = new JsonResponse($data, $status);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
