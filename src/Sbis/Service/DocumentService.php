<?php

namespace App\Sbis\Service;

use App\Entity\SbisDocument;
use App\Repository\SbisDocumentRepository;
use App\Sbis\Client\SbisClientInterface;
use App\Sbis\Dto\UpdDto;
use Psr\Log\LoggerInterface;

class DocumentService
{
    public function __construct(
        private readonly SbisClientInterface $sbisClient,
        private readonly SbisDocumentRepository $documentRepository,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Отправить УПД из 1С в СБИС
     */
    public function sendUpd(UpdDto $upd, string $number1c): array
    {
        $this->logger?->info('Sending UPD to SBIS', ['number_1c' => $number1c]);

        try {
            // Создаём документ в СБИС
            $result = $this->sbisClient->createDocument($upd->toSbisArray());
            $sbisId = $result['id'] ?? null;

            if (null === $sbisId) {
                throw new \RuntimeException('SBIS did not return document ID');
            }

            // Отправляем контрагенту
            $this->sbisClient->sendDocument($sbisId);

            // Сохраняем в БД
            $document = new SbisDocument();
            $document->setSbisId($sbisId);
            $document->setType('upd');
            $document->setNumber1c($number1c);
            $document->setNumberSbis($upd->number);
            $document->setDocumentDate(new \DateTime($upd->date));
            $document->setStatus(SbisDocument::STATUS_SENT);
            $document->setCounterpartyName($upd->counterpartyName);
            $document->setCounterpartyInn($upd->counterpartyInn);
            $document->setSum($upd->totalSum);
            $document->setPayload($upd->toSbisArray());

            $this->documentRepository->save($document);

            $this->logger?->info('UPD sent successfully', ['sbis_id' => $sbisId]);

            return [
                'success' => true,
                'sbis_id' => $sbisId,
                'status' => 'sent',
            ];
        } catch (\Exception $e) {
            $this->logger?->error('Failed to send UPD', [
                'number_1c' => $number1c,
                'error' => $e->getMessage(),
            ]);

            // Сохраняем ошибку
            $document = new SbisDocument();
            $document->setSbisId('ERROR_'.uniqid());
            $document->setType('upd');
            $document->setNumber1c($number1c);
            $document->setStatus(SbisDocument::STATUS_DRAFT);
            $document->setErrorMessage($e->getMessage());
            $document->setPayload($upd->toSbisArray());
            $this->documentRepository->save($document);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Проверить статусы отправленных документов.
     */
    public function checkDocumentStatuses(): array
    {
        $documents = $this->documentRepository->findPendingForCheck(100);
        $results = [
            'checked' => 0,
            'updated' => 0,
            'errors' => [],
        ];

        foreach ($documents as $document) {
            try {
                $status = $this->sbisClient->getDocumentStatus($document->getSbisId());
                $newStatus = $this->mapSbisStatus($status['status'] ?? 'UNKNOWN');

                if ($newStatus !== $document->getStatus()) {
                    $document->setStatus($newStatus);
                    $this->documentRepository->save($document);
                    ++$results['updated'];

                    $this->logger?->info('Document status updated', [
                        'sbis_id' => $document->getSbisId(),
                        'old_status' => $document->getStatus(),
                        'new_status' => $newStatus,
                    ]);
                }

                ++$results['checked'];
            } catch (\Exception $e) {
                $results['errors'][] = [
                    'sbis_id' => $document->getSbisId(),
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Получить входящие документы из СБИС и создать в 1С
     */
    public function fetchIncomingDocuments(): array
    {
        $result = $this->sbisClient->getDocuments([
            'type' => 'income',
            'dateFrom' => (new \DateTime('-7 days'))->format('Y-m-d'),
        ]);

        $documents = [];
        foreach ($result['documents'] ?? [] as $docData) {
            $documents[] = [
                'sbis_id' => $docData['id'],
                'number' => $docData['number'],
                'date' => $docData['date'],
                'counterparty' => $docData['contragentName'] ?? '',
                'sum' => $docData['sum'] ?? 0,
                'status' => $docData['status'] ?? '',
            ];
        }

        return $documents;
    }

    private function mapSbisStatus(string $sbisStatus): string
    {
        return match ($sbisStatus) {
            'Доставлено', 'delivered' => SbisDocument::STATUS_DELIVERED,
            'Документооборот завершён', 'signed', 'completed' => SbisDocument::STATUS_SIGNED,
            'Отказано в подписи', 'rejected' => SbisDocument::STATUS_REJECTED,
            'Аннулирован', 'revoked' => SbisDocument::STATUS_REVOKED,
            default => SbisDocument::STATUS_SENT,
        };
    }
}
