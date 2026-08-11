<?php

namespace App\Sbis\Client;

interface SbisClientInterface
{
    public function authenticate(): array;

    public function getDocuments(array $filters = []): array;

    public function createDocument(array $document): array;

    public function sendDocument(string $documentId): array;

    public function getDocumentStatus(string $documentId): array;

    public function getDocumentFile(string $documentId): string;

    public function getCounterparties(array $filters = []): array;

    public function getOrganization(): array;
}
