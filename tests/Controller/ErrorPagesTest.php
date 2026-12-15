<?php

namespace App\Tests\Controller;

use App\Tests\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Symfony shows the custom error pages only when debug is off, as in production.
 */
class ErrorPagesTest extends DatabaseWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::ensureKernelShutdown();
        $this->client = static::createClient(['debug' => false]);
    }

    public function testNotFoundPage(): void
    {
        $this->client->request('GET', '/cette-page-n-existe-pas');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Page introuvable');
        self::assertSelectorExists('a[href="/"]');
    }

    public function testNotFoundPageForAMissingProject(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/projets/999999');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Page introuvable');
        self::assertSelectorExists('a[href="/projets"]');
    }

    public function testForbiddenPageForTheProjectOfAnotherUser(): void
    {
        $project = $this->createProject($this->createUser('owner@example.com'), $this->createTheme());
        $this->client->loginUser($this->createUser('other@example.com', pseudo: 'Other'));

        $this->client->request('GET', '/projets/'.$project->getId());

        self::assertResponseStatusCodeSame(403);
        self::assertSelectorTextContains('h1', 'Accès refusé');
        self::assertSelectorTextContains('nav', 'Other');
        self::assertSelectorExists('a[href="/projets"]');
    }
}
