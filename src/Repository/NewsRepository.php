<?php

namespace App\Repository;

use App\Entity\News;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<News>
 */
class NewsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, News::class);
    }

    /**
     * @return News[]
     */
    public function findLatestPublished(int $limit = 4): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function createPublishedQuery(): Query
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery();
    }
}