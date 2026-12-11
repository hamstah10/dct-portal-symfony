<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Eigener Mailversand nur für das Buchungsportal.
 *
 * Absender: buchung@tuningfiles-download.com
 * Versand:  SMTP aus der Umgebungsvariable TFDL_MAILER_DSN (in .env.local), z. B.
 *           TFDL_MAILER_DSN=smtp://buchung%40tuningfiles-download.com:PASSWORT@smtp.ionos.de:587
 * Ist die Variable leer, wird der normale Mailer der App benutzt.
 */
final class PortalMailer
{
    public const FROM_ADDRESS = 'buchung@tuningfiles-download.com';
    public const FROM_NAME = 'TuningFiles-Download.com';

    private ?MailerInterface $mailer = null;

    public function __construct(
        private readonly MailerInterface $defaultMailer,
        #[Autowire('%env(default::TFDL_MAILER_DSN)%')]
        private readonly ?string $dsn = null,
    ) {
    }

    public function send(Email $email): void
    {
        $email->from(new Address(self::FROM_ADDRESS, self::FROM_NAME));
        $this->mailer()->send($email);
    }

    private function mailer(): MailerInterface
    {
        if ($this->mailer === null) {
            $dsn = trim((string) $this->dsn);
            $this->mailer = $dsn !== '' ? new Mailer(Transport::fromDsn($dsn)) : $this->defaultMailer;
        }

        return $this->mailer;
    }
}
