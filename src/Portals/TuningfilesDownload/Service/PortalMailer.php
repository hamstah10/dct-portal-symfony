<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use App\Entity\EmailKonto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Eigener Mailversand nur für das Buchungsportal.
 *
 * Absender und SMTP-Zugang kommen aus dem E-Mail-Konto
 * buchung@tuningfiles-download.com (Verwaltung -> E-Mail-Konten).
 * Fallback: Umgebungsvariable TFDL_MAILER_DSN, danach der normale Mailer der App.
 */
final class PortalMailer
{
    public const FROM_ADDRESS = 'buchung@tuningfiles-download.com';
    public const FROM_NAME = 'TuningFiles-Download.com';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $defaultMailer,
        #[Autowire('%env(default::TFDL_MAILER_DSN)%')]
        private readonly ?string $dsn = null,
    ) {
    }

    public function send(Email $email): void
    {
        $account = $this->account();
        $email->from(new Address(self::FROM_ADDRESS, trim((string) $account?->getFromName()) ?: self::FROM_NAME));

        if ($account instanceof EmailKonto) {
            (new Mailer(Transport::fromDsn($this->dsnFromAccount($account))))->send($email);

            return;
        }

        $dsn = trim((string) $this->dsn);
        ($dsn !== '' ? new Mailer(Transport::fromDsn($dsn)) : $this->defaultMailer)->send($email);
    }

    private function account(): ?EmailKonto
    {
        $account = $this->entityManager->getRepository(EmailKonto::class)->findOneBy(['emailAddress' => self::FROM_ADDRESS]);

        return $account instanceof EmailKonto && $account->isActive() && $account->isSendEnabled() && trim($account->getSmtpHost()) !== ''
            ? $account
            : null;
    }

    /** Gleiche Logik wie App\Service\SupportEmailSendService. */
    private function dsnFromAccount(EmailKonto $account): string
    {
        $port = max(1, $account->getSmtpPort());
        $encryption = strtolower(trim($account->getSmtpEncryption()));
        $username = trim((string) ($account->getSmtpUsername() ?: $account->getEmailAddress()));
        $password = trim((string) ($account->getSmtpPassword() ?? ''));
        $credentials = $username !== '' ? rawurlencode($username) . ($password !== '' ? ':' . rawurlencode($password) : '') . '@' : '';

        $implicitTls = $encryption === EmailKonto::ENCRYPTION_SSL
            || ($port === 465 && in_array($encryption, [EmailKonto::ENCRYPTION_TLS, EmailKonto::ENCRYPTION_STARTTLS], true));
        $query = [];
        if ($encryption === EmailKonto::ENCRYPTION_NONE) {
            $query['auto_tls'] = 'false';
        } elseif (!$implicitTls && in_array($encryption, [EmailKonto::ENCRYPTION_TLS, EmailKonto::ENCRYPTION_STARTTLS], true)) {
            $query['encryption'] = 'tls';
            $query['require_tls'] = 'true';
        }

        return sprintf('%s://%s%s:%d%s', $implicitTls ? 'smtps' : 'smtp', $credentials, trim($account->getSmtpHost()), $port, $query !== [] ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
    }
}
