<?php

namespace App\Repository;

use App\Entity\Theme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Theme>
 */
class ThemeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Theme::class);
    }

    /**
     * Counts the projects of all users in each theme, for the admin page.
     *
     * @return list<array{theme: Theme, projectCount: int}>
     */
    public function findAllWithProjectCount(): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t AS theme', 'COUNT(p.id) AS projectCount')
            ->leftJoin('t.miniProjects', 'p')
            ->groupBy('t.id')
            ->orderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(static fn (array $row): array => ['theme' => $row['theme'], 'projectCount' => (int) $row['projectCount']], $rows);
    }
}
