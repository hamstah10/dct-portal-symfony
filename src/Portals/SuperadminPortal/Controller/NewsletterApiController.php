<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Brand\Common\Context\SystemType;
use App\Brand\Common\Portal\PortalRuntimeResolver;
use App\Entity\ListmonkConnection;
use App\Entity\Portal;
use App\Repository\ListmonkConnectionRepository;
use App\Service\Listmonk\ListmonkApiException;
use App\Service\Listmonk\ListmonkService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Newsletter (Listmonk) im Superadmin unter Kontakt: Kampagnen und Vorlagen aller Firmen mit
 * Listmonk-Verbindung (EasyAdmin → Einstellungen → Listmonk). Ohne Firmenfilter werden die
 * Instanzen aller aktiven Verbindungen abgefragt und zusammengeführt; Fehler je Firma stehen in "errors".
 */
final class NewsletterApiController extends AbstractController
{
    private const CAMPAIGN_STATUSES = ['draft', 'scheduled', 'running', 'paused', 'cancelled', 'finished'];
    private const PER_PAGE = 25;

    public function __construct(
        private readonly ListmonkService $listmonk,
        private readonly ListmonkConnectionRepository $connectionRepository,
        private readonly PortalRuntimeResolver $portalRuntimeResolver,
    ) {
    }

    #[Route('/operations-api/newsletter/connections', name: 'superadmin_portal_newsletter_connections', methods: ['GET'])]
    public function connections(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);

