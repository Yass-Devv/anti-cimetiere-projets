<?php

namespace App\Repository;

use App\Entity\MiniProject;
use App\Entity\Theme;
use App\Entity\User;
use App\Enum\MiniProjectStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MiniProject>
 */
class MiniProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MiniProject::class);
    }

    /**
     * Active projects come first, then paused ones, then finished and
     * abandoned ones. Inside each group, the last updated project comes first.
     *
     * @return list<MiniProject>
     */
    public function findForOwner(User $owner, ?MiniProjectStatus $status = null, ?Theme $theme = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('t', 's', 'b')
            ->join('p.theme', 't')
            ->leftJoin('p.steps', 's')
            ->leftJoin('p.blockers', 'b')
            ->addSelect('CASE WHEN p.status = :active THEN 0 WHEN p.status = :paused THEN 1 ELSE 2 END AS HIDDEN statusOrder')
            ->andWhere('p.owner = :owner')
            ->setParameter('owner', $owner)
            ->setParameter('active', MiniProjectStatus::Active)
            ->setParameter('paused', MiniProjectStatus::Paused)
            ->orderBy('statusOrder', 'ASC')
            ->addOrderBy('p.updatedAt', 'DESC');

        if (null !== $status) {
            $qb->andWhere('p.status = :status')->setParameter('status', $status);
        }

        if (null !== $theme) {
            $qb->andWhere('p.theme = :theme')->setParameter('theme', $theme);
        }

        return $qb->getQuery()->getResult();
    }

    public function countActiveForOwner(User $owner): int
    {
        return $this->count(['owner' => $owner, 'status' => MiniProjectStatus::Active]);
    }
}
