<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\VehicleEngine;
use Doctrine\ORM\EntityManagerInterface;

/** Legt KI-Analysen am Motor ab (`VehicleEngine::aiAnalysisData['analyses']`); gemeinsam genutzt von manuellem und automatischem Speichern. */
final class EngineAnalysisStore
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * Speichert eine Analyse und liefert die gesamten Analyse-Daten des Motors.
     * Mit `$jobItemId` wird dasselbe Job-Ergebnis nur einmal abgelegt (Neustart, Auto- plus manuelles Speichern).
     *
     * @return array<string, mixed>
     */
    public function save(VehicleEngine $engine, string $template, string $result, int|string|null $jobItemId = null): array
    {
        $data = $engine->getAiAnalysisData() ?? [];
        $analyses = is_array($data['analyses'] ?? null) ? $data['analyses'] : [];

        if (null !== $jobItemId && '' !== $jobItemId) {
            foreach ($analyses as $existing) {
                if (is_array($existing) && isset($existing['jobItemId']) && (string) $existing['jobItemId'] === (string) $jobItemId) {
                    return $data;
                }
            }
        }

        $analyses[] = [
            'template' => $template,
            'result' => $result,
            'jobItemId' => $jobItemId,
            'savedAt' => (new \DateTimeImmutable())->format('c'),
        ];
        $data['analyses'] = $analyses;

        $engine->setAiAnalysisData($data);
        $this->entityManager->flush();

        return $data;
    }
}
