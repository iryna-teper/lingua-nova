<?php

namespace App\Repository;

use App\Entity\Course;
use App\Entity\CourseCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Course>
 */
class CourseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Course::class);
    }

    /**
     * @return Course[]
     */
    public function findPublished(?CourseCategory $category = null, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.category', 'cat')
            ->leftJoin('c.level', 'lvl')
            ->addSelect('cat', 'lvl')
            ->andWhere('c.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('c.createdAt', 'DESC');

        if ($category !== null) {
            $qb->andWhere('c.category = :category')
               ->setParameter('category', $category);
        }

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @param int[] $ids
     * @return array<int, Course>
     */
    public function findPublishedByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var Course[] $courses */
        $courses = $this->createQueryBuilder('c')
            ->andWhere('c.id IN (:ids)')
            ->andWhere('c.isPublished = :published')
            ->setParameter('ids', array_map('intval', $ids))
            ->setParameter('published', true)
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($courses as $course) {
            if ($course->getId() !== null) {
                $indexed[$course->getId()] = $course;
            }
        }

        return $indexed;
    }
}