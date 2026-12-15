<?php

namespace App\Tests\Service;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Entity\Step;
use App\Enum\MiniProjectStatus;
use App\Enum\StepStatus;
use App\Service\ProjectProgressService;
use PHPUnit\Framework\TestCase;

class ProjectProgressServiceTest extends TestCase
{
    public function testProjectWithoutStepsIsAtZero(): void
    {
        $progress = (new ProjectProgressService())->getProgress(new MiniProject());

        self::assertSame(0, $progress->percent);
        self::assertSame(0, $progress->totalSteps);
    }

    public function testPercentIsTheShareOfDoneSteps(): void
    {
        $project = $this->projectWithSteps(StepStatus::Done, StepStatus::Todo, StepStatus::Todo);

        $progress = (new ProjectProgressService())->getProgress($project);

        self::assertSame(1, $progress->doneSteps);
        self::assertSame(3, $progress->totalSteps);
        self::assertSame(33, $progress->percent);
    }

    public function testAllStepsDoneIsAtOneHundred(): void
    {
        $project = $this->projectWithSteps(StepStatus::Done, StepStatus::Done);

        self::assertSame(100, (new ProjectProgressService())->getProgress($project)->percent);
    }

    public function testFinishedProjectIsAtOneHundredEvenWithStepsLeft(): void
    {
        $project = $this->projectWithSteps(StepStatus::Done, StepStatus::Todo)->setStatus(MiniProjectStatus::Done);

        self::assertSame(100, (new ProjectProgressService())->getProgress($project)->percent);
    }

    public function testCountsOnlyOpenBlockers(): void
    {
        $project = (new MiniProject())
            ->addBlocker((new Blocker())->setDescription('Ouvert'))
            ->addBlocker((new Blocker())->setDescription('Résolu')->setResolved(true));

        $progress = (new ProjectProgressService())->getProgress($project);

        self::assertSame(1, $progress->openBlockers);
        self::assertTrue($progress->isBlocked());
    }

    private function projectWithSteps(StepStatus ...$statuses): MiniProject
    {
        $project = new MiniProject();
        foreach ($statuses as $position => $status) {
            $project->addStep((new Step())->setTitle('Étape '.$position)->setPosition($position)->setStatus($status));
        }

        return $project;
    }
}
