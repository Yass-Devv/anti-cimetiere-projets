<?php

namespace App\Tests\Controller;

use App\Tests\DatabaseWebTestCase;

class SecurityControllerTest extends DatabaseWebTestCase
{
    public function testLoginWithValidCredentials(): void
    {
        $this->createUser('camille@example.com', 'motdepasse', 'Camille');

        $this->client->request('GET', '/connexion');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Se connecter', [
            '_username' => 'camille@example.com',
            '_password' => 'motdepasse',
        ]);

        self::assertResponseRedirects('/projets');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Bon retour, Camille');
        self::assertSelectorTextContains('nav', 'Camille');
    }

    public function testLoginWithAWrongPasswordShowsAnError(): void
    {
        $this->createUser('camille@example.com', 'motdepasse');

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => 'camille@example.com',
            '_password' => 'mauvais',
        ]);

        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
        self::assertInputValueSame('_username', 'camille@example.com');
    }

    public function testLogout(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/deconnexion');
        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('nav', 'Se connecter');
    }

    public function testLoggedInUserIsRedirectedAwayFromTheLoginPage(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/connexion');
        self::assertResponseRedirects('/');
    }
}
