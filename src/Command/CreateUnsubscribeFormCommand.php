<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\ListmonkConnection;
use App\Entity\ListmonkForm;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsCommand(
    name: 'app:listmonk:create-unsubscribe-form',
    description: 'Creates a Listmonk unsubscribe form'
)]
final class CreateUnsubscribeFormCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $connection = $this->em->getRepository(ListmonkConnection::class)
            ->findOneBy(['active' => true], ['id' => 'ASC']);

        if (!$connection instanceof ListmonkConnection) {
            $io->error('No active Listmonk connection found.');
            return Command::FAILURE;
        }

        $firma = $connection->getFirma();
        $io->info(sprintf('Using company: %s (ID: %d)', $firma?->getName() ?? 'Unknown', $firma?->getId() ?? 0));

        $html = '<div class="listmonk-unsubscribe-form" style="font-family: system-ui, -apple-system, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;"><h2 style="margin-bottom: 20px;">Newsletter abmelden</h2><p style="margin-bottom: 20px;">Geben Sie Ihre E-Mail-Adresse ein, um sich vom Newsletter abzumelden.</p><form class="listmonk-form" style="display: flex; flex-direction: column; gap: 15px;"><label style="display: flex; flex-direction: column; gap: 5px;"><span style="font-weight: 500;">E-Mail-Adresse</span><input type="email" name="email" required placeholder="ihre@email.de" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 16px;"></label><button type="submit" data-action="unsubscribe" style="padding: 12px 20px; background: #dc2626; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; font-weight: 500;">Abmelden</button><div data-form-status style="padding: 10px; border-radius: 4px; display: none;"></div></form><style>[data-form-status]:not(:empty) { display: block !important; background: #f0f0f0; }button[data-action="unsubscribe"]:hover { background: #b91c1c; }</style></div>';

        $form = new ListmonkForm();
        $form
            ->setName('Newsletter Abmeldung')
            ->setEmbedKey(bin2hex(random_bytes(12)))
            ->setFirma($firma)
            ->setListIds([])
            ->setPreconfirm(false)
            ->setActive(true)
            ->setHtml($html);

        $this->em->persist($form);
        $this->em->flush();

        $io->success(sprintf('Unsubscribe form created with ID: %d', $form->getId()));

        $pageUrl = $this->urlGenerator->generate(
            'app_listmonk_form_page',
            ['embedKey' => $form->getEmbedKey()],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $embedUrl = $this->urlGenerator->generate(
            'app_listmonk_form_embed_js',
            ['embedKey' => $form->getEmbedKey()],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $io->section('Form Details');
        $io->table(
            ['Property', 'Value'],
            [
                ['ID', $form->getId()],
                ['Name', $form->getName()],
                ['Embed Key', $form->getEmbedKey()],
                ['Company', $firma?->getName() ?? 'N/A'],
                ['Active', $form->isActive() ? 'Yes' : 'No'],
                ['Page URL', $pageUrl],
                ['Embed Code', sprintf('<script src="%s" async></script>', $embedUrl)],
            ]
        );

        return Command::SUCCESS;
    }
}
