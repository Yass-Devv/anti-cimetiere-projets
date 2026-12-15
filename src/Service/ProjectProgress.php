<?php

namespace App\Service;

/**
 * The progress of one project, as ProjectProgressService computes it.
 */
final readonly class ProjectProgress
{
    public function __construct(
        public int $doneSteps,
        public int $totalSteps,
        public int $percent,
        public int $openBlockers,
    ) {
    }

    public function isBlocked(): bool
    {
        return $this->openBlockers > 0;
    }
}
