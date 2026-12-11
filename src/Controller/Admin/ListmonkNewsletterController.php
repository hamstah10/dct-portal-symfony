<?php

namespace App\Controller\Admin;

use App\Entity\Kunde;
use App\Entity\ListmonkConnection;
use App\Repository\KundeRepository;
use App\Repository\ListmonkConnectionRepository;
use App\Service\Listmonk\ListmonkApiException;
use App\Service\Listmonk\ListmonkService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Newsletter über Listmonk, getrennt je Firma: Jede Firma hat ihre eigene Listmonk-Verbindung
 * (ListmonkConnection). Kunden mit Newsletter-Flag werden in die Listmonk-Instanz ihrer Firma übertragen.
 * Alle Endpunkte erwarten den Parameter "connection" (ID der Verbindung).
 */
final class ListmonkNewsletterController extends AbstractController
{
    private const MAX_BATCH = 100;

    public function __construct(
        private readonly ListmonkService $listmonk,
        private readonly ListmonkConnectionRepository $connectionRepository,
        private readonly KundeRepository $kundeRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** Alle Firmen-Verbindungen für die Auswahl im Admin. */
    #[AdminRoute(path: '/support/newsletter/listmonk/connections', name: 'listmonk_newsletter_connections', options: ['methods' => ['GET']])]
    public function connections(): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => array_map(fn (ListmonkConnection $connection): array => [
                'id' => $connection->getId(),
                'firma' => $connection->getFirma()?->getName(),
                'firmaId' => $connection->getFirma()?->getId(),
                'baseUrl' => $connection->getApiBase(),
                'active' => $connection->isActive(),
                'configured' => $connection->isConfigured(),
                'newsletter' => $this->countNewsletter($connection, false),
            ], $this->connectionRepository->findAllWithFirma()),
        ]);
    }

    #[AdminRoute(path: '/support/newsletter/listmonk/status', name: 'listmonk_newsletter_status', options: ['methods' => ['GET']])]
    public function status(Request $request): JsonResponse
    {
        $connection = $this->resolveConnection($request);
        if ($connection instanceof JsonResponse) {
            return $connection;
        }

        $base = [
            'configured' => $connection->isConfigured(),
            'connected' => false,
            'active' => $connection->isActive(),
            'baseUrl' => $connection->getApiBase(),
            'firma' => $connection->getFirma()?->getName(),
            'defaultListIds' => $connection->getDefaultListIds(),
            'preconfirm' => $connection->isPreconfirm(),
            'lists' => [],
        ];

        if (!$connection->isConfigured()) {
            return $this->json(['success' => true, 'data' => $base]);
        }

        try {
            $lists = $this->listmonk->forConnection($connection)->lists();

            return $this->json([
                'success' => true,
                'data' => array_replace($base, [
                    'connected' => true,
                    'lists' => array_map(static fn (array $list): array => [
                        'id' => (int) ($list['id'] ?? 0),
                        'name' => (string) ($list['name'] ?? ''),
                        'type' => (string) ($list['type'] ?? ''),
                        'optin' => (string) ($list['optin'] ?? ''),
                        'subscriberCount' => isset($list['subscriber_count']) ? (int) $list['subscriber_count'] : null,
                    ], $lists),
                ]),
            ]);
        } catch (ListmonkApiException $exception) {
            return $this->error($exception, $base);
        }
    }

    #[AdminRoute(path: '/support/newsletter/listmonk/stats', name: 'listmonk_newsletter_stats', options: ['methods' => ['GET']])]
    public function stats(Request $request): JsonResponse
    {
        $connection = $this->resolveConnection($request);
        if ($connection instanceof JsonResponse) {
            return $connection;
        }

        return $this->json([
            'success' => true,
            'data' => [
                'total' => (int) $this->firmaKunden($connection)->select('COUNT(k.id)')->getQuery()->getSingleScalarResult(),
                'newsletter' => $this->countNewsletter($connection, false),
                'withEmail' => $this->countNewsletter($connection, true),
                'synced' => (int) $this->firmaKunden($connection)
                    ->select('COUNT(k.id)')
                    ->andWhere('k.listmonkSyncedAt IS NOT NULL')
                    ->getQuery()
                    ->getSingleScalarResult(),
            ],
        ]);
    }

    #[AdminRoute(path: '/support/newsletter/listmonk/campaigns', name: 'listmonk_newsletter_campaigns', options: ['methods' => ['GET']])]
    public function campaigns(Request $request): JsonResponse
    {
        $connection = $this->resolveConnection($request);
        if ($connection instanceof JsonResponse) {
            return $connection;
        }

        try {
            $data = $this->listmonk->forConnection($connection)->campaigns(15);
            $items = array_map(static fn (array $campaign): array => [
                'id' => (int) ($campaign['id'] ?? 0),
                'name' => (string) ($campaign['name'] ?? ''),
                'subject' => (string) ($campaign['subject'] ?? ''),
                'status' => (string) ($campaign['status'] ?? ''),
                'sent' => (int) ($campaign['sent'] ?? 0),
                'toSend' => (int) ($campaign['to_send'] ?? 0),
                'lists' => array_map(static fn ($list): string => is_array($list) ? (string) ($list['name'] ?? '') : '', $campaign['lists'] ?? []),
                'createdAt' => (string) ($campaign['created_at'] ?? ''),
            ], array_values($data['results'] ?? []));

            return $this->json(['success' => true, 'data' => ['items' => $items, 'total' => (int) ($data['total'] ?? count($items))]]);
        } catch (ListmonkApiException $exception) {
            return $this->error($exception);
        }
    }

    /**
     * Synchronisiert einen Block Kunden der Firma (offset/batch). Das Admin-Frontend ruft die Route
     * so lange auf, bis "done" true ist – damit läuft kein Request in einen Timeout.
     */
    #[AdminRoute(path: '/support/newsletter/listmonk/sync', name: 'listmonk_newsletter_sync', options: ['methods' => ['POST']])]
    public function sync(Request $request): JsonResponse
    {
        $payload = json_decode((string) $request->getContent(), true);
        if (!is_array($payload)) {
            $payload = $request->request->all();
        }

        $connection = $this->resolveConnection($request, $payload['connection'] ?? null);
        if ($connection instanceof JsonResponse) {
            return $connection;
        }
        if (!$connection->isActive()) {
            return $this->json(['success' => false, 'message' => 'Die Listmonk-Verbindung dieser Firma ist deaktiviert.'], 400);
        }

        $listIds = array_values(array_filter(array_map('intval', (array) ($payload['listIds'] ?? [])), static fn (int $id): bool => $id > 0));
        if ([] === $listIds) {
            return $this->json(['success' => false, 'message' => 'Bitte mindestens eine Listmonk-Liste wählen.'], 400);
        }

        $offset = max(0, (int) ($payload['offset'] ?? 0));
        $batch = min(self::MAX_BATCH, max(1, (int) ($payload['batch'] ?? 25)));
        $limit = max(0, (int) ($payload['limit'] ?? 0));
        $preconfirm = (bool) ($payload['preconfirm'] ?? $connection->isPreconfirm());

        if ($limit > 0) {
            $batch = min($batch, max(0, $limit - $offset));
        }

        $kunden = $batch > 0
            ? $this->firmaKunden($connection)
                ->andWhere('k.newsletter = :newsletter')
                ->setParameter('newsletter', true)
                ->orderBy('k.id', 'ASC')
                ->setFirstResult($offset)
                ->setMaxResults($batch)
                ->getQuery()
                ->getResult()
            : [];

        $api = $this->listmonk->forConnection($connection);
        $result = ['processed' => 0, 'created' => 0, 'updated' => 0, 'blocklisted' => 0, 'skipped' => 0, 'errors' => []];
        $syncedAt = new \DateTimeImmutable();
        $abort = false;

        foreach ($kunden as $kunde) {
            if (!$kunde instanceof Kunde) {
                continue;
            }
            $result['processed']++;

            $email = trim((string) $kunde->getEmail());
            if ('' === $email || false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result['skipped']++;
                continue;
            }

            try {
                $upsert = $api->upsertSubscriber($email, $this->buildName($kunde), $listIds, $this->buildAttribs($kunde), $preconfirm);
                $result[$upsert['action']]++;
                $kunde->setListmonkSubscriberId($upsert['id']);
                if ('blocklisted' !== $upsert['action']) {
                    $kunde->setListmonkSyncedAt($syncedAt);
                }
            } catch (ListmonkApiException $exception) {
                $result['errors'][] = [
                    'email' => $email,
                    'status' => $exception->getStatusCode(),
                    'message' => $exception->getMessage(),
                ];

                // Auth-/Verbindungsfehler oder Rate-Limit: nicht weiter durch alle Kunden laufen.
                if (in_array($exception->getStatusCode(), [0, 401, 403, 429], true)) {
                    $abort = true;
                    break;
                }
            }
        }

        $this->entityManager->flush();

        $nextOffset = $offset + $result['processed'];
        $total = $this->countNewsletter($connection, false);
        $done = $abort
            || [] === $kunden
            || count($kunden) < $batch
            || ($limit > 0 && $nextOffset >= $limit)
            || $nextOffset >= $total;

        return $this->json([
            'success' => true,
            'data' => $result + [
                'offset' => $offset,
                'nextOffset' => $nextOffset,
                'total' => $limit > 0 ? min($limit, $total) : $total,
                'done' => $done,
                'aborted' => $abort,
            ],
        ]);
    }

    #[AdminRoute(path: '/support/newsletter/listmonk/synced', name: 'listmonk_newsletter_synced', options: ['methods' => ['GET']])]
    public function synced(Request $request): JsonResponse
    {
        $connection = $this->resolveConnection($request);
        if ($connection instanceof JsonResponse) {
            return $connection;
        }

        $limit = max(0, (int) $request->query->get('limit', 200));
        $queryBuilder = $this->firmaKunden($connection)
            ->andWhere('k.listmonkSyncedAt IS NOT NULL')
            ->orderBy('k.listmonkSyncedAt', 'DESC');
        if ($limit > 0) {
            $queryBuilder->setMaxResults($limit);
        }

        $items = [];
        foreach ($queryBuilder->getQuery()->getResult() as $kunde) {
            if (!$kunde instanceof Kunde) {
                continue;
            }
            $items[] = [
                'id' => $kunde->getId(),
                'name' => $this->buildName($kunde),
                'email' => $kunde->getEmail(),
                'subscriberId' => $kunde->getListmonkSubscriberId(),
                'syncedAt' => $kunde->getListmonkSyncedAt()?->format('d.m.Y H:i'),
            ];
        }

        return $this->json(['success' => true, 'data' => ['items' => $items, 'total' => count($items)]]);
    }

    #[AdminRoute(path: '/support/newsletter/listmonk/clear-synced', name: 'listmonk_newsletter_clear_synced', options: ['methods' => ['POST']])]
    public function clearSynced(Request $request): JsonResponse
    {
        $payload = json_decode((string) $request->getContent(), true);
        $connection = $this->resolveConnection($request, is_array($payload) ? ($payload['connection'] ?? null) : null);
        if ($connection instanceof JsonResponse) {
            return $connection;
        }

        $affected = $this->entityManager->createQueryBuilder()
            ->update(Kunde::class, 'k')
            ->set('k.listmonkSyncedAt', ':value')
            ->set('k.listmonkSubscriberId', ':value')
            ->where('k.listmonkSyncedAt IS NOT NULL OR k.listmonkSubscriberId IS NOT NULL')
            ->andWhere('k.firma = :firma')
            ->setParameter('value', null)
            ->setParameter('firma', $connection->getFirma())
            ->getQuery()
            ->execute();

        return $this->json(['success' => true, 'data' => ['cleared' => (int) $affected]]);
    }

    private function resolveConnection(Request $request, mixed $id = null): ListmonkConnection|JsonResponse
    {
        $id = (int) ($id ?? $request->query->get('connection', 0));
        $connection = $id > 0 ? $this->connectionRepository->find($id) : null;

        if (!$connection instanceof ListmonkConnection || null === $connection->getFirma()) {
            return $this->json(['success' => false, 'message' => 'Listmonk-Verbindung nicht gefunden. Bitte eine Firma wählen.'], 404);
        }

        return $connection;
    }

    private function firmaKunden(ListmonkConnection $connection): QueryBuilder
    {
        return $this->kundeRepository->createQueryBuilder('k')
            ->andWhere('k.firma = :firma')
            ->setParameter('firma', $connection->getFirma());
    }

    private function countNewsletter(ListmonkConnection $connection, bool $withEmail): int
    {
        $queryBuilder = $this->firmaKunden($connection)
            ->select('COUNT(k.id)')
            ->andWhere('k.newsletter = :newsletter')
            ->setParameter('newsletter', true);

        if ($withEmail) {
            $queryBuilder->andWhere('k.email IS NOT NULL')->andWhere("k.email <> ''");
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    private function buildName(Kunde $kunde): string
    {
        $person = trim(implode(' ', array_filter([trim((string) $kunde->getVorname()), trim((string) $kunde->getNachname())])));
        $company = trim((string) $kunde->getFirmenname());

        return '' !== $person ? $person : $company;
    }

    /**
     * Attribute stehen in Listmonk-Templates als {{ .Subscriber.Attribs.company }} usw. zur Verfügung.
     *
     * @return array<string, mixed>
     */
    private function buildAttribs(Kunde $kunde): array
    {
        $attribs = [
            'crm_id' => $kunde->getId(),
            'kundennummer' => $kunde->getKundennummer(),
            'first_name' => $kunde->getVorname(),
            'last_name' => $kunde->getNachname(),
            'company' => $kunde->getFirmenname(),
            'phone' => $kunde->getTelefon(),
            'zip' => $kunde->getPlz(),
            'city' => $kunde->getStadt(),
            'country' => $kunde->getLand(),
            'source' => 'tfd-crm',
        ];

        return array_filter($attribs, static fn ($value): bool => null !== $value && '' !== trim((string) $value));
    }

    private function error(ListmonkApiException $exception, array $data = []): JsonResponse
    {
        return $this->json([
            'success' => false,
            'message' => $exception->getMessage(),
            'status' => $exception->getStatusCode(),
            'details' => $exception->getResponseBody(),
            'url' => $exception->getRequestUrl(),
            'data' => $data,
        ], 502);
    }
}
