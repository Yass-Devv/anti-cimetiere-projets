<?php

namespace App\Service;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Entity\Step;
use App\Enum\MiniProjectStatus;
use Twig\Attribute\AsTwigFunction;

/**
 * Computes the progress of a project from its steps: the percentage of
 * steps marked "Fait". A finished project is always at 100 %, even if some
 * steps were never checked.
 */
class ProjectProgressService
{
    #[AsTwigFunction('project_progress')]
    public function getProgress(MiniProject $project): ProjectProgress
    {
        $steps = $project->getSteps();
        $doneSteps = $steps->filter(static fn (Step $step): bool => $step->isDone())->count();
        $totalSteps = $steps->count();

        if (MiniProjectStatus::Done === $project->getStatus()) {
            $percent = 100;
        } elseif (0 === $totalSteps) {
            $percent = 0;
        } else {
            $percent = (int) round($doneSteps * 100 / $totalSteps);
        }

        $openBlockers = $project->getBlockers()->filter(static fn (Blocker $blocker): bool => !$blocker->isResolved())->count();

        return new ProjectProgress($doneSteps, $totalSteps, $percent, $openBlockers);
    }
}
