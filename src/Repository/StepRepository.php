<?php

namespace App\Repository;

use App\Entity\MiniProject;
use App\Entity\Step;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Step>
 */
class StepRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Step::class);
    }

    /**
     * The position that puts a new step at the end of the project.
     */
    public function nextPosition(MiniProject $project): int
    {
        $max = $this->createQueryBuilder('s')
            ->select('MAX(s.position)')
            ->andWhere('s.miniProject = :project')
            ->setParameter('project', $project)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $max + 1;
    }

    /**
     * The step just before ($up = true) or just after the given step, in the same project.
     */
    public function findNeighbor(Step $step, bool $up): ?Step
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.miniProject = :project')
            ->andWhere($up ? 's.position < :position' : 's.position > :position')
            ->setParameter('project', $step->getMiniProject())
            ->setParameter('position', $step->getPosition())
            ->orderBy('s.position', $up ? 'DESC' : 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
