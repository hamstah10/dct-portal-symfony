<?php

namespace App\Controller\Admin;

use App\Entity\ScraperImportLog;
use App\Entity\VehicleType;
use App\Repository\ScraperImportLogRepository;
use App\Repository\VehicleBrandRepository;
use App\Repository\VehicleDataPoolRepository;
use App\Service\OlsxVehicleImporter;
use App\Service\ScraperImportAnalyzer;
use App\Service\ScraperImportLauncher;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ScraperOutputImportController extends AbstractController
{
    private const OUTPUT_DIR = '/scrapy-remote-scraper/data/output';

    public function __construct(
        private readonly ScraperImportAnalyzer $analyzer,
        private readonly VehicleDataPoolRepository $poolRepository,
        private readonly VehicleBrandRepository $brandRepository,
        private readonly ScraperImportLogRepository $logRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly OlsxVehicleImporter $importer,
        private readonly ScraperImportLauncher $launcher,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    #[AdminRoute(path: '/fahrzeugdatenbank/scraper/import-output', name: 'scraper_output_import', options: ['methods' => ['GET', 'POST']])]
    public function index(Request $request): Response
    {
        [$jsonFiles, $filesBySelectionKey] = $this->listOutputFiles();

        $selectedPoolId = $this->normalizePoolId($request);
        $selectedFiles = $this->normalizeSelectedFiles($request, $filesBySelectionKey);
        $selectedJson = $selectedFiles[0]['path'] ?? null;

        $errors = [];
        $preview = null;
        $importResult = null;
        $logs = $this->logRepository->findLatestBySource(ScraperImportLog::SOURCE_OUTPUT, 10);
        $pools = $this->poolRepository->findBy(['active' => true]);
        $groupedJsonFiles = $this->groupFilesByFolder($jsonFiles);
        $importedFiles = $this->indexImportedFiles(
            $this->logRepository->findLatestForPathsBySource(array_column($jsonFiles, 'path'), ScraperImportLog::SOURCE_OUTPUT)
        );

        if ($request->isMethod('POST')) {
            // Einzelne Marken-Dateien sind bis zu 300 MB gross (z. B. tuning_datenbank/car/bmw.json).
            @ini_set('memory_limit', '4096M');
            @set_time_limit(0);
            $csrfToken = (string) $request->request->get('_csrf_token');
            if (!$this->isCsrfTokenValid('admin_scraper_output_import', $csrfToken)) {
                $errors[] = 'Ungültiges Formular-Token.';
            }

            $poolId = $this->normalizePoolId($request);
            $confirm = $request->request->getBoolean('confirm');
            $pool = $poolId ? $this->poolRepository->find($poolId) : null;

            if ([] === $selectedFiles) {
                $errors[] = 'Bitte wählen Sie mindestens eine JSON-Datei aus.';
            }

            if (null === $pool) {
                $errors[] = 'Bitte wählen Sie einen Datenpool aus.';
            }

            $analyses = [];
            if ([] === $errors) {
                foreach ($selectedFiles as $file) {
                    try {
                        $analyses[] = [
                            'file' => $file,
                            'analysis' => $this->analyzer->analyze($file['path']),
                        ];
                    } catch (\JsonException) {
                        $errors[] = sprintf('Die Datei "%s" ist kein gültiges JSON.', $file['name']);
                    }
                }
            }

            if ([] === $errors && [] !== $analyses) {
                $preview = $this->buildPreview($analyses, $pool);
            }

            $analysesByPath = [];
            foreach ($analyses as $entry) {
                $analysesByPath[$entry['file']['path']] = $entry['analysis'];
            }

            if ($confirm && null !== $preview && [] === $errors) {
                $queued = [];
                foreach ($selectedFiles as $file) {
                    $analysis = $analysesByPath[$file['path']] ?? null;
                    try {
                        $summaryJson = json_encode($analysis['brands'] ?? [], \JSON_THROW_ON_ERROR);
                    } catch (\JsonException) {
                        $summaryJson = null;
                    }

                    $importLog = (new ScraperImportLog())
                        ->setVehicleDataPool($pool)
                        ->setFileName($file['name'])
                        ->setFilePath($file['path'])
                        ->setSource(ScraperImportLog::SOURCE_OUTPUT)
                        ->setType($analysis['type'] ?? null)
                        ->setBrandCount((int) ($analysis['brandCount'] ?? 0))
                        ->setBrandSummary($summaryJson)
                        ->setStatus('queued')
                        ->setMessage('In der Warteschlange …');
                    $this->entityManager->persist($importLog);
                    $queued[] = $importLog;
                }
                $this->entityManager->flush();

                $this->launcher->launch($queued);
                $this->addFlash('success', sprintf(
                    '%d Datei(en) wurden zum Import an die Konsole übergeben. Der Status aktualisiert sich unten in der Historie automatisch.',
                    count($queued)
                ));

                return $this->redirectToRoute('admin_scraper_output_import');
            }
        }

        return $this->render('admin/scraper_import/output.html.twig', [
            'pools' => $pools,
            'logs' => $logs,
            'deleteLogCsrfTokenId' => 'admin_scraper_output_import_delete_log',
            'deleteLogRoute' => 'admin_scraper_output_import_log_delete',
            'deleteFilesRoute' => 'admin_scraper_output_import_files_delete',
            'errors' => $errors,
            'preview' => $preview,
            'importResult' => $importResult,
            'selectedJson' => $selectedJson,
            'selectedPoolId' => $selectedPoolId,
            'pageTitle' => 'Scraper Import Output',
            'formCsrfTokenId' => 'admin_scraper_output_import',
            'groupedJsonFiles' => $groupedJsonFiles,
            'selectedFileKeys' => array_column($selectedFiles, 'selectionKey'),
            'importedFiles' => $importedFiles,
        ]);
    }

    /**
     * Löscht die ausgewählten JSON-Dateien aus dem Output-Verzeichnis (Mehrfachauswahl oder einzelne Datei über `single_file`).
     * Nur Dateien aus der Liste und innerhalb des Output-Verzeichnisses; Dateien mit laufendem oder wartendem Import bleiben stehen.
     */
    #[AdminRoute(path: '/fahrzeugdatenbank/scraper/import-output/files/delete', name: 'scraper_output_import_files_delete', options: ['methods' => ['POST']])]
    public function deleteFiles(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('admin_scraper_output_import', (string) $request->request->get('_csrf_token'))) {
            $this->addFlash('danger', 'Ungültiges Formular-Token.');

            return $this->redirectToRoute('admin_scraper_output_import');
        }

        [, $filesBySelectionKey] = $this->listOutputFiles();
        $single = (string) $request->request->get('single_file', '');
        $selected = '' !== $single
            ? (isset($filesBySelectionKey[$single]) ? [$filesBySelectionKey[$single]] : [])
            : $this->normalizeSelectedFiles($request, $filesBySelectionKey);

        if ([] === $selected) {
            $this->addFlash('warning', 'Bitte wählen Sie mindestens eine JSON-Datei zum Löschen aus.');

            return $this->redirectToRoute('admin_scraper_output_import');
        }

        $outputDir = realpath($this->projectDir . self::OUTPUT_DIR);
        $activeImports = array_filter(
            $this->logRepository->findLatestForPathsBySource(array_column($selected, 'path'), ScraperImportLog::SOURCE_OUTPUT),
            static fn (ScraperImportLog $log): bool => \in_array($log->getStatus(), ['queued', 'running'], true),
        );
        $activePaths = array_map(static fn (ScraperImportLog $log): string => (string) $log->getFilePath(), $activeImports);

        $deleted = [];
        $skipped = [];
        foreach ($selected as $file) {
            $real = realpath($file['path']);
            if (false === $outputDir || false === $real || !str_starts_with($real, $outputDir . \DIRECTORY_SEPARATOR)) {
                $skipped[] = sprintf('%s (außerhalb des Output-Verzeichnisses)', $file['relative']);
                continue;
            }
            if (\in_array($file['path'], $activePaths, true)) {
                $skipped[] = sprintf('%s (Import läuft oder wartet)', $file['relative']);
                continue;
            }
            if (!@unlink($real)) {
                $skipped[] = sprintf('%s (konnte nicht gelöscht werden)', $file['relative']);
                continue;
            }
            $deleted[] = $file['relative'];
        }

        if ([] !== $deleted) {
            $this->addFlash('success', sprintf('%d Datei(en) gelöscht: %s', \count($deleted), implode(', ', $deleted)));
        }
        if ([] !== $skipped) {
            $this->addFlash('warning', sprintf('Nicht gelöscht: %s', implode('; ', $skipped)));
        }

        return $this->redirectToRoute('admin_scraper_output_import');
    }

    #[AdminRoute(path: '/fahrzeugdatenbank/scraper/import-output/log/{id}/delete', name: 'scraper_output_import_log_delete', options: ['methods' => ['POST']])]
    public function deleteLog(int $id, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('admin_scraper_output_import_delete_log', (string) $request->request->get('_csrf_token'))) {
            $this->addFlash('danger', 'Ungültiges Formular-Token.');

            return $this->redirectToRoute('admin_scraper_output_import');
        }

        $log = $this->logRepository->find($id);
        if (!$log instanceof ScraperImportLog || ScraperImportLog::SOURCE_OUTPUT !== $log->getSource()) {
            $this->addFlash('warning', 'Der Historie-Eintrag wurde nicht gefunden.');

            return $this->redirectToRoute('admin_scraper_output_import');
        }

        $fileName = $log->getFileName();
        $this->entityManager->remove($log);
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Historie-Eintrag "%s" wurde gelöscht.', $fileName));

        return $this->redirectToRoute('admin_scraper_output_import');
    }

    /**
     * JSON-Dateien des Output-Verzeichnisses mit Auswahlschlüssel (Hash des Pfads) und Anzeigenamen.
     *
     * @return array{0: list<array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int,selectionKey:string,displayName:string}>, 1: array<string,array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int,selectionKey:string,displayName:string}>}
     */
    private function listOutputFiles(): array
    {
        $jsonFiles = $this->analyzer->listJsonFilesRecursivelyFromDirectory($this->projectDir . self::OUTPUT_DIR);
        $filesBySelectionKey = [];
        foreach ($jsonFiles as $index => $file) {
            $file['selectionKey'] = hash('sha256', (string) $file['path']);
            $file['displayName'] = $this->createDisplayName($file, $index + 1);
            $jsonFiles[$index] = $file;
            $filesBySelectionKey[$file['selectionKey']] = $file;
        }

        return [$jsonFiles, $filesBySelectionKey];
    }

    /**
     * @param array<string,array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int,selectionKey:string,displayName:string}> $filesBySelectionKey
     * @return list<array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int,selectionKey:string,displayName:string}>
     */
    private function normalizeSelectedFiles(Request $request, array $filesBySelectionKey): array
    {
        $selected = $request->request->all('json_files');
        if (!is_array($selected)) {
            return [];
        }

        $normalized = [];
        foreach ($selected as $selectionKey) {
            if (!is_string($selectionKey) || !isset($filesBySelectionKey[$selectionKey])) {
                continue;
            }

            $normalized[] = $filesBySelectionKey[$selectionKey];
        }

        return $normalized;
    }

    /**
     * @param array<int,array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int,selectionKey:string,displayName:string}> $files
     * @return array<string,list<array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int,selectionKey:string,displayName:string}>>
     */
    private function groupFilesByFolder(array $files): array
    {
        $groups = [];
        foreach ($files as $file) {
            // Nur der Pfad wird gebraucht; die Datei selbst zu laden sprengt bei Dateien > 100 MB den Speicher.
            $type = $this->analyzer->typeFromPath($file['path']) ?? 'unbekannt';
            $groups[sprintf('Typ %s', $type ?: 'unbekannt')][] = $file;
        }

        ksort($groups);

        return $groups;
    }

    /**
     * @param list<array{file:array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int},analysis:array{type:?string,brandCount:int,brands:array<int,array{slug:mixed,name:mixed,model_count:mixed}>}}> $analyses
     * @return array{files:list<array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int}>,analysis:array{type:string,brandCount:int},pool:object|null,brands:list<array{slug:mixed,name:mixed,model_count:mixed,exists:bool,inPool:bool}>}
     */
    private function buildPreview(array $analyses, ?object $pool): array
    {
        $brandEntries = [];
        $types = [];
        $files = [];

        foreach ($analyses as $entry) {
            $files[] = $entry['file'];
            $type = $entry['analysis']['type'] ?? null;
            if (is_string($type) && '' !== $type) {
                $types[$type] = true;
            }

            foreach ($entry['analysis']['brands'] as $brand) {
                $existing = $this->brandRepository->findOneBySlugOrName($brand['slug'] ?? null, $brand['name'] ?? null);
                $inPool = null !== $existing && null !== $pool && $existing->getVehicleDataPool()?->getId() === $pool->getId();
                $brandEntries[] = [
                    'slug' => $brand['slug'],
                    'name' => $brand['name'],
                    'model_count' => (int) ($brand['model_count'] ?? 0),
                    'version_count' => (int) ($brand['version_count'] ?? 0),
                    'engine_count' => (int) ($brand['engine_count'] ?? 0),
                    'controller_count' => (int) ($brand['controller_count'] ?? 0),
                    'option_count' => (int) ($brand['option_count'] ?? 0),
                    'stage_count' => (int) ($brand['stage_count'] ?? 0),
                    'exists' => null !== $existing,
                    'inPool' => $inPool,
                ];
            }
        }

        usort($brandEntries, static function (array $left, array $right): int {
            return strcmp((string) ($left['name'] ?? $left['slug'] ?? ''), (string) ($right['name'] ?? $right['slug'] ?? ''));
        });

        $totals = ['model_count' => 0, 'version_count' => 0, 'engine_count' => 0, 'controller_count' => 0, 'option_count' => 0, 'stage_count' => 0];
        foreach ($brandEntries as $entry) {
            foreach (array_keys($totals) as $key) {
                $totals[$key] += $entry[$key];
            }
        }

        return [
            'files' => $files,
            'analysis' => [
                'type' => implode(', ', array_keys($types)),
                'brandCount' => count($brandEntries),
                'totals' => $totals,
            ],
            'pool' => $pool,
            'brands' => $brandEntries,
        ];
    }

    /**
     * @param array{path:string,name:string,relative:string,publicPath:string,mtime:int,size:int} $file
     */
    private function createDisplayName(array $file, int $index): string
    {
        $name = trim((string) ($file['name'] ?? ''));
        if ('' !== $name && !str_contains(mb_strtolower($name), 'olsx') && !str_contains(mb_strtolower($name), 'truck_chiptuningfiles')) {
            return $name;
        }

        return sprintf('Datensatz %03d.json', $index);
    }

    /**
     * @param array<mixed> $payload
     */
    private function looksLikeSingleBrandPayload(array $payload): bool
    {
        return array_key_exists('brand_slug', $payload)
            || array_key_exists('brand_name', $payload)
            || array_key_exists('models', $payload);
    }

    private function normalizePoolId(Request $request): ?int
    {
        $value = $request->request->get('pool_id');
        if (null === $value || '' === $value) {
            return null;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['default' => null]]);
        if (null === $filtered) {
            return null;
        }

        return (int) $filtered;
    }

    /**
     * @param list<ScraperImportLog> $logs
     * @return array<string,array{createdAt:string,poolName:string|null,status:string}>
     */
    private function indexImportedFiles(array $logs): array
    {
        $indexed = [];
        foreach ($logs as $log) {
            $indexed[$log->getFilePath()] = [
                'createdAt' => $log->getCreatedAt()->format('Y-m-d H:i:s'),
                'poolName' => $log->getVehicleDataPool()?->getName(),
                'status' => $log->getStatus(),
            ];
        }

        return $indexed;
    }
}
