<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Entity\SuperadminEngineBookmark;
use App\Entity\SuperadminRememberedVehicle;
use App\Entity\User;
use App\Entity\VehicleEngine;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class EngineBookmarkApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/operations-api/vehicle-engines/{engineId}/bookmarks', name: 'superadmin_portal_engine_bookmarks_list', methods: ['GET'])]
    public function list(int $engineId): JsonResponse
    {
        $engine = $this->findEngine($engineId);
        $user = $this->currentUser();
        $bookmarks = $this->entityManager->getRepository(SuperadminEngineBookmark::class)->findBy(
            ['engine' => $engine, 'user' => $user],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
        );

        return $this->json(array_map(
            fn (SuperadminEngineBookmark $bookmark): array => $this->serializeBookmark($bookmark),
            $bookmarks,
        ));
    }

    #[Route('/operations-api/vehicle-engines/{engineId}/bookmarks', name: 'superadmin_portal_engine_bookmarks_create', methods: ['POST'])]
    public function create(int $engineId, Request $request): JsonResponse
    {
        $engine = $this->findEngine($engineId);
        $payload = json_decode((string) $request->getContent(), true);
        if (!is_array($payload)) {
            throw new BadRequestHttpException('Invalid JSON payload');
        }

        $category = $payload['category'] ?? null;
        $content = $payload['content'] ?? null;
        if (!is_string($category) || !is_string($content)) {
            throw new BadRequestHttpException('Category and content are required');
        }

        $category = trim($category);
        $content = trim($content);
        if ($category === '' || mb_strlen($category) > 100 || $content === '') {
            throw new BadRequestHttpException('Category must be 1-100 characters and content must not be empty');
        }

        $vehicleData = $payload['vehicle'] ?? null;
        if ($vehicleData !== null) {
            if (!is_array($vehicleData) || !is_string($vehicleData['label'] ?? null) || trim($vehicleData['label']) === ''
                || !is_string($vehicleData['subline'] ?? null) || !is_array($vehicleData['selection'] ?? null)) {
                throw new BadRequestHttpException('Invalid vehicle selection');
            }
            $selection = $vehicleData['selection'];
            foreach (['type', 'brand', 'series', 'model', 'engine'] as $part) {
                if (!is_array($selection[$part] ?? null) || !is_numeric($selection[$part]['id'] ?? null)
                    || (int) $selection[$part]['id'] <= 0 || !is_string($selection[$part]['name'] ?? null)) {
                    throw new BadRequestHttpException('Invalid vehicle selection');
                }
            }
            if ((int) $selection['engine']['id'] !== $engineId) {
                throw new BadRequestHttpException('Vehicle selection does not match engine');
            }

            $vehicle = $this->entityManager->getRepository(SuperadminRememberedVehicle::class)->findOneBy(['engineId' => $engineId]);
            if (!$vehicle instanceof SuperadminRememberedVehicle) {
                $vehicle = (new SuperadminRememberedVehicle())
                    ->setEngineId($engineId)
                    ->setLabel(trim($vehicleData['label']))
                    ->setSubline(trim($vehicleData['subline']))
                    ->setSelection($selection);
                $this->entityManager->persist($vehicle);
            }
            $vehicle->touch();
        }

        $bookmark = new SuperadminEngineBookmark($engine, $this->currentUser(), $category, $content);
        $this->entityManager->persist($bookmark);
        $this->entityManager->flush();

        return $this->json($this->serializeBookmark($bookmark), Response::HTTP_CREATED);
    }

    #[Route('/operations-api/vehicle-engines/{engineId}/bookmarks/{bookmarkId}', name: 'superadmin_portal_engine_bookmarks_delete', requirements: ['bookmarkId' => '\d+'], methods: ['DELETE'])]
    public function delete(int $engineId, int $bookmarkId): JsonResponse
    {
        $engine = $this->findEngine($engineId);
        $bookmark = $this->entityManager->getRepository(SuperadminEngineBookmark::class)->findOneBy([
            'id' => $bookmarkId,
            'engine' => $engine,
            'user' => $this->currentUser(),
        ]);
        if (!$bookmark instanceof SuperadminEngineBookmark) {
            throw new NotFoundHttpException('Bookmark not found');
        }

        $this->entityManager->remove($bookmark);
        $this->entityManager->flush();

        return $this->json(['success' => true]);
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException();
        }

        return $user;
    }

    private function findEngine(int $engineId): VehicleEngine
    {
        $engine = $this->entityManager->getRepository(VehicleEngine::class)->find($engineId);
        if (!$engine instanceof VehicleEngine) {
            throw new NotFoundHttpException('Engine not found');
        }

        return $engine;
    }

    /**
     * @return array{id: int|null, category: string, content: string, createdAt: string}
     */
    private function serializeBookmark(SuperadminEngineBookmark $bookmark): array
    {
        return [
            'id' => $bookmark->getId(),
            'category' => $bookmark->getCategory(),
            'content' => $bookmark->getContent(),
            'createdAt' => $bookmark->getCreatedAt()->format('c'),
        ];
    }
}
