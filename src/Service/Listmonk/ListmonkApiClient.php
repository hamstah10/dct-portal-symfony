<?php

namespace App\Service\Listmonk;

use App\Entity\ListmonkConnection;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * HTTP-Client für die Listmonk-API einer Firma (https://listmonk.app/docs/apis/apis/).
 * Wird über ListmonkService::forConnection() erzeugt, nicht per Autowiring.
 */
final class ListmonkApiClient
{
    private const TIMEOUT = 20;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ListmonkConnection $connection,
    ) {
    }

    public function getConnection(): ListmonkConnection
    {
        return $this->connection;
    }

    public function getBaseUrl(): string
    {
        return rtrim($this->connection->getApiBase(), '/');
    }

    /**
     * Listmonk antwortet mit {"data": …}; zurückgegeben wird der Inhalt von "data".
     *
     * @return array<mixed>
     */
    public function requestJson(string $method, string $path, array $options = []): array
    {
        [$statusCode, $content, $url] = $this->send($method, $path, $options, 'application/json');

        $decoded = '' === trim($content) ? [] : json_decode($content, true);

        if (!is_array($decoded)) {
            throw new ListmonkApiException('Listmonk API lieferte kein gültiges JSON.', $statusCode, $this->truncate($content), $url);
        }

        $data = $decoded['data'] ?? $decoded;

        return is_array($data) ? $data : ['value' => $data];
    }

    /**
     * Roher Antwort-Body, z. B. das gerenderte HTML der Vorschau-Endpunkte (/campaigns/{id}/preview).
     */
    public function requestRaw(string $method, string $path, array $options = []): string
    {
        return $this->send($method, $path, $options, 'text/html, */*')[1];
    }

    /**
     * @return array{0: int, 1: string, 2: string} Statuscode, Body, URL
     */
    private function send(string $method, string $path, array $options, string $accept): array
    {
        $url = $this->getBaseUrl() . '/api/' . ltrim($path, '/');

        if (!$this->connection->isConfigured()) {
            throw new ListmonkApiException('Listmonk-Verbindung ist unvollständig (URL, Benutzer oder Token fehlt).', 0, null, $url);
        }

        $user = $this->connection->getApiUser();
        $token = (string) $this->connection->getApiToken();

        $headers = is_array($options['headers'] ?? null) ? $options['headers'] : [];
        $headers['Accept'] = $accept;
        if (ListmonkConnection::AUTH_BASIC === $this->connection->getAuthType()) {
            $options['auth_basic'] = [$user, $token];
        } else {
            $headers['Authorization'] = sprintf('token %s:%s', $user, $token);
        }
        $options['headers'] = $headers;
        $options['timeout'] ??= self::TIMEOUT;

        try {
            $response = $this->httpClient->request($method, $url, $options);
            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            throw new ListmonkApiException('Listmonk nicht erreichbar: ' . $exception->getMessage(), 0, null, $url);
        }

        if ($statusCode >= 400) {
            $decoded = json_decode($content, true);
            $message = is_array($decoded) && is_string($decoded['message'] ?? null)
                ? $decoded['message']
                : sprintf('Listmonk API Fehler (%d).', $statusCode);

            throw new ListmonkApiException($message, $statusCode, $this->truncate($content), $url);
        }

        return [$statusCode, $content, $url];
    }

    private function truncate(string $value, int $maxLength = 2000): string
    {
        return strlen($value) <= $maxLength ? $value : substr($value, 0, $maxLength) . '... [truncated]';
    }
}
