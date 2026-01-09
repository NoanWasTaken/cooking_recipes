<?php

namespace App\Repository;

use App\Entity\Recipes;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Recipes>
 */
class RecipesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Recipes::class);
    }

    /**
     * Search recipes by name, ingredient name, or author name
     */
    public function search(?string $query): array
    {
        if (empty($query)) {
            return $this->findAll();
        }

        return $this->createQueryBuilder('r')
            ->leftJoin('r.ingredients', 'i')
            ->leftJoin('r.author', 'a')
            ->where('LOWER(r.name) LIKE LOWER(:query)')
            ->orWhere('LOWER(i.name) LIKE LOWER(:query)')
            ->orWhere('LOWER(a.firstName) LIKE LOWER(:query)')
            ->orWhere('LOWER(a.lastName) LIKE LOWER(:query)')
            ->orWhere('LOWER(CONCAT(a.firstName, \' \', a.lastName)) LIKE LOWER(:query)')
            ->setParameter('query', '%' . $query . '%')
            ->distinct()
            ->orderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
