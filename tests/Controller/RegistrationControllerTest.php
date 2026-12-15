<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\DatabaseWebTestCase;

class RegistrationControllerTest extends DatabaseWebTestCase
{
    public function testRegisterCreatesTheUserAndLogsIn(): void
    {
        $this->client->request('GET', '/inscription');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Créer mon compte', [
            'registration_form[pseudo]' => 'Camille',
            'registration_form[email]' => 'camille@example.com',
            'registration_form[plainPassword][first]' => 'motdepasse',
            'registration_form[plainPassword][second]' => 'motdepasse',
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Bienvenue Camille');
        self::assertSelectorTextContains('nav', 'Se déconnecter');

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'camille@example.com']);
        self::assertNotNull($user);
        self::assertNotSame('motdepasse', $user->getPassword());
    }

    public function testRegisterRejectsAnEmailThatIsAlreadyUsed(): void
    {
        $this->createUser('camille@example.com');

        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration_form[pseudo]' => 'Autre',
            'registration_form[email]' => 'camille@example.com',
            'registration_form[plainPassword][first]' => 'motdepasse',
            'registration_form[plainPassword][second]' => 'motdepasse',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Un compte existe déjà avec cet email.');
    }

    public function testRegisterRejectsDifferentPasswords(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration_form[pseudo]' => 'Camille',
            'registration_form[email]' => 'camille@example.com',
            'registration_form[plainPassword][first]' => 'motdepasse',
            'registration_form[plainPassword][second]' => 'autrechose',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Les deux mots de passe ne sont pas identiques.');
    }
}
