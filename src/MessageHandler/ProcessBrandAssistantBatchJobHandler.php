<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\BrandAssistantBatchJob;
use App\Entity\BrandAssistantBatchJobItem;
use App\Message\ProcessBrandAssistantBatchJobMessage;
use App\Service\EngineAnalysisStore;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ProcessBrandAssistantBatchJobHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'ai.agent.brand_research')] private readonly AgentInterface $agent,
        private readonly EngineAnalysisStore $analysisStore,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ProcessBrandAssistantBatchJobMessage $message): void
    {
        $job = $this->entityManager->getRepository(BrandAssistantBatchJob::class)->find($message->getJobId());
        if (!$job instanceof BrandAssistantBatchJob) {
            return;
        }

        if (BrandAssistantBatchJob::STATUS_PROCESSING === $job->getStatus()) {
            return;
        }

        try {
            $job->setStatus(BrandAssistantBatchJob::STATUS_PROCESSING)
                ->setStartedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            foreach ($job->getItems() as $item) {
                if ($item instanceof BrandAssistantBatchJobItem && null === $item->getResult()) {
                    $this->processItem($job, $item);
                }
            }

            $job->setStatus(BrandAssistantBatchJob::STATUS_COMPLETED)
                ->setCompletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        } catch (\Exception $e) {
            $job->setStatus(BrandAssistantBatchJob::STATUS_FAILED)
                ->setErrorMessage($e->getMessage())
                ->setCompletedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }
    }

    private function processItem(BrandAssistantBatchJob $job, BrandAssistantBatchJobItem $item): void
    {
        try {
            $engine = $item->getVehicleEngine();
            $engineName = trim((string) $engine->getName());
            $prompt = $job->getPrompt() ?? '';

            $model = $engine->getVehicleModel();
            $series = $model?->getVehicleSeries();
            $brand = $series?->getVehicleBrand();

            // Ohne Hersteller/Baureihe/Modell rät die KI beim Motornamen (z. B. "3.0T (CS) 550 PS") ein beliebiges Fahrzeug.
            $facts = [
                'Hersteller' => $brand?->getName(),
                'Baureihe' => $series?->getName(),
                'Modell / Generation' => $model?->getName(),
                'Motor' => '' !== $engineName ? $engineName : null,
                'Motorcode' => $engine->getEngineCode(),
                'Kraftstoff' => $engine->getFuel(),
                'Hubraum' => $engine->getDisplacement(),
                'Leistung' => null !== $engine->getHorsepower() ? $engine->getHorsepower().' PS' : null,
                'Drehmoment' => null !== $engine->getTorque() ? $engine->getTorque().' Nm' : null,
                'Antrieb' => $engine->getDrivetrain(),
                'Herstellerschlüsselnummer (HSN)' => $engine->getHsn(),
                'Gewicht' => null !== $engine->getWeight() ? $engine->getWeight().' kg' : null,
            ];

            $lines = [];
            foreach ($facts as $label => $value) {
                $value = null === $value ? '' : trim((string) $value);
                if ('' !== $value) {
                    $lines[] = $label.': '.$value;
                }
            }

            $context = sprintf(
                "Fahrzeug und Motor (diese Angaben sind verbindlich):\n%s\n\nBitte antworte auf folgende Anfrage:\n\n%s",
                implode("\n", $lines),
                $prompt
            );

            $messages = new MessageBag(
                Message::forSystem('Du bist ein Fahrzeug-Datenexperte. Extrahiere die angeforderten Informationen strukturiert. Beziehe dich ausschließlich auf das im Kontext genannte Fahrzeug (Hersteller, Baureihe, Modell, Motor). Nenne keine Motoren oder Fahrzeuge anderer Hersteller oder Baureihen, außer als ausdrücklich gekennzeichneten Vergleich. Wenn für genau dieses Fahrzeug keine gesicherten Daten vorliegen, sage das klar, statt ein anderes Fahrzeug zu beschreiben.'),
                Message::ofUser($context)
            );

            // Standard-Ausgabelimit des Anthropic-Modells liegt bei 1000 Token und schneidet Analysen ab.
            $result = $this->agent->call($messages, ['max_tokens' => 4096]);
            $answer = (string) $result->getContent();

            $item->setResult($answer)
                ->setProcessedAt(new \DateTimeImmutable());

            $this->entityManager->persist($item);
            $this->entityManager->flush();

            if ($job->isAutoSave()) {
                $this->autoSaveResult($job, $item);
            }
        } catch (\Exception $e) {
            $item->setError($e->getMessage())
                ->setProcessedAt(new \DateTimeImmutable());
            $this->entityManager->persist($item);
            $this->entityManager->flush();
        }
    }

    /** Das Ergebnis liegt schon am Item; scheitert das Speichern im Motor, bleibt es dort für das manuelle Speichern erhalten. */
    private function autoSaveResult(BrandAssistantBatchJob $job, BrandAssistantBatchJobItem $item): void
    {
        try {
            $this->analysisStore->save($item->getVehicleEngine(), $job->getTemplate(), (string) $item->getResult(), $item->getId());
        } catch (\Throwable $e) {
            $this->logger->error('Batch-Job-Ergebnis konnte nicht automatisch im Motor gespeichert werden.', [
                'jobId' => $job->getId(),
                'itemId' => $item->getId(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
