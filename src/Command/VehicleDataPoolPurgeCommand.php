<?php

namespace App\Command;

use App\Entity\VehicleDataPool;
use App\Service\VehicleDataPoolPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:pool:purge', description: 'Zeigt (Dry-Run) oder löscht einen kompletten Fahrzeug-Datenbestand')]
final class VehicleDataPoolPurgeCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly VehicleDataPoolPurger $purger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('pool_key', InputArgument::REQUIRED, 'poolKey, z. B. ruegenvoll')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Nur anzeigen, nichts löschen')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Trotz Portal-/Widget-/Kontext-Verknüpfungen löschen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $pool = $this->entityManager->getRepository(VehicleDataPool::class)->findOneBy(['poolKey' => (string) $input->getArgument('pool_key')]);
        if (!$pool instanceof VehicleDataPool) {
            $io->error('Pool nicht gefunden.');

            return Command::FAILURE;
        }

        $preview = $this->purger->preview($pool);
        $rows = [];
        foreach ($preview['counts'] as $label => $n) {
            $rows[] = [$label, $n];
        }
        $io->title(sprintf('Pool "%s" (uid %d, key %s)', $pool->getName(), $pool->getId(), $pool->getPoolKey()));
        $io->table(['Wird gelöscht', 'Anzahl'], $rows);

        if ([] !== $preview['blockers']) {
            $blockRows = [];
            foreach ($preview['blockers'] as $label => $n) {
                $blockRows[] = [$label, $n];
            }
            $io->warning('Der Pool wird noch verwendet:');
            $io->table(['Verknüpfung', 'Anzahl'], $blockRows);
        }

        if ($input->getOption('dry-run')) {
            $io->note('Dry-Run, nichts gelöscht. Vor dem Löschen wird automatisch ein Backup nach var/pool-backups/ geschrieben.');

            return Command::SUCCESS;
        }

        if (!$io->confirm('Wirklich unwiderruflich löschen?', false)) {
            return Command::SUCCESS;
        }

        $report = $this->purger->purge($pool, (bool) $input->getOption('force'));
        $io->success(sprintf('Pool gelöscht. Backup: %s | Dateien entfernt: %d', $report['backup'], $report['files']));
        $io->listing($report['meili']);

        return Command::SUCCESS;
    }
}
