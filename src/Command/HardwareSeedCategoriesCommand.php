<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\HardwareCategory;
use App\Repository\HardwareCategoryRepository;
use App\Service\Hardware\HardwareCategoryDefaults;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:hardware:seed-categories',
    description: 'Legt die Standard-Kategorien für Hardware-Teile an (idempotent, bestehende Einträge bleiben unverändert).'
)]
final class HardwareSeedCategoriesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HardwareCategoryRepository $categoryRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $created = 0;
        $sorting = 0;

        foreach (HardwareCategoryDefaults::CATEGORIES as $slug => $definition) {
            $sorting += 10;
            if (null !== $this->categoryRepository->findOneBy(['slug' => $slug])) {
                continue;
            }

            $this->entityManager->persist(
                (new HardwareCategory())->setName($definition['name'])->setSlug($slug)->setSorting($sorting)
            );
            ++$created;
        }

        $this->entityManager->flush();
        $io->success(sprintf('%d neue Kategorie(n) angelegt.', $created));

        return Command::SUCCESS;
    }
}
