<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Controller;

use App\Entity\Kunde;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalAccessChecker;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalCustomerUser;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalUserProvider;
use App\Portals\TuningfilesDownload\Service\PortalAboService;
use App\Portals\TuningfilesDownload\Service\PortalWidgetService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Passwort und Website-Widget im Buchungsportal.
 * Das Passwort ist dasselbe wie für /kunden-widget auf portal.dct-files.de.
 */
#[Route('/api/portal')]
final class PortalWidgetController extends AbstractController
{
    private const CSRF_ID = 'tfdl_portal';
    private const MIN_PASSWORD = 10;

    public function __construct(
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    #[Route('/passwort-anmeldung', name: 'tfdl_api_password_login', methods: ['POST'])]
    public function passwordLogin(Request $request, TuningfilesDownloadPortalUserProvider $provider, TuningfilesDownloadPortalAccessChecker $checker, Security $security): JsonResponse
    {
        if (!$this->isSameOriginJson($request)) {
            return $this->private(['error' => 'Ungültige Anfrage.'], 400);
        }
        $data = json_decode($request->getContent(), true);
        $email = is_array($data) && is_string($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : '';
        $password = is_array($data) && is_string($data['password'] ?? null) ? $data['password'] : '';

        if (!$this->hit('ip_' . hash('sha256', (string) $request->getClientIp()), 20) || ($email !== '' && !$this->hit('mail_' . hash('sha256', $email), 8))) {
            return $this->private(['error' => 'Zu viele Versuche. Bitte warte 15 Minuten.'], 429);
        }

        $customer = $email !== '' ? $provider->findCustomer($email) : null;
        $user = $customer instanceof Kunde ? new TuningfilesDownloadPortalCustomerUser($customer) : null;
        if ($user === null || $password === '' || (string) $customer->getPasswort() === '' || !$this->hasher->isPasswordValid($user, $password) || !$checker->canAccess($customer)) {
            return $this->private(['error' => 'E-Mail-Adresse oder Passwort ist falsch.'], 401);
        }

        $customer->setLastLoginAt(new \DateTimeImmutable());
        $this->entityManager->flush();
        $security->login($user, 'login_link', 'tuningfiles_download_portal');

        return $this->private(['authenticated' => true]);
    }

    #[Route('/passwort', name: 'tfdl_api_password_set', methods: ['POST'])]
    public function setPassword(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof TuningfilesDownloadPortalCustomerUser) {
            return $this->private(['authenticated' => false], 401);
        }
        if (($error = $this->checkWrite($request)) !== null) {
            return $error;
        }
        $data = json_decode($request->getContent(), true);
        $password = is_array($data) && is_string($data['password'] ?? null) ? $data['password'] : '';
        if (mb_strlen($password) < self::MIN_PASSWORD || mb_strlen($password) > 4096) {
            return $this->private(['error' => 'Das Passwort muss mindestens ' . self::MIN_PASSWORD . ' Zeichen lang sein.'], 422);
        }

        $customer = $user->getCustomer();
        $customer->setPasswort($this->hasher->hashPassword($user, $password));
        $customer->setPasswordChangedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->private(['hasPassword' => true]);
    }

    #[Route('/widgets', name: 'tfdl_api_widgets', methods: ['GET'])]
    public function widgets(PortalAboService $aboService, PortalWidgetService $widgetService): JsonResponse
    {
        if (($error = $this->guard()) !== null) {
            return $error;
        }
        $abos = $aboService->activeAbos($this->customer());
        if ($abos === []) {
            return $this->private(['error' => 'Für das Widget ist ein aktives Paket nötig.'], 403);
        }

        return $this->private(['widgets' => $widgetService->listForAbos($abos)]);
    }

    #[Route('/widgets/{id}', name: 'tfdl_api_widget', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function widget(int $id, PortalAboService $aboService, PortalWidgetService $widgetService): JsonResponse
    {
        if (($error = $this->guard()) !== null) {
            return $error;
        }
        $widget = $widgetService->forConfiguration($aboService->activeAbos($this->customer()), $id);
        if ($widget === null) {
            return $this->private(['error' => 'Widget nicht gefunden.'], 404);
        }

        return $this->private($widgetService->payload($widget));
    }

    #[Route('/widgets/{id}', name: 'tfdl_api_widget_save', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function saveWidget(int $id, Request $request, PortalAboService $aboService, PortalWidgetService $widgetService): JsonResponse
    {
        if (($error = $this->guard()) !== null || ($error = $this->checkWrite($request)) !== null) {
            return $error;
        }
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || !is_array($data['values'] ?? null)) {
            return $this->private(['error' => 'Ungültige Anfrage.'], 400);
        }
        $widget = $widgetService->forConfiguration($aboService->activeAbos($this->customer()), $id);
        if ($widget === null) {
            return $this->private(['error' => 'Widget nicht gefunden.'], 404);
        }
        $errors = $widgetService->update($widget, $data['values']);
        if ($errors !== []) {
            return $this->private(['error' => 'Bitte prüfe die markierten Felder.', 'fields' => $errors], 422);
        }

        return $this->private($widgetService->payload($widget));
    }

    /** Angemeldet und Passwort vergeben. */
    private function guard(): ?JsonResponse
    {
        $customer = $this->customer();
        if (!$customer instanceof Kunde) {
            return $this->private(['authenticated' => false], 401);
        }
        if ((string) $customer->getPasswort() === '') {
            return $this->private(['error' => 'Bitte vergib zuerst ein Passwort.', 'passwordRequired' => true], 428);
        }

        return null;
    }

    private function checkWrite(Request $request): ?JsonResponse
    {
        if (!$this->isSameOriginJson($request)) {
            return $this->private(['error' => 'Ungültige Anfrage.'], 400);
        }
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token')))) {
            return $this->private(['error' => 'Sitzung abgelaufen. Bitte lade die Seite neu.'], 403);
        }

        return null;
    }

    private function customer(): ?Kunde
    {
        $user = $this->getUser();

        return $user instanceof TuningfilesDownloadPortalCustomerUser ? $user->getCustomer() : null;
    }

    private function hit(string $key, int $max): bool
    {
        $item = $this->cache->getItem('tfdl_pwlogin_' . $key);
        $count = $item->isHit() ? (int) $item->get() : 0;
        if ($count >= $max) {
            return false;
        }
        $item->set($count + 1);
        if (!$item->isHit()) {
            $item->expiresAfter(900);
        }
        $this->cache->save($item);

        return true;
    }

    private function isSameOriginJson(Request $request): bool
    {
        if (!str_contains((string) $request->headers->get('Content-Type'), 'application/json')) {
            return false;
        }
        $origin = $request->headers->get('Origin');

        return $origin === null || $origin === $request->getSchemeAndHttpHost();
    }

    /** @param array<mixed> $data */
    private function private(array $data, int $status = 200): JsonResponse
    {
        $response = new JsonResponse($data, $status);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
