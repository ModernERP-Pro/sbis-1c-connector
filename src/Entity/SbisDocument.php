<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'sbis_document')]
#[ORM\Index(columns: ['sbis_id'], name: 'idx_sbis_id')]
#[ORM\Index(columns: ['status'], name: 'idx_status')]
#[ORM\Index(columns: ['number_1c'], name: 'idx_number_1c')]
class SbisDocument
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REVOKED = 'revoked';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100, nullable: false)]
    private string $sbisId;

    #[ORM\Column(type: 'string', length: 50, nullable: false)]
    private string $type;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $number1c = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $numberSbis = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $documentDate = null;

    #[ORM\Column(type: 'string', length: 50, nullable: false)]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $counterpartyName = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $counterpartyInn = null;

    #[ORM\Column(type: 'decimal', precision: 15, scale: 2, nullable: true)]
    private ?string $sum = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $payload = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSbisId(): string
    {
        return $this->sbisId;
    }

    public function setSbisId(string $sbisId): void
    {
        $this->sbisId = $sbisId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getNumber1c(): ?string
    {
        return $this->number1c;
    }

    public function setNumber1c(?string $number1c): void
    {
        $this->number1c = $number1c;
    }

    public function getNumberSbis(): ?string
    {
        return $this->numberSbis;
    }

    public function setNumberSbis(?string $numberSbis): void
    {
        $this->numberSbis = $numberSbis;
    }

    public function getDocumentDate(): ?\DateTimeInterface
    {
        return $this->documentDate;
    }

    public function setDocumentDate(?\DateTimeInterface $documentDate): void
    {
        $this->documentDate = $documentDate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getCounterpartyName(): ?string
    {
        return $this->counterpartyName;
    }

    public function setCounterpartyName(?string $counterpartyName): void
    {
        $this->counterpartyName = $counterpartyName;
    }

    public function getCounterpartyInn(): ?string
    {
        return $this->counterpartyInn;
    }

    public function setCounterpartyInn(?string $counterpartyInn): void
    {
        $this->counterpartyInn = $counterpartyInn;
    }

    public function getSum(): ?float
    {
        return null !== $this->sum ? (float) $this->sum : null;
    }

    public function setSum(?float $sum): void
    {
        $this->sum = null !== $sum ? (string) $sum : null;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): void
    {
        $this->errorMessage = $errorMessage;
    }

    public function getPayload(): ?array
    {
        return $this->payload;
    }

    public function setPayload(?array $payload): void
    {
        $this->payload = $payload;
    }
}
