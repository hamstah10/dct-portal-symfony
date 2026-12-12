<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Controller;

use App\Brand\Common\Portal\PortalRuntimeResolver;
use App\Portals\TuningfilesDownload\Security\TuningfilesDownloadPortalCustomerUser;
use App\Portals\TuningfilesDownload\Service\PortalAboService;
use App\Service\VehicleApiProxy;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Fahrzeugdatenbank für das Buchungsportal. Der API-Schlüssel bleibt im VehicleApiProxy.
 *
 * /api/portal/fahrzeuge/...       vollständige Daten, nur mit aktivem Abo
 * /api/portal/demo-fahrzeuge/...  für angemeldete Kunden: Auswahl und Motordaten,
 *                                 Stage-Werte werden ausgeblendet
 */
#[Route('/api/portal')]
final class VehicleApiController extends AbstractController
{
    public function __construct(
        private readonly VehicleApiProxy $vehicleApiProxy,
        private readonly PortalRuntimeResolver $portalRuntimeResolver,
        private readonly PortalAboService $aboService,
    ) {
    }

    #[Route('/fahrzeuge/types', name: 'tfdl_vehicle_types', defaults: ['mode' => 'full'], methods: ['GET'])]
    #[Route('/demo-fahrzeuge/types', name: 'tfdl_demo_vehicle_types', defaults: ['mode' => 'demo'], methods: ['GET'])]
    public function types(string $mode, Request $request): JsonResponse
    {
        return $this->forward_('/types', $mode, $request);
    }

    #[Route('/fahrzeuge/{section}/{id}', name: 'tfdl_vehicle_section', defaults: ['mode' => 'full'], requirements: ['section' => 'brands|series|models|engines|engine-details', 'id' => '\d+'], methods: ['GET'])]
    #[Route('/demo-fahrzeuge/{section}/{id}', name: 'tfdl_demo_vehicle_section', defaults: ['mode' => 'demo'], requirements: ['section' => 'brands|series|models|engines|engine-details', 'id' => '\d+'], methods: ['GET'])]
    public function section(string $mode, string $section, int $id, Request $request): JsonResponse
    {
        return $this->forward_('/' . $section . '/' . $id, $mode, $request, $section === 'engine-details');
    }

    private function forward_(string $path, string $mode, Request $request, bool $details = false): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof TuningfilesDownloadPortalCustomerUser) {
            return $this->noStore(new JsonResponse(['authenticated' => false], 401));
        }
        if ($mode === 'full' && !$this->aboService->hasActiveAccess($user->getCustomer())) {
            return $this->noStore(new JsonResponse(['error' => 'Keine aktive Freischaltung.'], 403));
        }

        $portal = $this->portalRuntimeResolver->requirePortalSystem($request);
        $response = $this->vehicleApiProxy->proxy($path, [], $user, $portal);

        if ($mode === 'demo' && $details && $response->isSuccessful()) {
            $data = json_decode((string) $response->getContent(), true);
            if (is_array($data)) {
                $response = new JsonResponse($this->hideStageValues($data), $response->getStatusCode());
            }
        }

        return $this->noStore($response);
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function hideStageValues(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($key === 'stages' && is_array($value)) {
                foreach ($value as $i => $stage) {
                    if (is_array($stage)) {
                        foreach (['horsepower', 'torque', 'hp', 'nm', 'hpGain', 'nmGain', 'price', 'prices', 'dynoChart'] as $field) {
                            if (array_key_exists($field, $stage)) {
                                $value[$i][$field] = null;
                            }
                        }
                    }
                }
                $data[$key] = $value;
            } elseif ($key === 'price' || $key === 'prices') {
                $data[$key] = null;
            } elseif (is_array($value)) {
                $data[$key] = $this->hideStageValues($value);
            }
        }

        return $data;
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
