<?php

namespace App\Command;

use App\Entity\ScraperImportLog;
use App\Entity\VehicleType;
use App\EventSubscriber\MeilisearchFaultTolerantSubscriber;
use App\Repository\ScraperImportLogRepository;
use App\Service\OlsxVehicleImporter;
use App\Service\ScraperImportAnalyzer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:scraper:import',
    description: 'Importiert eine Scraper-JSON anhand eines vorbereiteten Import-Logs (wird vom EasyAdmin-Import gestartet).',
)]
final class ScraperImportCommand extends Command
{
    public function __construct(
        private readonly ScraperImportLogRepository $logRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ScraperImportAnalyzer $analyzer,
        private readonly OlsxVehicleImporter $importer,
        private readonly MeilisearchFaultTolerantSubscriber $searchIndexer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('log-id', null, InputOption::VALUE_REQUIRED, 'ID des Eintrags in scraper_import_log');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $log = $this->logRepository->find((int) $input->getOption('log-id'));
        if (!$log instanceof ScraperImportLog) {
            $output->writeln('<error>Import-Log nicht gefunden.</error>');

            return Command::FAILURE;
        }

        $logId = $log->getId();
        $file = $log->getFilePath();
        $pool = $log->getVehicleDataPool();
        $output->writeln(sprintf('[%s] Log #%d: %s', date('c'), $logId, $file));

        try {
            $log->setStatus('running')->setMessage('Import läuft …');
            $this->entityManager->flush();

            if (null === $pool || !is_file($file)) {
                throw new \RuntimeException(null === $pool ? 'Datenpool nicht mehr vorhanden.' : 'Datei nicht gefunden.');
            }

            $payload = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            if (!is_array($payload) || [] === $payload) {
                throw new \RuntimeException('Die JSON-Datei ist leer oder nicht lesbar.');
            }

            $analysis = $this->analyzer->analyzePayload($payload, $file);
            if (array_key_exists('brand_slug', $payload) || array_key_exists('brand_name', $payload) || array_key_exists('models', $payload)) {
                $payload = [$payload];
            }

            $vehicleType = $this->importer->resolveVehicleTypeFromFile($file);
            if (!$vehicleType instanceof VehicleType) {
                throw new \RuntimeException('Fahrzeugtyp konnte nicht bestimmt werden.');
            }

            // Nicht jede Entität einzeln an Meilisearch senden (blockiert sonst die offene Transaktion); nach dem Speichern gesammelt nachholen.
            $this->searchIndexer->suspend();
            $stats = $this->importer->import(
                $payload,
                $pool,
                $vehicleType,
                ScraperImportLog::SOURCE_OUTPUT === $log->getSource() ? $this->importer->detectScraperSourceFromFile($file) : null
            );
            unset($payload);
            $this->entityManager->flush();
            $indexed = $this->searchIndexer->resume($this->entityManager);
            $output->writeln(sprintf('[%s] Log #%d: %d Einträge in Meilisearch nachindiziert.', date('c'), $logId, $indexed));

            try {
                $summary = json_encode($analysis['brands'], \JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $summary = null;
            }

            $log
                ->setType($analysis['type'])
                ->setBrandCount((int) $analysis['brandCount'])
                ->setBrandSummary($summary)
                ->setStatus('imported')
                ->setMessage(sprintf(
                    'Import protokolliert (%s Models, %s Engines, neu: %s, aktualisiert: %s, unverändert: %s).',
                    $stats['Models'] ?? 0,
                    $stats['Engines'] ?? 0,
                    $stats['Created'] ?? 0,
                    $stats['Updated'] ?? 0,
                    $stats['Unchanged'] ?? 0
                ));
            $this->entityManager->flush();
            $output->writeln(sprintf('[%s] Log #%d fertig.', date('c'), $logId));

            return Command::SUCCESS;
        } catch (\Throwable $exception) {
            // Bei Fehlern wurde nichts gespeichert; die Merkliste verwerfen, Einzel-Indizierung wieder einschalten.
            $this->searchIndexer->suspend();
            $this->searchIndexer->resume($this->entityManager);
            // EntityManager kann nach einem DB-Fehler geschlossen sein: Status über die Verbindung setzen
            $this->entityManager->getConnection()->executeStatement(
                'UPDATE scraper_import_log SET status = ?, message = ? WHERE id = ?',
                ['failed', mb_substr('Import fehlgeschlagen: ' . $exception->getMessage(), 0, 2000), $logId]
            );
            $output->writeln(sprintf('<error>[%s] Log #%d fehlgeschlagen: %s</error>', date('c'), $logId, $exception->getMessage()));

            return Command::FAILURE;
        }
    }
}
