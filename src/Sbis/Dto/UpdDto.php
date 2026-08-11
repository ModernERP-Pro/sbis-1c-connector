<?php

namespace App\Sbis\Dto;

/**
 * Универсальный Передаточный Документ (УПД).
 */
class UpdDto
{
    public function __construct(
        public readonly string $number,
        public readonly string $date,
        public readonly string $counterpartyInn,
        public readonly string $counterpartyName,
        public readonly array $items,
        public readonly float $totalSum,
        public readonly float $totalVat,
        public readonly ?string $comment = null,
    ) {
    }

    public function toSbisArray(): array
    {
        return [
            'documentType' => 'upd',
            'number' => $this->number,
            'date' => $this->date,
            'contragent' => [
                'name' => $this->counterpartyName,
                'inn' => $this->counterpartyInn,
            ],
            'items' => array_map(fn (array $item) => [
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'sum' => $item['sum'],
                'vatRate' => $item['vat_rate'] ?? '20%',
            ], $this->items),
            'sum' => $this->totalSum,
            'vatSum' => $this->totalVat,
            'comment' => $this->comment,
        ];
    }
}
