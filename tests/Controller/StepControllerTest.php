<?php

namespace App\Tests\Controller;

use App\Entity\MiniProject;
use App\Entity\Step;
use App\Enum\StepStatus;
use App\Tests\DatabaseWebTestCase;

class StepControllerTest extends DatabaseWebTestCase
{
    public function testAddStepPutsItAtTheEnd(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->createStep($project, 'Première', 1);
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->client->submitForm('Ajouter l\'étape', ['step[title]' => 'Deuxième']);

        self::assertResponseRedirects('/projets/'.$project->getId().'#etapes');
        $steps = $this->reload(MiniProject::class, $project->getId())->getSteps();
        self::assertCount(2, $steps);
        self::assertSame('Deuxième', $steps->last()->getTitle());
        self::assertSame(2, $steps->last()->getPosition());
    }

    public function testAddEmptyStepShowsAnError(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->client->submitForm('Ajouter l\'étape', ['step[title]' => '']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-danger', 'Le titre de l\'étape est obligatoire.');
        self::assertCount(0, $this->reload(MiniProject::class, $project->getId())->getSteps());
    }

    public function testToggleStepAndProgress(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $step = $this->createStep($project, 'Écrire le script', 1);
        $this->createStep($project, 'Le tester', 2);
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->submitButtonLabelled('Marquer « Fait » : Écrire le script');

        self::assertSame(StepStatus::Done, $this->reload(Step::class, $step->getId())->getStatus());
        $this->client->followRedirect();
        self::assertSelectorTextContains('#etapes', '1/2 faite');
        self::assertSelectorExists('.progress[aria-valuenow="50"]');

        $this->submitButtonLabelled('Marquer « À faire » : Écrire le script');
        self::assertSame(StepStatus::Todo, $this->reload(Step::class, $step->getId())->getStatus());
    }

    public function testMoveStepDown(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $first = $this->createStep($project, 'A', 1);
        $second = $this->createStep($project, 'B', 2);
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->submitButtonLabelled('Descendre : A');

        self::assertSame(2, $this->reload(Step::class, $first->getId())->getPosition());
        self::assertSame(1, $this->reload(Step::class, $second->getId())->getPosition());
    }

    public function testEditStep(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $step = $this->createStep($project, 'Ancien titre', 1);
        $this->client->loginUser($user);

        $this->client->request('GET', '/etapes/'.$step->getId().'/modifier');
        $this->client->submitForm('Enregistrer', [
            'step[title]' => 'Nouveau titre',
            'step[position]' => '5',
            'step[status]' => 'FAIT',
        ]);

        self::assertResponseRedirects('/projets/'.$project->getId().'#etapes');
        $step = $this->reload(Step::class, $step->getId());
        self::assertSame('Nouveau titre', $step->getTitle());
        self::assertSame(5, $step->getPosition());
        self::assertTrue($step->isDone());
    }

    public function testDeleteStep(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $step = $this->createStep($project, 'À supprimer', 1);
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->submitButtonLabelled('Supprimer : À supprimer');

        self::assertNull($this->reload(Step::class, $step->getId()));
    }

    public function testOtherUserCannotManageTheSteps(): void
    {
        $project = $this->createProject($this->createUser('owner@example.com'), $this->createTheme());
        $step = $this->createStep($project, 'Étape', 1);
        $this->client->loginUser($this->createUser('other@example.com'));

        $this->client->request('POST', '/projets/'.$project->getId().'/etapes', ['step' => ['title' => 'Intrus']]);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/etapes/'.$step->getId().'/modifier');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/etapes/'.$step->getId().'/basculer');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/etapes/'.$step->getId().'/supprimer');
        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->reload(Step::class, $step->getId()));
    }

    public function testToggleWithoutCsrfTokenIsRefused(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $step = $this->createStep($project, 'Étape', 1);
        $this->client->loginUser($user);

        $this->client->request('POST', '/etapes/'.$step->getId().'/basculer', ['_token' => 'wrong']);

        self::assertResponseStatusCodeSame(403);
        self::assertFalse($this->reload(Step::class, $step->getId())->isDone());
    }
}
