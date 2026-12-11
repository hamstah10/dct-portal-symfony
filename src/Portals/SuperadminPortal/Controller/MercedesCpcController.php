<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Brand\Common\Portal\PortalRuntimeResolver;
use App\Entity\Portal;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CPC-Wissensbasis für Mercedes-AMG und Brabus (Anbieterangaben von Stefanel Performance).
 * Die Daten liegen als JSON-Datei in var/import, es gibt keine Datenbanktabelle.
 */
final class MercedesCpcController extends AbstractController
{
    private const FILE = 'var/import/stefanel-cpc-mercedes-brabus-wissensbasis.json';

    public function __construct(
        private readonly PortalRuntimeResolver $portalRuntimeResolver,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    #[Route('/operations-api/mercedes-cpc', name: 'superadmin_portal_operations_api_mercedes_cpc', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $portal = $this->portalRuntimeResolver->requirePortalSystem($request);
        if ($portal->getPortalType() !== Portal::TYPE_SUPERADMIN_PORTAL) {
            throw new NotFoundHttpException('Superadmin operations API not available for this portal.');
        }

        $path = $this->projectDir.'/'.self::FILE;
        $content = is_file($path) ? file_get_contents($path) : false;
        $data = false !== $content ? json_decode($content, true) : null;

        if (!is_array($data)) {
            return $this->json(['message' => 'Die CPC-Wissensdatei fehlt oder ist kein gültiges JSON.'], 500);
        }

        return $this->json(['data' => $data]);
    }
}
