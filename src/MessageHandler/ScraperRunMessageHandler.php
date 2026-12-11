<?php

namespace App\MessageHandler;

use App\Entity\ScraperRun;
use App\Message\ScraperRunMessage;
use App\Repository\ScraperRunRepository;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

#[AsMessageHandler]
final class ScraperRunMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ScraperRunRepository $scraperRunRepository,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function __invoke(ScraperRunMessage $message): void
    {
        $scraperDir = $this->projectDir . '/scrapy-remote-scraper';

        // Resume: Olsx-Spider bekommen einen festen Job-Ordner pro Typ (Scrapy JOBDIR + Checkpoint).
        // Bricht ein Lauf ab, setzt der nächste Start genau dort fort. Nach Erfolg wird der Ordner gelöscht.
        $jobDir = null;
        if ('olsx_brands_spider' === $message->getSpider()) {
            $jobDir = sprintf('%s/data/jobs/%s_%s', $scraperDir, $message->getSpider(), $message->getType() ?: 'car');
        }

        // Die Venv des Scrapers bevorzugen: nicht jeder Worker-Prozess hat sie im PATH.
        $venvScrapy = $scraperDir . '/.venv/bin/scrapy';
        $command = [is_executable($venvScrapy) ? $venvScrapy : 'scrapy', 'crawl', $message->getSpider()];
        if (null !== $jobDir) {
            $command[] = '-s';
            $command[] = 'JOBDIR=' . $jobDir;
        }
        foreach ($message->getArguments() as $key => $value) {
            if (null === $value || '' === trim($value)) {
                continue;
            }
            $command[] = '-a';
            $command[] = sprintf('%s=%s', $key, $value);
        }
        if (null !== $jobDir) {
            $command[] = '-a';
            $command[] = 'checkpoint=' . $jobDir . '/brand_data.json';
        }

        $before = $this->findLatestOutputFile($scraperDir, $message->getSpider(), $message->getType(), $message->getArguments());
        $beforeMtime = $before['mtime'] ?? null;
        $process = new Process($command, $scraperDir);
        // Kein Gesamtzeitlimit: Crawls dauern teils mehrere Stunden. Nur ein Leerlauf von 1 Stunde
        // (keine Ausgabe, Prozess hängt) bricht ab. Abbrüche werden als fehlgeschlagener Lauf gespeichert,
        // ohne Wiederholung, und der nächste Start setzt dort fort.
        $process->setTimeout(null);
        $process->setIdleTimeout(3600);
        try {
            $process->mustRun();
        } catch (ProcessFailedException | ProcessTimedOutException) {
            // Exit code und stderr werden unten erfasst
        }
        $after = $this->findLatestOutputFile($scraperDir, $message->getSpider(), $message->getType(), $message->getArguments(), $beforeMtime);
        $noFallbackSpiders = ['truck_chiptuningfiles', 'sedox_catalogue', 'tuning_datenbank', 'swiftec_modules_spider'];
        if (null === $after && null !== $before && !in_array($message->getSpider(), $noFallbackSpiders, true)) {
            $after = $before;
        }

        $run = null;
        if (null !== $message->getRunId()) {
            $run = $this->scraperRunRepository->find($message->getRunId());
        }
        if (null === $run) {
            $run = new ScraperRun();
        }

        try {
            $parametersJson = json_encode($message->getArguments(), \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $parametersJson = '';
        }

        $stderr = $process->getErrorOutput();
        $wasShutdown = str_contains($stderr, "finish_reason': 'shutdown'")
            || str_contains($stderr, 'Closing spider (shutdown)');

        $run
            ->setSpider($message->getSpider())
            ->setType($message->getType())
            ->setParameters($parametersJson)
            ->setExitCode($process->getExitCode())
            ->setSuccess($process->isSuccessful() && !$wasShutdown)
            ->setStdout($process->getOutput())
            ->setStderr($stderr)
            ->setJsonPath($after['path'] ?? null);

        $this->entityManager->persist($run);
        $this->entityManager->flush();

        if (null !== $jobDir && $process->isSuccessful() && !$wasShutdown) {
            (new Filesystem())->remove($jobDir);
        }
    }

    /**
     * @return array{path:string,name:string,mtime:int,publicPath:string}|null
     */
    /**
     * @param array<string, string|null> $arguments
     */
    private function findLatestOutputFile(string $scraperDir, string $spider = '', string $type = '', array $arguments = [], ?int $newerThanMtime = null): ?array
    {
        if (!is_dir($scraperDir)) {
            return null;
        }

        $type = $type ?: 'truck';
        if ('truck_chiptuningfiles' === $spider && 'brands:scrape-one' !== ($arguments['mode'] ?? null)) {
            return null;
        }

        // Der Markenlisten-Modus des Sedox-Spiders schreibt nach data/brands, es gibt keine Ausgabedatei zum Importieren.
        if ('sedox_catalogue' === $spider && 'brands:fetch' === ($arguments['mode'] ?? null)) {
            return null;
        }

        // Swiftec schreibt eine einzige Datei ins Scraper-Verzeichnis: die neueste dieses Laufs.
        if ('swiftec_modules_spider' === $spider) {
            $files = glob($scraperDir . '/swiftec_modules_*.json') ?: [];
            if (null !== $newerThanMtime) {
                $files = array_values(array_filter($files, static fn (string $file): bool => filemtime($file) > $newerThanMtime));
            }
            if ([] === $files) {
                return null;
            }
            usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

            return $this->createOutputFileMetadata($files[0]);
        }

        if ('truck_chiptuningfiles' === $spider) {
            $brandSlug = $this->slug((string) ($arguments['brand'] ?? ''));
            if ('' === $brandSlug) {
                return null;
            }

            $expectedFiles = [
                sprintf('%s/data/output/%s/%s/%s.json', $scraperDir, $spider, $type, $brandSlug),
                sprintf('%s/data/output/%s/%s.json', $scraperDir, $type, $brandSlug),
            ];
            foreach ($expectedFiles as $expectedFile) {
                if (is_file($expectedFile)) {
                    if (null !== $newerThanMtime && (int) filemtime($expectedFile) <= $newerThanMtime) {
                        continue;
                    }

                    return $this->createOutputFileMetadata($expectedFile);
                }
            }

            return null;
        }

        $outputDirs = [
            sprintf('%s/data/output/%s/%s', $scraperDir, $spider, $type),
            sprintf('%s/data/output/%s', $scraperDir, $type),
        ];

        $files = [];
        foreach ($outputDirs as $outputDir) {
            if (!is_dir($outputDir)) {
                continue;
            }

            $pattern = 'olsx_brands_spider' === $spider ? '/olsx_brands*.json' : '/*.json';
            $files = array_merge($files, glob($outputDir . $pattern) ?: []);
        }

        if ('olsx_brands_spider' === $spider) {
            $files = array_merge($files, glob($scraperDir . '/olsx_brands*.json') ?: []);
        }

        if ([] === $files) {
            return null;
        }

        // Sedox und Tuning Datenbank schreiben je Marke eine Datei: nur Dateien dieses Laufs zaehlen, nie eine alte als Ergebnis ausgeben.
        if (in_array($spider, ['sedox_catalogue', 'tuning_datenbank'], true) && null !== $newerThanMtime) {
            $files = array_values(array_filter($files, static fn (string $file): bool => filemtime($file) > $newerThanMtime));
            if ([] === $files) {
                return null;
            }
        }

        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        return $this->createOutputFileMetadata($files[0]);
    }

    private function slug(string $value): string
    {
        $value = trim(mb_strtolower($value));
        if ('' === $value) {
            return '';
        }

        $value = strtr($value, [
            'ä' => 'ae',
            'ö' => 'oe',
            'ü' => 'ue',
            'ß' => 'ss',
            '&' => ' and ',
        ]);
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = preg_replace('/-+/', '-', $value) ?? '';

        return trim($value, '-');
    }

    private function createOutputFileMetadata(string $path): array
    {
        $relative = $this->createRelativePublicPath($path);

        return [
            'path' => $path,
            'name' => basename($path),
            'mtime' => (int) filemtime($path),
            'publicPath' => $relative,
        ];
    }

    private function createRelativePublicPath(string $path): string
    {
        $projectDir = realpath($this->projectDir) ?: $this->projectDir;

        if (str_starts_with($path, $projectDir)) {
            $relative = substr($path, strlen($projectDir));
        } else {
            $relative = $path;
        }

        return '/' . ltrim($relative, '/');
    }
}
