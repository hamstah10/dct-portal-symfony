<?php

namespace App\Service;

use App\Entity\ScraperImportLog;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Startet Scraper-Importe als Konsolenprozess im Hintergrund (app:scraper:import),
 * damit grosse JSON-Dateien weder am Web-Speicherlimit noch am Request-Timeout scheitern.
 */
final class ScraperImportLauncher
{
    private const MEMORY_LIMIT = '6144M';

    public function __construct(
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
    }

    /**
     * Die Importe laufen nacheinander in einem einzigen Hintergrundprozess.
     *
     * @param list<ScraperImportLog> $logs bereits gespeicherte Logs (Status "queued")
     */
    public function launch(array $logs): void
    {
        $ids = [];
        foreach ($logs as $log) {
            if (null !== $log->getId()) {
                $ids[] = $log->getId();
            }
        }
        if ([] === $ids) {
            return;
        }

        $php = (new PhpExecutableFinder())->find(false) ?: 'php';
        $logDir = $this->projectDir . '/var/log';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $logFile = $logDir . '/scraper-import.log';

        $commands = [];
        foreach ($ids as $id) {
            $commands[] = sprintf(
                '%s -d memory_limit=%s %s/bin/console app:scraper:import --log-id=%d --env=%s --no-interaction',
                escapeshellarg($php),
                self::MEMORY_LIMIT,
                escapeshellarg($this->projectDir),
                $id,
                escapeshellarg($this->environment)
            );
        }

        $shell = sprintf(
            'cd %s && (%s) >> %s 2>&1 &',
            escapeshellarg($this->projectDir),
            implode('; ', $commands),
            escapeshellarg($logFile)
        );

        // nohup + & : der Prozess läuft weiter, auch wenn der Web-Request endet
        Process::fromShellCommandline('nohup sh -c ' . escapeshellarg($shell) . ' > /dev/null 2>&1 &')->run();
    }
}
