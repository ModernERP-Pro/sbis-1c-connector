<?php

namespace App\Repository;

use App\Entity\SbisDocument;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SbisDocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SbisDocument::class);
    }

    public function findBySbisId(string $sbisId): ?SbisDocument
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.sbisId = :sbisId')
            ->setParameter('sbisId', $sbisId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByNumber1c(string $number1c): ?SbisDocument
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.number1c = :number1c')
            ->setParameter('number1c', $number1c)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByStatus(string $status, int $limit = 100): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status = :status')
            ->setParameter('status', $status)
            ->orderBy('d.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findPendingForCheck(int $limit = 100): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status IN (:statuses)')
            ->setParameter('statuses', [SbisDocument::STATUS_SENT, SbisDocument::STATUS_DELIVERED])
            ->orderBy('d.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function save(SbisDocument $document, bool $flush = true): void
    {
        $this->getEntityManager()->persist($document);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
