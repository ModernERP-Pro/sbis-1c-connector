<?php

namespace App\OneC\Client;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OneCClient implements OneCClientInterface
{
    private HttpClientInterface $httpClient;

    public function __construct(
        private readonly string $baseUri,
        private readonly string $username,
        private readonly string $password,
        private readonly string $realizationDocument = 'Document_РеализацияТоваровУслуг',
        private readonly ?LoggerInterface $logger = null,
    ) {
        $this->httpClient = HttpClient::create([
            'base_uri' => $this->baseUri,
            'auth_basic' => [$this->username, $this->password],
            'timeout' => 60,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    public function getRealizations(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $this->logger?->info('1C: Получение реализаций', [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
        ]);

        $fromStr = $from->format('Y-m-d\TH:i:s');
        $toStr = $to->format('Y-m-d\TH:i:s');

        $endpoint = sprintf(
            "/odata/standard.odata/%s/\$odata?\$format=json&\$top=1000&\$filter=Date ge datetime'%s' and Date le datetime'%s'",
            $this->realizationDocument,
            $fromStr,
            $toStr
        );

        $response = $this->httpClient->request('GET', $endpoint);
        $data = $response->toArray();

        $realizations = [];
        foreach ($data['value'] ?? [] as $item) {
            $realizations[] = [
                'number' => $item['Number'] ?? '',
                'date' => $item['Date'] ?? '',
                'counterparty_name' => $item['Контрагент_Наименование'] ?? $item['Counterparty_Name'] ?? '',
                'counterparty_inn' => $item['Контрагент_ИНН'] ?? $item['Counterparty_INN'] ?? '',
                'sum' => $item['СуммаДокумента'] ?? $item['DocumentAmount'] ?? 0,
                'ref_key' => $item['Ref_Key'] ?? '',
            ];
        }

        $this->logger?->info('1C: Получено реализаций', ['count' => count($realizations)]);

        return $realizations;
    }

    public function getRealizationByNumber(string $number): ?array
    {
        $endpoint = sprintf(
            "/odata/standard.odata/%s/\$odata?\$format=json&\$top=1&\$filter=Number eq '%s'",
            $this->realizationDocument,
            $number
        );

        $response = $this->httpClient->request('GET', $endpoint);
        $data = $response->toArray();

        $items = $data['value'] ?? [];
        if (empty($items)) {
            return null;
        }

        $item = $items[0];

        // Получаем строки табличной части "Товары"
        $linesEndpoint = sprintf(
            "/odata/standard.odata/%s_Товары/\$odata?\$format=json&\$filter=Ref_Key eq guid'%s'",
            $this->realizationDocument,
            $item['Ref_Key']
        );

        $linesResponse = $this->httpClient->request('GET', $linesEndpoint);
        $linesData = $linesResponse->toArray();

        $products = [];
        foreach ($linesData['value'] ?? [] as $line) {
            $products[] = [
                'name' => $line['Номенклатура_Наименование'] ?? $line['Product_Name'] ?? '',
                'quantity' => $line['Количество'] ?? $line['Quantity'] ?? 1,
                'price' => $line['Цена'] ?? $line['Price'] ?? 0,
                'sum' => $line['Сумма'] ?? $line['Sum'] ?? 0,
                'vat_rate' => $line['СтавкаНДС'] ?? $line['VATRate'] ?? '20%',
            ];
        }

        return [
            'number' => $item['Number'] ?? '',
            'date' => substr($item['Date'] ?? '', 0, 10),
            'counterparty_name' => $item['Контрагент_Наименование'] ?? $item['Counterparty_Name'] ?? '',
            'counterparty_inn' => $item['Контрагент_ИНН'] ?? $item['Counterparty_INN'] ?? '',
            'sum' => $item['СуммаДокумента'] ?? $item['DocumentAmount'] ?? 0,
            'vat_sum' => $item['СуммаНДС'] ?? $item['VATAmount'] ?? 0,
            'products' => $products,
        ];
    }

    public function updateDocumentStatus(string $number, string $status, ?string $sbisId = null): array
    {
        $this->logger?->info('1C: Обновление статуса документа', [
            'number' => $number,
            'status' => $status,
            'sbis_id' => $sbisId,
        ]);

        // Получаем Ref_Key по номеру
        $endpoint = sprintf(
            "/odata/standard.odata/%s/\$odata?\$format=json&\$top=1&\$filter=Number eq '%s'&\$select=Ref_Key",
            $this->realizationDocument,
            $number
        );

        $response = $this->httpClient->request('GET', $endpoint);
        $data = $response->toArray();

        $refKey = $data['value'][0]['Ref_Key'] ?? null;
        if (null === $refKey) {
            throw new \RuntimeException("Document {$number} not found in 1C");
        }

        // Обновляем статус
        $updateEndpoint = sprintf('/odata/standard.odata/%s(guid"%s")', $this->realizationDocument, $refKey);

        $payload = [
            'СтатусЭДО' => $status,
        ];

        if (null !== $sbisId) {
            $payload['ИдентификаторЭДО'] = $sbisId;
        }

        $response = $this->httpClient->request('PATCH', $updateEndpoint, [
            'json' => $payload,
        ]);

        return $response->toArray();
    }
}
