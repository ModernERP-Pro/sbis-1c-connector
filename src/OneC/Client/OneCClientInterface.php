<?php

namespace App\OneC\Client;

interface OneCClientInterface
{
    /**
     * Получить реализации товаров из 1С за период.
     *
     * @return array ['number' => 'РТ-001', 'date' => '2026-08-11', 'counterparty_inn' => '7701234567', ...]
     */
    public function getRealizations(\DateTimeInterface $from, \DateTimeInterface $to): array;

    /**
     * Получить детали реализации по номеру.
     */
    public function getRealizationByNumber(string $number): ?array;

    /**
     * Обновить статус документа в 1С (после подписания в СБИС).
     */
    public function updateDocumentStatus(string $number, string $status, ?string $sbisId = null): array;
}
