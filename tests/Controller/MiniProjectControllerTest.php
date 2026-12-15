<?php

namespace App\Tests\Controller;

use App\Entity\MiniProject;
use App\Enum\MiniProjectStatus;
use App\Tests\DatabaseWebTestCase;

class MiniProjectControllerTest extends DatabaseWebTestCase
{
    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/projets');

        self::assertResponseRedirects('/connexion');
    }

    public function testListShowsOnlyTheProjectsOfTheUser(): void
    {
        $theme = $this->createTheme();
        $camille = $this->createUser('camille@example.com');
        $other = $this->createUser('other@example.com', pseudo: 'Other');
        $this->createProject($camille, $theme, 'Projet de Camille');
        $this->createProject($other, $theme, 'Projet de quelqu\'un d\'autre');

        $this->client->loginUser($camille);
        $this->client->request('GET', '/projets');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Projet de Camille');
        self::assertSelectorTextNotContains('main', 'Projet de quelqu\'un d\'autre');
    }

    public function testListFiltersByStatusAndTheme(): void
    {
        $dev = $this->createTheme('Dev');
        $creation = $this->createTheme('Création', '#DB2777');
        $user = $this->createUser();
        $this->createProject($user, $dev, 'Dev actif');
        $this->createProject($user, $dev, 'Dev en pause', MiniProjectStatus::Paused);
        $this->createProject($user, $creation, 'Création active');

        $this->client->loginUser($user);
        $this->client->request('GET', '/projets', ['status' => 'ACTIF', 'theme' => $dev->getId()]);

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'article');
        self::assertSelectorTextContains('article', 'Dev actif');
    }

    public function testListShowsAnAlertAboveThreeActiveProjects(): void
    {
        $theme = $this->createTheme();
        $user = $this->createUser();
        for ($i = 1; $i <= 3; ++$i) {
            $this->createProject($user, $theme, 'Projet '.$i);
        }

        $this->client->loginUser($user);
        $this->client->request('GET', '/projets');
        self::assertSelectorNotExists('.alert-warning');

        $this->createProject($user, $theme, 'Projet 4');
        $this->client->request('GET', '/projets');
        self::assertSelectorTextContains('.alert-warning', 'Tu as 4 projets actifs');
    }

    public function testCreateProject(): void
    {
        $theme = $this->createTheme();
        $user = $this->createUser();
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/nouveau');
        $this->client->submitForm('Créer le projet', [
            'mini_project[title]' => 'Bot Discord',
            'mini_project[goal]' => 'Un bot utilisé par 5 personnes.',
            'mini_project[nextAction]' => 'Créer l\'application Discord',
            'mini_project[theme]' => (string) $theme->getId(),
            'mini_project[status]' => 'ACTIF',
        ]);

        $project = $this->entityManager->getRepository(MiniProject::class)->findOneBy(['title' => 'Bot Discord']);
        self::assertNotNull($project);
        self::assertSame($user->getId(), $project->getOwner()->getId());
        self::assertResponseRedirects('/projets/'.$project->getId());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Le projet « Bot Discord » est créé.');
    }

    public function testCreateProjectShowsValidationErrors(): void
    {
        $this->createTheme();
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/projets/nouveau');
        $this->client->submitForm('Créer le projet', [
            'mini_project[title]' => '',
            'mini_project[goal]' => '',
            'mini_project[nextAction]' => '',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Le titre est obligatoire.');
        self::assertSelectorTextContains('form', 'Indique la prochaine action concrète.');
    }

    public function testEditProject(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId().'/modifier');
        $this->client->submitForm('Enregistrer', [
            'mini_project[nextAction]' => 'Une nouvelle action',
        ]);

        self::assertResponseRedirects('/projets/'.$project->getId());
        self::assertSame('Une nouvelle action', $this->reloadProject($project)->getNextAction());
    }

    public function testOtherUserCannotSeeOrEditTheProject(): void
    {
        $project = $this->createProject($this->createUser('owner@example.com'), $this->createTheme());
        $this->client->loginUser($this->createUser('other@example.com'));

        $this->client->request('GET', '/projets/'.$project->getId());
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/projets/'.$project->getId().'/modifier');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/projets/'.$project->getId().'/supprimer');
        self::assertResponseStatusCodeSame(403);
    }

    public function testChangeStatus(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->client->submitForm('En pause');

        self::assertResponseRedirects('/projets/'.$project->getId());
        self::assertSame(MiniProjectStatus::Paused, $this->reloadProject($project)->getStatus());
    }

    public function testDeleteProject(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->client->submitForm('Supprimer');

        self::assertResponseRedirects('/projets');
        self::assertNull($this->reloadProject($project));
    }

    public function testDeleteWithoutCsrfTokenIsRefused(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->client->loginUser($user);

        $this->client->request('POST', '/projets/'.$project->getId().'/supprimer', ['_token' => 'wrong']);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->reloadProject($project));
    }
}
