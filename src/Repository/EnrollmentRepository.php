<?php

namespace App\Repository;

use App\Entity\Enrollment;
use App\Enum\EnrollmentStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Enrollment>
 */
class EnrollmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Enrollment::class);
    }

    /**
     * @return array{total: int, paid: int, cancelled: int, revenue: float}
     */
    public function getStats(): array
    {
        $row = $this->createQueryBuilder('e')
            ->select(
                'COUNT(e.id) AS total',
                'SUM(CASE WHEN e.status = :cancelled THEN 1 ELSE 0 END) AS cancelled',
                'SUM(CASE WHEN e.status != :cancelled THEN 1 ELSE 0 END) AS paid',
                'SUM(CASE WHEN e.status != :cancelled THEN e.price ELSE 0 END) AS revenue'
            )
            ->setParameter('cancelled', EnrollmentStatus::Cancelled->value)
            ->getQuery()
            ->getSingleResult();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'paid' => (int) ($row['paid'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
            'revenue' => (float) ($row['revenue'] ?? 0.0),
        ];
    }
//filtrage des inscriptions dans l'admin
    public function createAdminFilterQueryBuilder(string $statusFilter = '', string $search = ''): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.user', 'u')
            ->leftJoin('e.course', 'c')
            ->addSelect('u', 'c');

        if ($statusFilter === EnrollmentStatus::Paid->value) {
            $qb->andWhere('e.status != :cancelled')
               ->setParameter('cancelled', EnrollmentStatus::Cancelled->value);
        } elseif ($statusFilter === EnrollmentStatus::Cancelled->value) {
            $qb->andWhere('e.status = :cancelled')
               ->setParameter('cancelled', EnrollmentStatus::Cancelled->value);
        }

        if ($search !== '') {
            $qb->andWhere('e.invoiceNumber LIKE :search OR u.firstName LIKE :search OR u.lastName LIKE :search OR u.email LIKE :search OR c.name LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        return $qb;
    }
}