<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\HardwareCategory;
use App\Entity\User;
use App\Entity\VehicleStage;
use App\Entity\VehicleStageHardware;
use App\Service\Hardware\HardwareSuggestionExtractor;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Übernimmt vom Nutzer ausgewählte Hardware-Vorschläge aus den Motor-Daten in eine Stage. */
#[IsGranted('ROLE_ADMIN')]
final class VehicleStageHardwareController extends AbstractController
{
    public const CSRF_PREFIX = 'adopt_stage_hardware_';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HardwareSuggestionExtractor $extractor,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    #[Route('/admin/fahrzeugdatenbank/vehiclestage/{stageId}/hardware/adopt', name: 'admin_vehiclestage_hardware_adopt', requirements: ['stageId' => '\d+'], methods: ['POST'])]
    public function adopt(int $stageId, Request $request): RedirectResponse
    {
        $stage = $this->entityManager->find(VehicleStage::class, $stageId);
        if (!$stage instanceof VehicleStage) {
            throw $this->createNotFoundException('Stage nicht gefunden.');
        }

        if (!$this->isCsrfTokenValid(self::CSRF_PREFIX.$stageId, (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Ungültiges Sicherheits-Token. Bitte die Seite neu laden.');

            return $this->redirectToStage($stageId);
        }

        $selected = array_filter((array) $request->request->all('keys'), 'is_string');
        if ([] === $selected) {
            $this->addFlash('warning', 'Es wurde kein Vorschlag ausgewählt.');

            return $this->redirectToStage($stageId);
        }

        // Vorschläge werden serverseitig neu berechnet; nur die Schlüssel stammen vom Client.
        $user = $this->getUser();
        $suggestions = $this->extractor->suggestionsForStage($stage, $user instanceof User ? $user : null);
        $sorting = 0;
        foreach ($stage->getHardwareItems() as $item) {
            $sorting = max($sorting, $item->getSorting());
        }

        $categories = [];
        $added = 0;
        foreach ($suggestions as $suggestion) {
            if ($suggestion['alreadyAdded'] || !in_array($suggestion['key'], $selected, true)) {
                continue;
            }

            $slug = (string) $suggestion['categorySlug'];
            $categories[$slug] ??= $this->entityManager->getRepository(HardwareCategory::class)->findOneBy(['slug' => $slug]);
            $sorting += 10;

            $stage->addHardwareItem(
                (new VehicleStageHardware())
                    ->setCustomName($suggestion['name'])
                    ->setCustomManufacturer($suggestion['manufacturer'])
                    ->setCustomCategory($categories[$slug])
                    ->setPriceOverride($suggestion['priceNet'])
                    ->setHpGain($suggestion['hpGain'])
                    ->setNote($suggestion['note'])
                    ->setSorting($sorting)
                    ->setSource(HardwareSuggestionExtractor::SOURCE_BOOKMARK === $suggestion['source'] ? VehicleStageHardware::SOURCE_BOOKMARK : VehicleStageHardware::SOURCE_MOTOR_ANALYSIS)
                    ->setSourceRef($suggestion['sourceRef'])
            );
            ++$added;
        }

        $this->entityManager->flush();
        $this->addFlash(
            $added > 0 ? 'success' : 'warning',
            $added > 0
                ? sprintf('%d Hardware-Teil(e) übernommen. Bitte Katalogteil, Preise und Notwendigkeit prüfen.', $added)
                : 'Die ausgewählten Vorschläge sind bereits übernommen oder nicht mehr verfügbar.'
        );

        return $this->redirectToStage($stageId);
    }

    private function redirectToStage(int $stageId): RedirectResponse
    {
        return $this->redirect(
            $this->adminUrlGenerator
                ->unsetAll()
                ->setController(VehicleStageCrudController::class)
                ->setAction(Action::EDIT)
                ->setEntityId($stageId)
                ->generateUrl()
        );
    }
}
