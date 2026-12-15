<?php

namespace App\Tests\Controller;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Tests\DatabaseWebTestCase;

class BlockerControllerTest extends DatabaseWebTestCase
{
    public function testAddBlocker(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->client->submitForm('Noter le blocage', ['blocker[description]' => 'Quel hébergeur choisir ?']);

        self::assertResponseRedirects('/projets/'.$project->getId().'#blocages');
        $blockers = $this->reload(MiniProject::class, $project->getId())->getBlockers();
        self::assertCount(1, $blockers);
        self::assertFalse($blockers->first()->isResolved());

        $this->client->followRedirect();
        self::assertSelectorTextContains('#blocages', '1 ouvert');
    }

    public function testResolveAndReopenBlocker(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $blocker = $this->createBlocker($project, 'Question');
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->client->submitForm('Résolu');

        $resolved = $this->reload(Blocker::class, $blocker->getId());
        self::assertTrue($resolved->isResolved());
        self::assertNotNull($resolved->getResolvedAt());

        $this->client->followRedirect();
        $this->client->submitForm('Rouvrir');

        $reopened = $this->reload(Blocker::class, $blocker->getId());
        self::assertFalse($reopened->isResolved());
        self::assertNull($reopened->getResolvedAt());
    }

    public function testEditBlocker(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $blocker = $this->createBlocker($project, 'Ancienne question');
        $this->client->loginUser($user);

        $this->client->request('GET', '/blocages/'.$blocker->getId().'/modifier');
        $this->client->submitForm('Enregistrer', [
            'blocker[description]' => 'Nouvelle question',
            'blocker[resolved]' => true,
        ]);

        self::assertResponseRedirects('/projets/'.$project->getId().'#blocages');
        $blocker = $this->reload(Blocker::class, $blocker->getId());
        self::assertSame('Nouvelle question', $blocker->getDescription());
        self::assertTrue($blocker->isResolved());
    }

    public function testDeleteBlocker(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, $this->createTheme());
        $blocker = $this->createBlocker($project, 'À supprimer');
        $this->client->loginUser($user);

        $this->client->request('GET', '/projets/'.$project->getId());
        $this->submitButtonLabelled('Supprimer le blocage');

        self::assertNull($this->reload(Blocker::class, $blocker->getId()));
    }

    public function testOtherUserCannotManageTheBlockers(): void
    {
        $project = $this->createProject($this->createUser('owner@example.com'), $this->createTheme());
        $blocker = $this->createBlocker($project, 'Question');
        $this->client->loginUser($this->createUser('other@example.com'));

        $this->client->request('POST', '/projets/'.$project->getId().'/blocages', ['blocker' => ['description' => 'Intrus']]);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/blocages/'.$blocker->getId().'/modifier');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/blocages/'.$blocker->getId().'/supprimer');
        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->reload(Blocker::class, $blocker->getId()));
    }
}
