<?php

namespace App\Sbis\Dto;

class DocumentDto
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $number,
        public readonly string $date,
        public readonly string $status,
        public readonly ?string $counterpartyName = null,
        public readonly ?string $counterpartyInn = null,
        public readonly ?float $sum = null,
        public readonly ?string $comment = null,
        public readonly ?array $attachments = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? '',
            type: $data['type'] ?? '',
            number: $data['number'] ?? '',
            date: $data['date'] ?? '',
            status: $data['status'] ?? 'UNKNOWN',
            counterpartyName: $data['contragentName'] ?? null,
            counterpartyInn: $data['contragentInn'] ?? null,
            sum: isset($data['sum']) ? (float) $data['sum'] : null,
            comment: $data['comment'] ?? null,
            attachments: $data['attachments'] ?? null,
        );
    }
}
