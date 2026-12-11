<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use App\Entity\Kunde;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalCustomerUser;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalUserProvider;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

/**
 * Verschickt den einmaligen Anmeldelink. Antwortet nach außen immer gleich,
 * egal ob die Adresse einem TFD-Kunden gehört.
 */
final class LoginLinkMailer
{
    private const MAX_PER_EMAIL = 3;
    private const MAX_PER_IP = 10;
    private const WINDOW_SECONDS = 900;

    public function __construct(
        private readonly TuningfilesDownloadPortalUserProvider $userProvider,
        private readonly LoginLinkHandlerInterface $loginLinkHandler,
        private readonly MailerInterface $mailer,
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface $logger,
        #[Autowire('%portal.mailer_from%')]
        private readonly string $fromAddress,
    ) {
    }

    /**
     * @return bool false, wenn das Anfragelimit erreicht ist
     */
    public function request(string $email, Request $request): bool
    {
        $email = mb_strtolower(trim($email));
        if (!$this->hit('ip_' . hash('sha256', (string) $request->getClientIp()), self::MAX_PER_IP)) {
            return false;
        }
        if ($email !== '' && !$this->hit('mail_' . hash('sha256', $email), self::MAX_PER_EMAIL)) {
            return false;
        }

        $customer = $this->userProvider->findCustomer($email);
        if (!$customer instanceof Kunde) {
            return true;
        }

        $link = $this->loginLinkHandler->createLoginLink(new TuningfilesDownloadPortalCustomerUser($customer), $request)->getUrl();

        try {
            $this->mailer->send((new Email())
                ->from(new Address($this->fromAddress, 'TuningFiles-Download.com'))
                ->to((string) $customer->getEmail())
                ->subject('Dein Anmeldelink für das TuningFiles Kundenportal')
                ->text($this->text($customer, $link))
                ->html($this->html($customer, $link)));
        } catch (\Throwable $e) {
            $this->logger->error('TFD-Buchungsportal: Anmeldelink konnte nicht versendet werden.', ['kunde' => $customer->getId(), 'error' => $e->getMessage()]);
        }

        return true;
    }

    private function hit(string $key, int $max): bool
    {
        $item = $this->cache->getItem('tfdl_login_' . $key);
        $count = $item->isHit() ? (int) $item->get() : 0;
        if ($count >= $max) {
            return false;
        }
        $item->set($count + 1);
        if (!$item->isHit()) {
            $item->expiresAfter(self::WINDOW_SECONDS);
        }
        $this->cache->save($item);

        return true;
    }

    private function name(Kunde $customer): string
    {
        $name = trim((string) $customer->getVorname() . ' ' . (string) $customer->getNachname());

        return $name !== '' ? $name : (trim((string) $customer->getFirmenname()) ?: 'Kunde');
    }

    private function text(Kunde $customer, string $link): string
    {
        return sprintf("Hallo %s,\n\nmit diesem Link meldest du dich im TuningFiles Kundenportal an:\n\n%s\n\nDer Link ist 15 Minuten gültig und funktioniert nur einmal.\n\nFalls du keine Anmeldung angefordert hast, kannst du diese E-Mail ignorieren.\n\nTuningFiles-Download.com", $this->name($customer), $link);
    }

    private function html(Kunde $customer, string $link): string
    {
        $l = htmlspecialchars($link, ENT_QUOTES);

        return sprintf('<p>Hallo %s,</p><p>mit diesem Link meldest du dich im TuningFiles Kundenportal an:</p><p><a href="%s">Jetzt anmelden</a></p><p>Der Link ist 15 Minuten gültig und funktioniert nur einmal.</p><p>Falls du keine Anmeldung angefordert hast, kannst du diese E-Mail ignorieren.</p><p>TuningFiles-Download.com</p>', htmlspecialchars($this->name($customer), ENT_QUOTES), $l);
    }
}
