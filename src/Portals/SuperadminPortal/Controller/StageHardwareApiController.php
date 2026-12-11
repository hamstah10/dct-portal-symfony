<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Entity\HardwareCategory;
use App\Entity\HardwareManufacturer;
use App\Entity\HardwarePart;
use App\Entity\User;
use App\Entity\VehicleStage;
use App\Entity\VehicleStageHardware;
use App\Service\Hardware\HardwareSuggestionExtractor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Hardware einer Stage im Superadmin pflegen: Katalog, aktuelle Zeilen, Vorschläge aus Motor-Daten, Speichern. */
final class StageHardwareApiController extends AbstractController
{
    private const MAX_ROWS = 100;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HardwareSuggestionExtractor $extractor,
    ) {
    }

    #[Route('/operations-api/hardware/catalog', name: 'superadmin_portal_hardware_catalog', methods: ['GET'])]
    public function catalog(): JsonResponse
    {
        $categories = $this->entityManager->getRepository(HardwareCategory::class)->findBy(['active' => true], ['sorting' => 'ASC', 'name' => 'ASC']);
        $parts = $this->entityManager->createQueryBuilder()
            ->select('p', 'c', 'm')
            ->from(HardwarePart::class, 'p')
            ->innerJoin('p.category', 'c')
            ->leftJoin('p.manufacturer', 'm')
            ->where('p.active = true')
            ->orderBy('c.sorting', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->addOrderBy('m.name', 'ASC')
            ->addOrderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->json([
            'categories' => array_map(static fn (HardwareCategory $category): array => ['id' => $category->getId(), 'name' => $category->getName()], $categories),
            'parts' => array_map(fn (HardwarePart $part): array => $this->serializePart($part), $parts),
        ]);
    }

    #[Route('/operations-api/stages/{stageId}/hardware', name: 'superadmin_portal_stage_hardware_get', requirements: ['stageId' => '\d+'], methods: ['GET'])]
    public function get(int $stageId): JsonResponse
    {
        $stage = $this->findStage($stageId);
        $user = $this->getUser();

        return $this->json([
            'items' => array_map(fn (VehicleStageHardware $item): array => $this->serializeItem($item), $stage->getHardwareItems()->toArray()),
            'suggestions' => $this->extractor->suggestionsForStage($stage, $user instanceof User ? $user : null),
        ]);
    }

    #[Route('/operations-api/stages/{stageId}/hardware', name: 'superadmin_portal_stage_hardware_save', requirements: ['stageId' => '\d+'], methods: ['POST'])]
    public function save(int $stageId, Request $request): JsonResponse
    {
        $stage = $this->findStage($stageId);
        $payload = json_decode((string) $request->getContent(), true);
        $rows = is_array($payload) ? ($payload['items'] ?? null) : null;
        if (!is_array($rows) || !array_is_list($rows)) {
            return $this->error('Ungültige Daten: items fehlt.');
        }
        if (count($rows) > self::MAX_ROWS) {
            return $this->error(sprintf('Maximal %d Hardware-Zeilen pro Stage.', self::MAX_ROWS));
        }

        $existing = [];
        foreach ($stage->getHardwareItems() as $item) {
            $existing[$item->getId()] = $item;
        }

        $kept = [];
        $usedParts = [];
        $errors = [];
        $sorting = 0;
        foreach ($rows as $index => $row) {
            $line = $index + 1;
            if (!is_array($row)) {
                $errors[] = sprintf('Zeile %d: ungültig.', $line);
                continue;
            }

            $partId = $this->nullableInt($row['partId'] ?? null);
            $part = null;
            if (null !== $partId) {
                $part = $this->entityManager->find(HardwarePart::class, $partId);
                if (!$part instanceof HardwarePart) {
                    $errors[] = sprintf('Zeile %d: Katalogteil nicht gefunden.', $line);
                    continue;
                }
                if (isset($usedParts[$partId])) {
                    $errors[] = sprintf('Zeile %d: „%s“ ist bereits in der Liste (Menge erhöhen statt doppelt anlegen).', $line, $part->getName());
                    continue;
                }
                $usedParts[$partId] = true;
            }

            $customName = $this->text($row['customName'] ?? null, 255);
            if (null === $part && null === $customName) {
                $errors[] = sprintf('Zeile %d: Katalogteil wählen oder einen Namen eintragen.', $line);
                continue;
            }

            $quantity = $this->nullableInt($row['quantity'] ?? 1) ?? 1;
            if ($quantity < 1 || $quantity > 999) {
                $errors[] = sprintf('Zeile %d: Menge muss zwischen 1 und 999 liegen.', $line);
                continue;
            }

            $price = $row['priceOverride'] ?? null;
            if (null !== $price && '' !== $price) {
                $normalized = is_string($price) ? str_replace(',', '.', trim($price)) : $price;
                if (!is_numeric($normalized) || (float) $normalized < 0 || (float) $normalized > 9999999) {
                    $errors[] = sprintf('Zeile %d: Preis ungültig.', $line);
                    continue;
                }
                $price = number_format((float) $normalized, 2, '.', '');
            } else {
                $price = null;
            }

            $necessity = $row['necessity'] ?? VehicleStageHardware::NECESSITY_RECOMMENDED;
            if (!in_array($necessity, VehicleStageHardware::getNecessityChoices(), true)) {
                $errors[] = sprintf('Zeile %d: Notwendigkeit ungültig.', $line);
                continue;
            }

            $hpGain = $this->nullableInt($row['hpGain'] ?? null);
            if (null !== $hpGain && ($hpGain < 0 || $hpGain > 2000)) {
                $errors[] = sprintf('Zeile %d: PS-Gewinn ungültig.', $line);
                continue;
            }

            $customCategory = null;
            $categoryId = $this->nullableInt($row['customCategoryId'] ?? null);
            if (null !== $categoryId) {
                $customCategory = $this->entityManager->find(HardwareCategory::class, $categoryId);
                if (!$customCategory instanceof HardwareCategory) {
                    $errors[] = sprintf('Zeile %d: Kategorie nicht gefunden.', $line);
                    continue;
                }
            }

            $id = $this->nullableInt($row['id'] ?? null);
            $item = null !== $id ? ($existing[$id] ?? null) : null;
            $isNew = !$item instanceof VehicleStageHardware;
            $item ??= new VehicleStageHardware();

            $item
                ->setPart($part)
                ->setCustomName(null === $part ? $customName : null)
                ->setCustomManufacturer(null === $part ? $this->text($row['customManufacturer'] ?? null, 255) : null)
                ->setCustomPartNumber(null === $part ? $this->text($row['customPartNumber'] ?? null, 100) : null)
                ->setCustomCategory(null === $part ? $customCategory : null)
                ->setQuantity($quantity)
                ->setPriceOverride($price)
                ->setHpGain($hpGain)
                ->setNecessity($necessity)
                ->setNote($this->text($row['note'] ?? null, 2000))
                ->setSorting(($sorting += 10));

            if ($isNew) {
                $source = $row['source'] ?? VehicleStageHardware::SOURCE_MANUAL;
                $item->setSource(in_array($source, [VehicleStageHardware::SOURCE_MOTOR_ANALYSIS, VehicleStageHardware::SOURCE_BOOKMARK], true) ? $source : VehicleStageHardware::SOURCE_MANUAL)
                    ->setSourceRef($this->text($row['sourceRef'] ?? null, 255));
                $stage->addHardwareItem($item);
            }
            $kept[spl_object_id($item)] = $item;
        }

        if ([] !== $errors) {
            return $this->error(implode("\n", $errors), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        foreach ($stage->getHardwareItems()->toArray() as $item) {
            if (!isset($kept[spl_object_id($item)])) {
                $stage->removeHardwareItem($item);
            }
        }

        $this->entityManager->flush();

        return $this->json([
            'items' => array_map(fn (VehicleStageHardware $item): array => $this->serializeItem($item), $stage->getHardwareItems()->toArray()),
        ]);
    }

    private function findStage(int $stageId): VehicleStage
    {
        $stage = $this->entityManager->find(VehicleStage::class, $stageId);
        if (!$stage instanceof VehicleStage) {
            throw new NotFoundHttpException('Stage nicht gefunden.');
        }

        return $stage;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePart(HardwarePart $part): array
    {
        return [
            'id' => $part->getId(),
            'name' => $part->getName(),
            'manufacturer' => $part->getManufacturer()?->getName(),
            'category' => $part->getCategory()?->getName(),
            'partNumber' => $part->getPartNumber(),
            'salePrice' => $part->getSalePrice(),
            'taxRate' => $part->getTaxRate(),
            'shopProductTitle' => $part->getShopProduct()?->getTitle(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeItem(VehicleStageHardware $item): array
    {
        return [
            'id' => $item->getId(),
            'partId' => $item->getPart()?->getId(),
            'customName' => $item->getCustomName(),
            'customManufacturer' => $item->getCustomManufacturer(),
            'customPartNumber' => $item->getCustomPartNumber(),
            'customCategoryId' => $item->getCustomCategory()?->getId(),
            'quantity' => $item->getQuantity(),
            'priceOverride' => $item->getPriceOverride(),
            'hpGain' => $item->getHpGain(),
            'necessity' => $item->getNecessity(),
            'note' => $item->getNote(),
            'source' => $item->getSource(),
            'sourceRef' => $item->getSourceRef(),
        ];
    }

    private function nullableInt(mixed $value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }

    private function text(mixed $value, int $max): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return '' === $value ? null : mb_substr($value, 0, $max);
    }

    private function error(string $message, int $status = Response::HTTP_BAD_REQUEST): JsonResponse
    {
        return $this->json(['error' => $message], $status);
    }
}
