<?php

namespace App\Service\Listmonk;

use App\Entity\ListmonkConnection;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fachliche Listmonk-Aufrufe (Listen, Abonnenten-Upsert, Kampagnen) für die Verbindung einer Firma.
 * Nutzung: $listmonk->forConnection($connection)->lists()
 */
final class ListmonkService
{
    private ?ListmonkApiClient $client = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function forConnection(ListmonkConnection $connection): self
    {
        $scoped = new self($this->httpClient);
        $scoped->client = new ListmonkApiClient($this->httpClient, $connection);

        return $scoped;
    }

    public function client(): ListmonkApiClient
    {
        return $this->client ?? throw new \LogicException('ListmonkService ohne Verbindung – zuerst forConnection() aufrufen.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lists(): array
    {
        $data = $this->client()->requestJson('GET', '/lists', ['query' => ['per_page' => 'all', 'minimal' => 'true']]);

        return array_values($data['results'] ?? $data);
    }

    /**
     * @return array<string, mixed>
     */
    public function campaigns(int $perPage = 20, int $page = 1, ?string $status = null, ?string $search = null): array
    {
        $query = ['per_page' => $perPage, 'page' => max(1, $page), 'order_by' => 'created_at', 'order' => 'desc', 'no_body' => 'true'];
        if (null !== $status && '' !== $status) {
            $query['status'] = $status;
        }
        if (null !== $search && '' !== trim($search)) {
            $query['query'] = trim($search);
        }

        return $this->client()->requestJson('GET', '/campaigns', ['query' => $query]);
    }

    /**
     * @return array<string, mixed>
     */
    public function campaign(int $id): array
    {
        return $this->client()->requestJson('GET', sprintf('/campaigns/%d', $id));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function createCampaign(array $data): array
    {
        return $this->client()->requestJson('POST', '/campaigns', ['json' => $data]);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function updateCampaign(int $id, array $data): array
    {
        return $this->client()->requestJson('PUT', sprintf('/campaigns/%d', $id), ['json' => $data]);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateCampaignStatus(int $id, string $status): array
    {
        return $this->client()->requestJson('PUT', sprintf('/campaigns/%d/status', $id), ['json' => ['status' => $status]]);
    }

    /** Gerendertes HTML einer Kampagne mit ihrer Vorlage. */
    public function campaignPreview(int $id): string
    {
        return $this->client()->requestRaw('GET', sprintf('/campaigns/%d/preview', $id));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function templates(): array
    {
        $data = $this->client()->requestJson('GET', '/templates', ['query' => ['no_body' => 'true']]);

        return array_values(array_filter($data['results'] ?? $data, 'is_array'));
    }

    /** Gerendertes HTML einer Vorlage mit Platzhalter-Inhalt. */
    public function templatePreview(int $id): string
    {
        return $this->client()->requestRaw('GET', sprintf('/templates/%d/preview', $id));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findSubscriberByEmail(string $email): ?array
    {
        $data = $this->client()->requestJson('GET', '/subscribers', [
            'query' => [
                'query' => sprintf("LOWER(subscribers.email) = '%s'", str_replace("'", "''", mb_strtolower($email))),
                'per_page' => 1,
            ],
        ]);

        $first = $data['results'][0] ?? null;

        return is_array($first) ? $first : null;
    }

    /**
     * Legt einen Abonnenten an oder ergänzt einen bestehenden um die Listen/Attribute.
     * Bestehende Listen bleiben erhalten; abgemeldete (blocklisted) Abonnenten werden nicht verändert.
     *
     * @param int[]                $listIds
     * @param array<string, mixed> $attribs
     *
     * @return array{action: 'created'|'updated'|'blocklisted', id: int|null}
     */
    public function upsertSubscriber(string $email, string $name, array $listIds, array $attribs, bool $preconfirm): array
    {
        $existing = $this->findSubscriberByEmail($email);

        if (null === $existing) {
            $created = $this->client()->requestJson('POST', '/subscribers', ['json' => [
                'email' => $email,
                'name' => '' !== $name ? $name : $email,
                'status' => 'enabled',
                'lists' => array_values($listIds),
                'attribs' => (object) $attribs,
                'preconfirm_subscriptions' => $preconfirm,
            ]]);

            return ['action' => 'created', 'id' => isset($created['id']) ? (int) $created['id'] : null];
        }

        $id = (int) $existing['id'];
        if ('blocklisted' === ($existing['status'] ?? null)) {
            return ['action' => 'blocklisted', 'id' => $id];
        }

        $currentListIds = array_map(
            static fn (array $list): int => (int) $list['id'],
            array_filter($existing['lists'] ?? [], static fn ($list): bool => is_array($list) && 'unsubscribed' !== ($list['subscription_status'] ?? null))
        );

        $this->client()->requestJson('PUT', sprintf('/subscribers/%d', $id), ['json' => [
            'email' => $existing['email'] ?? $email,
            'name' => '' !== $name ? $name : ($existing['name'] ?? $email),
            'status' => $existing['status'] ?? 'enabled',
            'lists' => array_values(array_unique([...$currentListIds, ...$listIds])),
            'attribs' => (object) array_replace(is_array($existing['attribs'] ?? null) ? $existing['attribs'] : [], $attribs),
            'preconfirm_subscriptions' => $preconfirm,
        ]]);

        return ['action' => 'updated', 'id' => $id];
    }

    /**
     * Meldet einen bestehenden Abonnenten von den angegebenen Listen ab. Unbekannte Adressen bleiben folgenlos.
     *
     * @param int[] $listIds
     */
    /**
     * Meldet einen bestehenden Abonnenten von den angegebenen Listen ab. Unbekannte Adressen bleiben folgenlos.
     *
     * @param int[] $listIds
     */
    public function unsubscribeFromLists(string $email, array $listIds): void
    {
        $existing = $this->findSubscriberByEmail($email);
        if (null === $existing) {
            return;
        }

        // If listIds is empty, blocklist the subscriber entirely
        if ([] === $listIds) {
            $this->blocklistSubscriber($email);
            return;
        }

        $this->client()->requestJson('PUT', '/subscribers/lists', ['json' => [
            'ids' => [(int) $existing['id']],
            'action' => 'unsubscribe',
            'target_list_ids' => array_values(array_map('intval', $listIds)),
        ]]);
    }

    /**
     * Setzt einen Abonnenten auf die Blocklist. Damit wird er von allen Listen abgemeldet und kann sich nicht mehr anmelden.
     */
    public function blocklistSubscriber(string $email): void
    {
        $existing = $this->findSubscriberByEmail($email);
        if (null === $existing) {
            return;
        }

        $this->client()->requestJson('PUT', '/subscribers/' . (int) $existing['id'] . '/blocklist', ['json' => ['status' => true]]);
    }

    /**
     * Holt die kompletten Details einer Template inkl. Body.
     */
    public function getTemplate(int $id): array
    {
        return $this->client()->requestJson('GET', sprintf('/templates/%d', $id));
    }

    /**
     * Aktualisiert eine bestehende Template.
     *
     * @param array{name?: string, subject?: string, body?: string, type?: string} $data
     */
    public function updateTemplate(int $id, array $data): array
    {
        return $this->client()->requestJson('PUT', sprintf('/templates/%d', $id), ['json' => $data]);
    }
}
