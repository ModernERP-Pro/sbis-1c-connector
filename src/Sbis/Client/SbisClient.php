<?php

namespace App\Sbis\Client;

use App\Sbis\Exception\SbisApiException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SbisClient implements SbisClientInterface
{
    private HttpClientInterface $httpClient;
    private ?string $accessToken = null;
    private ?string $refreshToken = null;

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $appClientId,
        private readonly string $appSecret,
        private readonly string $baseUri = 'https://api.sbis.ru',
        private readonly string $authUri = 'https://online.sbis.ru/oauth/service/',
        private readonly int $retryMaxAttempts = 3,
        private readonly int $retryDelayMs = 1000,
        private readonly ?LoggerInterface $logger = null,
    ) {
        $this->httpClient = HttpClient::create([
            'base_uri' => $this->baseUri,
            'timeout' => 60,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * OAuth2 аутентификация по сертификату/паролю.
     */
    public function authenticate(): array
    {
        $response = $this->httpClient->request('POST', $this->authUri, [
            'json' => [
                'app_client_id' => $this->appClientId,
                'app_secret' => $this->appSecret,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'secret_key' => $this->clientSecret,
            ],
        ]);

        $data = $response->toArray();

        $this->accessToken = $data['access_token'] ?? null;
        $this->refreshToken = $data['refresh_token'] ?? null;

        if (null === $this->accessToken) {
            throw new SbisApiException('Failed to authenticate: no access_token in response');
        }

        $this->logger?->info('SBIS authenticated');

        return $data;
    }

    /**
     * Список документов.
     */
    public function getDocuments(array $filters = []): array
    {
        $endpoint = '/online/documents/list';
        if (!empty($filters)) {
            $endpoint .= '?'.http_build_query($filters);
        }

        return $this->request('GET', $endpoint);
    }

    /**
     * Создание документа (УПД, счёт, акт).
     */
    public function createDocument(array $document): array
    {
        return $this->request('POST', '/online/documents/create', $document);
    }

    /**
     * Отправка документа контрагенту.
     */
    public function sendDocument(string $documentId): array
    {
        return $this->request('POST', '/online/documents/send', [
            'documentId' => $documentId,
        ]);
    }

    /**
     * Получение статуса документа.
     */
    public function getDocumentStatus(string $documentId): array
    {
        return $this->request('GET', sprintf('/online/documents/status?id=%s', $documentId));
    }

    /**
     * Скачать файл документа (PDF/XML).
     */
    public function getDocumentFile(string $documentId): string
    {
        $response = $this->httpClient->request('GET', sprintf('/online/documents/file?id=%s', $documentId), [
            'headers' => ['X-SBISAccessToken' => $this->getToken()],
        ]);

        return $response->getContent();
    }

    /**
     * Список контрагентов.
     */
    public function getCounterparties(array $filters = []): array
    {
        $endpoint = '/online/persons/list';
        if (!empty($filters)) {
            $endpoint .= '?'.http_build_query($filters);
        }

        return $this->request('GET', $endpoint);
    }

    /**
     * Информация об организации.
     */
    public function getOrganization(): array
    {
        return $this->request('GET', '/online/organization');
    }

    private function getToken(): string
    {
        if (null === $this->accessToken) {
            $this->authenticate();
        }

        return $this->accessToken;
    }

    private function request(string $method, string $endpoint, ?array $payload = null): array
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= $this->retryMaxAttempts; ++$attempt) {
            try {
                $options = [
                    'headers' => ['X-SBISAccessToken' => $this->getToken()],
                ];

                if (null !== $payload) {
                    $options['json'] = $payload;
                }

                $this->logger?->debug('SBIS API request', [
                    'method' => $method,
                    'endpoint' => $endpoint,
                    'attempt' => $attempt,
                ]);

                $response = $this->httpClient->request($method, $endpoint, $options);
                $statusCode = $response->getStatusCode();
                $content = $response->toArray(false);

                if ($statusCode >= 200 && $statusCode < 300) {
                    return $content;
                }

                // 401 — токен протух, обновляем и retry
                if (401 === $statusCode) {
                    $this->authenticate();
                    if ($attempt < $this->retryMaxAttempts) {
                        continue;
                    }
                }

                throw new SbisApiException(sprintf('HTTP %d: %s', $statusCode, json_encode($content)), $statusCode, $content);
            } catch (SbisApiException $e) {
                $lastException = $e;
                if ($attempt < $this->retryMaxAttempts) {
                    usleep($this->retryDelayMs * 1000);
                }
            }
        }

        throw new SbisApiException(sprintf('Failed after %d attempts: %s', $this->retryMaxAttempts, $lastException?->getMessage()), $lastException?->getHttpCode(), null, $lastException);
    }
}