        return $this->json(['data' => array_map(static fn (ListmonkConnection $connection): array => [
            'id' => $connection->getId(),
            'company_id' => $connection->getFirma()?->getId(),
            'company_name' => $connection->getFirma()?->getName(),
            'base_url' => $connection->getApiBase(),
        ], $this->activeConnections())]);
    }

    #[Route('/operations-api/newsletter/campaigns', name: 'superadmin_portal_newsletter_campaigns', methods: ['GET'])]
    public function campaigns(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $status = (string) $request->query->get('status', '');
        $status = in_array($status, self::CAMPAIGN_STATUSES, true) ? $status : null;
        $search = trim((string) $request->query->get('q', ''));
        $page = max(1, $request->query->getInt('page', 1));

        $items = [];
        $totals = [];
        $errors = [];
        foreach ($this->connectionsFor($request) as $connection) {
            try {
                $data = $this->listmonk->forConnection($connection)->campaigns(self::PER_PAGE, $page, $status, $search);
            } catch (ListmonkApiException $exception) {
                $errors[] = $this->error($connection, $exception);
                continue;
            }

            $totals[(int) $connection->getFirma()?->getId()] = (int) ($data['total'] ?? 0);
            foreach (array_filter($data['results'] ?? [], 'is_array') as $campaign) {
                $items[] = $this->serializeCampaign($connection, $campaign);
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));

        return $this->json(['data' => [
            'items' => $items,
            'totals' => (object) $totals,
            'total' => array_sum($totals),
            'page' => $page,
            'per_page' => self::PER_PAGE,
            // Mehr Seiten, solange irgendeine Firma noch weitere Kampagnen hat.
            'has_more' => [] !== array_filter($totals, static fn (int $total): bool => $total > $page * self::PER_PAGE),
            'errors' => $errors,
        ]]);
    }

    #[Route('/operations-api/newsletter/lists/{connectionId}', name: 'superadmin_portal_newsletter_lists', requirements: ['connectionId' => '\d+'], methods: ['GET'])]
    public function lists(Request $request, int $connectionId): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);

        try {
            $lists = $this->listmonk->forConnection($connection)->lists();

            return $this->json(['data' => array_map(static fn (array $list): array => [
                'id' => (int) ($list['id'] ?? 0),
                'name' => (string) ($list['name'] ?? ''),
                'type' => (string) ($list['type'] ?? ''),
                'optin' => (string) ($list['optin'] ?? ''),
            ], $lists)]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/campaigns/{connectionId}/{id}', name: 'superadmin_portal_newsletter_campaign_get', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['GET'])]
    public function campaignGet(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);

        try {
            $campaign = $this->listmonk->forConnection($connection)->campaign($id);

            return $this->json(['data' => $this->serializeCampaignDetail($connection, $campaign)]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/campaigns', name: 'superadmin_portal_newsletter_campaign_create', methods: ['POST'])]
    public function campaignCreate(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['message' => 'Invalid request body'], 400);
        }

        $connection = $this->findConnection((int) ($data['connection_id'] ?? 0));
        $api = $this->listmonk->forConnection($connection);

        $name = trim((string) ($data['name'] ?? ''));
        $subject = trim((string) ($data['subject'] ?? ''));
        if ('' === $name || '' === $subject) {
            return $this->json(['message' => 'Name und Betreff sind erforderlich.'], 400);
        }

        $type = (string) ($data['type'] ?? 'regular');
        $contentType = (string) ($data['content_type'] ?? 'richtext');
        if (!in_array($type, ['regular', 'optin'], true) || !$this->isValidContentType($contentType) || 'visual' === $contentType) {
            return $this->json(['message' => 'Ungültiger Kampagnentyp oder Inhaltstyp.'], 400);
        }

        try {
            $lists = $this->validatedListIds($api, $data['lists'] ?? []);
            if ($lists instanceof JsonResponse) {
                return $lists;
            }

            $sendAt = $this->normalizeSendAt($data['send_at'] ?? null);
            if ($sendAt instanceof JsonResponse) {
                return $sendAt;
            }

            $campaignData = [
                'name' => $name,
                'subject' => $subject,
                'lists' => $lists,
                'type' => $type,
                'content_type' => $contentType,
                'body' => (string) ($data['body'] ?? ''),
                'messenger' => 'email',
            ];
            if ('' !== trim((string) ($data['from_email'] ?? ''))) {
                $campaignData['from_email'] = trim((string) $data['from_email']);
            }
            if (null !== $sendAt) {
                $campaignData['send_at'] = $sendAt;
            }
            if (isset($data['template_id']) && (int) $data['template_id'] > 0) {
                $campaignData['template_id'] = (int) $data['template_id'];
            }
            if (isset($data['altbody'])) {
                $campaignData['altbody'] = (string) $data['altbody'];
            }
            if (isset($data['tags']) && is_array($data['tags'])) {
                $campaignData['tags'] = $this->normalizeTags($data['tags']);
            }

            $campaign = $api->createCampaign($campaignData);

            return $this->json(['data' => $this->serializeCampaignDetail($connection, $campaign)], 201);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/campaigns/{connectionId}/{id}', name: 'superadmin_portal_newsletter_campaign_update', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['PUT'])]
    public function campaignUpdate(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['message' => 'Invalid request body'], 400);
        }

        $api = $this->listmonk->forConnection($connection);
        try {
            $existing = $api->campaign($id);
            $listIds = array_key_exists('lists', $data)
                ? $this->validatedListIds($api, $data['lists'])
                : $this->campaignListIds($existing);
            if ($listIds instanceof JsonResponse) {
                return $listIds;
            }

            $name = trim((string) ($data['name'] ?? $existing['name'] ?? ''));
            $subject = trim((string) ($data['subject'] ?? $existing['subject'] ?? ''));
            if ('' === $name || '' === $subject) {
                return $this->json(['message' => 'Name und Betreff sind erforderlich.'], 400);
            }

            $type = (string) ($data['type'] ?? $existing['type'] ?? 'regular');
            $contentType = (string) ($data['content_type'] ?? $existing['content_type'] ?? 'richtext');
            if (!in_array($type, ['regular', 'optin'], true) || !$this->isValidContentType($contentType)) {
                return $this->json(['message' => 'Ungültiger Kampagnentyp oder Inhaltstyp.'], 400);
            }

            if ('visual' === ($existing['content_type'] ?? null) && array_key_exists('body', $data)) {
                return $this->json(['message' => 'Visuelle Kampagneninhalte bitte im Listmonk-Editor bearbeiten.'], 400);
            }

            $sendAt = $this->normalizeSendAt(array_key_exists('send_at', $data) ? $data['send_at'] : ($existing['send_at'] ?? null));
            if ($sendAt instanceof JsonResponse) {
                return $sendAt;
            }

            $templateId = array_key_exists('template_id', $data)
                ? (null === $data['template_id'] || '' === $data['template_id'] ? null : (int) $data['template_id'])
                : ($existing['template_id'] ?? null);
            if (null !== $templateId && $templateId <= 0) {
                return $this->json(['message' => 'Ungültige Vorlagen-ID.'], 400);
            }

            $campaignData = [
                'name' => $name,
                'subject' => $subject,
                'lists' => $listIds,
                'from_email' => (string) ($data['from_email'] ?? $existing['from_email'] ?? ''),
                'type' => $type,
                'content_type' => $contentType,
                'body' => (string) ($data['body'] ?? $existing['body'] ?? ''),
                'body_source' => 'visual' === $contentType ? ($existing['body_source'] ?? null) : null,
                'altbody' => (string) ($data['altbody'] ?? $existing['altbody'] ?? ''),
                'send_at' => $sendAt,
                'messenger' => (string) ($existing['messenger'] ?? 'email'),
                'template_id' => $templateId,
                'tags' => is_array($data['tags'] ?? null) ? $this->normalizeTags($data['tags']) : ($existing['tags'] ?? []),
                'headers' => $existing['headers'] ?? [],
                'attribs' => (object) ($existing['attribs'] ?? []),
            ];
            $campaign = $api->updateCampaign($id, $campaignData);

            return $this->json(['data' => $this->serializeCampaignDetail($connection, $campaign)]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/campaigns/{connectionId}/{id}/status', name: 'superadmin_portal_newsletter_campaign_status', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['PUT'])]
    public function campaignStatus(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['message' => 'Invalid request body'], 400);
        }

        $targetStatus = (string) ($data['status'] ?? '');
        $api = $this->listmonk->forConnection($connection);
        try {
            $campaign = $api->campaign($id);
            $currentStatus = (string) ($campaign['status'] ?? '');
            $transitions = [
                'draft' => ['scheduled', 'running'],
                'scheduled' => ['draft'],
                'running' => ['paused', 'cancelled'],
                'paused' => ['running'],
            ];
            if (!in_array($targetStatus, $transitions[$currentStatus] ?? [], true)) {
                return $this->json(['message' => sprintf('Statuswechsel von "%s" nach "%s" ist nicht erlaubt.', $currentStatus, $targetStatus)], 400);
            }
            if ('running' === $targetStatus && true !== ($data['confirm_send'] ?? false)) {
                return $this->json(['message' => 'Sofortversand muss ausdrücklich bestätigt werden.'], 400);
            }
            if ('scheduled' === $targetStatus) {
                $sendAt = $campaign['send_at'] ?? null;
                if (!is_string($sendAt) || '' === $sendAt) {
                    return $this->json(['message' => 'Zum Planen muss ein zukünftiger Versandzeitpunkt gesetzt sein.'], 400);
                }
                try {
                    $scheduledAt = new \DateTimeImmutable($sendAt);
                } catch (\DateMalformedStringException) {
                    return $this->json(['message' => 'Ungültiger Versandzeitpunkt.'], 400);
                }
                if ($scheduledAt <= new \DateTimeImmutable()) {
                    return $this->json(['message' => 'Zum Planen muss ein zukünftiger Versandzeitpunkt gesetzt sein.'], 400);
                }
            }

            $updated = $api->updateCampaignStatus($id, $targetStatus);

            return $this->json(['data' => $this->serializeCampaignDetail($connection, $updated)]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/campaigns/{connectionId}/{id}/preview', name: 'superadmin_portal_newsletter_campaign_preview', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['GET'])]
    public function campaignPreview(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);

        try {
            return $this->json(['data' => ['html' => $this->listmonk->forConnection($connection)->campaignPreview($id)]]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/templates', name: 'superadmin_portal_newsletter_templates', methods: ['GET'])]
    public function templates(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $items = [];
        $errors = [];
        foreach ($this->connectionsFor($request) as $connection) {
            try {
                $templates = $this->listmonk->forConnection($connection)->templates();
            } catch (ListmonkApiException $exception) {
                $errors[] = $this->error($connection, $exception);
                continue;
            }

            foreach ($templates as $template) {
                $items[] = [
                    'id' => (int) ($template['id'] ?? 0),
                    'connection_id' => $connection->getId(),
                    'company_id' => $connection->getFirma()?->getId(),
                    'company_name' => $connection->getFirma()?->getName(),
                    'name' => (string) ($template['name'] ?? ''),
                    'type' => (string) ($template['type'] ?? ''),
                    'subject' => (string) ($template['subject'] ?? ''),
                    'is_default' => (bool) ($template['is_default'] ?? false),
                    'created_at' => (string) ($template['created_at'] ?? ''),
                    'updated_at' => (string) ($template['updated_at'] ?? ''),
                ];
            }
        }

        return $this->json(['data' => ['items' => $items, 'errors' => $errors]]);
    }

    #[Route('/operations-api/newsletter/templates/{connectionId}/{id}/preview', name: 'superadmin_portal_newsletter_template_preview', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['GET'])]
    public function templatePreview(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);

        try {
            return $this->json(['data' => ['html' => $this->listmonk->forConnection($connection)->templatePreview($id)]]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }
    #[Route('/operations-api/newsletter/templates/{connectionId}/{id}', name: 'superadmin_portal_newsletter_template_get', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['GET'])]
    public function templateGet(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);

        try {
            $template = $this->listmonk->forConnection($connection)->getTemplate($id);
            return $this->json(['data' => [
                'id' => $template['id'],
                'name' => $template['name'],
                'subject' => $template['subject'] ?? '',
                'body' => $template['body'],
                'type' => $template['type'],
                'is_default' => $template['is_default'] ?? false,
                'connection_id' => $connectionId,
            ]]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    #[Route('/operations-api/newsletter/templates/{connectionId}/{id}', name: 'superadmin_portal_newsletter_template_update', requirements: ['connectionId' => '\d+', 'id' => '\d+'], methods: ['PUT'])]
    public function templateUpdate(Request $request, int $connectionId, int $id): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->findConnection($connectionId);

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['message' => 'Invalid request body'], 400);
        }

        $updateData = [];
        if (isset($data['name'])) $updateData['name'] = trim((string) $data['name']);
        if (isset($data['subject'])) $updateData['subject'] = trim((string) $data['subject']);
        if (isset($data['body'])) $updateData['body'] = (string) $data['body'];
        if (isset($data['type'])) $updateData['type'] = (string) $data['type'];

        if (empty($updateData)) {
            return $this->json(['message' => 'No fields to update'], 400);
        }

        try {
            $template = $this->listmonk->forConnection($connection)->updateTemplate($id, $updateData);
            return $this->json(['data' => [
                'id' => $template['id'],
                'name' => $template['name'],
                'subject' => $template['subject'] ?? '',
                'body' => $template['body'],
                'type' => $template['type'],
                'is_default' => $template['is_default'] ?? false,
                'connection_id' => $connectionId,
            ]]);
        } catch (ListmonkApiException $exception) {
            return $this->json($this->error($connection, $exception), 502);
        }
    }

    /** Wie OperationsDataController: nur im Superadmin-System oder im Superadmin-Portal. */
    private function assertOperationsRequest(Request $request): void
    {
        if (SystemType::SUPERADMIN === (string) $request->attributes->get('_brand_system_type', '')) {
            return;
        }

        $portal = $this->portalRuntimeResolver->requirePortalSystem($request);
        if (Portal::TYPE_SUPERADMIN_PORTAL !== $portal->getPortalType()) {
            throw new NotFoundHttpException('Superadmin operations API not available for this portal.');
        }
    }

    /**
     * @return list<ListmonkConnection>
     */
    private function activeConnections(): array
    {
        return array_values(array_filter(
            $this->connectionRepository->findAllWithFirma(),
            static fn (ListmonkConnection $connection): bool => $connection->isActive() && $connection->isConfigured(),
        ));
    }

    /**
     * Alle aktiven Verbindungen oder nur die der Firma aus ?company=.
     *
     * @return list<ListmonkConnection>
     */
    private function connectionsFor(Request $request): array
    {
        $companyId = $request->query->getInt('company');
        $connections = $this->activeConnections();

        if ($companyId > 0) {
            return array_values(array_filter($connections, static fn (ListmonkConnection $connection): bool => $connection->getFirma()?->getId() === $companyId));
        }

        // Firmen können dieselbe Listmonk-Instanz teilen; sonst erscheinen Kampagnen und Vorlagen je Firma doppelt.
        $seen = [];
        return array_values(array_filter($connections, static function (ListmonkConnection $connection) use (&$seen): bool {
            $key = $connection->getApiBase().'|'.$connection->getApiUser();
            if (isset($seen[$key])) {
                return false;
            }
            $seen[$key] = true;

            return true;
        }));
    }

    private function findConnection(int $id): ListmonkConnection
    {
        foreach ($this->activeConnections() as $connection) {
            if ($connection->getId() === $id) {
                return $connection;
            }
        }

        throw new NotFoundHttpException('Listmonk-Verbindung nicht gefunden.');
    }

    /**
     * @param array<string, mixed> $campaign
     *
     * @return array<string, mixed>
     */
    private function serializeCampaign(ListmonkConnection $connection, array $campaign): array
    {
        return [
            'id' => (int) ($campaign['id'] ?? 0),
            'connection_id' => $connection->getId(),
            'company_id' => $connection->getFirma()?->getId(),
            'company_name' => $connection->getFirma()?->getName(),
            'name' => (string) ($campaign['name'] ?? ''),
            'subject' => (string) ($campaign['subject'] ?? ''),
            'status' => (string) ($campaign['status'] ?? ''),
            'type' => (string) ($campaign['type'] ?? ''),
            'sent' => (int) ($campaign['sent'] ?? 0),
            'to_send' => (int) ($campaign['to_send'] ?? 0),
            'views' => isset($campaign['views']) ? (int) $campaign['views'] : null,
            'clicks' => isset($campaign['clicks']) ? (int) $campaign['clicks'] : null,
            'bounces' => isset($campaign['bounces']) ? (int) $campaign['bounces'] : null,
            'lists' => array_values(array_map(static fn (array $list): string => (string) ($list['name'] ?? ''), array_filter($campaign['lists'] ?? [], 'is_array'))),
            'template_id' => isset($campaign['template_id']) ? (int) $campaign['template_id'] : null,
            'created_at' => (string) ($campaign['created_at'] ?? ''),
            'send_at' => isset($campaign['send_at']) ? (string) $campaign['send_at'] : null,
            'started_at' => isset($campaign['started_at']) ? (string) $campaign['started_at'] : null,
        ];
    }

    /**
     * @param array<string, mixed> $campaign
     *
     * @return array<string, mixed>
     */
    private function serializeCampaignDetail(ListmonkConnection $connection, array $campaign): array
    {
        $result = $this->serializeCampaign($connection, $campaign);
        $result['lists'] = $this->campaignListIds($campaign);
        $result['from_email'] = (string) ($campaign['from_email'] ?? '');
        $result['body'] = (string) ($campaign['body'] ?? '');
        $result['body_source'] = $campaign['body_source'] ?? null;
        $result['altbody'] = (string) ($campaign['altbody'] ?? '');
        $result['content_type'] = (string) ($campaign['content_type'] ?? 'richtext');
        $result['template_id'] = isset($campaign['template_id']) ? (int) $campaign['template_id'] : null;
        $result['tags'] = is_array($campaign['tags'] ?? null) ? array_values($campaign['tags']) : [];

        return $result;
    }

    /**
     * @param array<string, mixed> $campaign
     *
     * @return list<int>
     */
    private function campaignListIds(array $campaign): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn ($list): int => is_array($list) ? (int) ($list['id'] ?? 0) : (int) $list, $campaign['lists'] ?? []),
            static fn (int $id): bool => $id > 0,
        )));
    }

    /**
     * @return list<int>|JsonResponse
     */
    private function validatedListIds(ListmonkService $api, mixed $rawIds): array|JsonResponse
    {
        $ids = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rawId) {
                if (is_int($rawId) || (is_string($rawId) && ctype_digit($rawId))) {
                    $id = (int) $rawId;
                    if ($id > 0) {
                        $ids[] = $id;
                    }
                }
            }
            $ids = array_values(array_unique($ids));
        }
        if ([] === $ids) {
            return $this->json(['message' => 'Bitte mindestens eine Empfängerliste auswählen.'], 400);
        }

        $availableIds = array_map(static fn (array $list): int => (int) ($list['id'] ?? 0), $api->lists());
        if ([] !== array_diff($ids, $availableIds)) {
            return $this->json(['message' => 'Eine ausgewählte Empfängerliste ist nicht verfügbar.'], 400);
        }

        return $ids;
    }

    /**
     * @param array<mixed> $tags
     *
     * @return list<string>
     */
    private function normalizeTags(array $tags): array
    {
        return array_values(array_filter(
            array_map(static fn ($tag): string => is_scalar($tag) ? trim((string) $tag) : '', $tags),
            static fn (string $tag): bool => '' !== $tag,
        ));
    }

    private function isValidContentType(string $contentType): bool
    {
        return in_array($contentType, ['richtext', 'html', 'markdown', 'plain', 'visual'], true);
    }

    private function normalizeSendAt(mixed $value): string|null|JsonResponse
    {
        if (null === $value || '' === trim((string) $value)) {
            return null;
        }

        try {
            return (new \DateTimeImmutable((string) $value))
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format('Y-m-d\TH:i:s\Z');
        } catch (\DateMalformedStringException) {
            return $this->json(['message' => 'Ungültiger Versandzeitpunkt.'], 400);
        }
    }

    /**
     * @return array{company_id: int|null, company_name: string|null, message: string}
     */
    private function error(ListmonkConnection $connection, ListmonkApiException $exception): array
    {
        return [
            'company_id' => $connection->getFirma()?->getId(),
            'company_name' => $connection->getFirma()?->getName(),
            'message' => $exception->getMessage(),
        ];
    }
}
