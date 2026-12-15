<?php

namespace App\Tests\Controller;

use App\Entity\MiniProject;
use App\Entity\Step;
use App\Entity\User;
use App\Tests\DatabaseWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AccountControllerTest extends DatabaseWebTestCase
{
    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/mon-compte');

        self::assertResponseRedirects('/connexion');
    }

    public function testEditProfile(): void
    {
        $user = $this->createUser('camille@example.com', pseudo: 'Camille');
        $this->client->loginUser($user);

        $this->client->request('GET', '/mon-compte');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Enregistrer le profil', [
            'profile[pseudo]' => 'Cam',
            'profile[email]' => 'cam@example.com',
        ]);

        self::assertResponseRedirects('/mon-compte');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Ton profil est mis à jour.');
        self::assertSelectorTextContains('nav', 'Cam');

        $user = $this->reload(User::class, $user->getId());
        self::assertSame('Cam', $user->getPseudo());
        self::assertSame('cam@example.com', $user->getEmail());
    }

    public function testProfileRejectsAnEmailThatIsAlreadyUsed(): void
    {
        $this->createUser('taken@example.com', pseudo: 'Autre');
        $user = $this->createUser('camille@example.com', pseudo: 'Camille');
        $this->client->loginUser($user);

        $this->client->request('GET', '/mon-compte');
        $this->client->submitForm('Enregistrer le profil', ['profile[email]' => 'taken@example.com']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="profile"]', 'Un compte existe déjà avec cet email.');

        // the user stays logged in with the old email
        $this->client->request('GET', '/mon-compte');
        self::assertResponseIsSuccessful();
        self::assertSame('camille@example.com', $this->reload(User::class, $user->getId())->getEmail());
    }

    public function testChangePassword(): void
    {
        $user = $this->createUser('camille@example.com', 'ancienmdp');
        $this->client->loginUser($user);

        $this->client->request('GET', '/mon-compte');
        $this->client->submitForm('Changer le mot de passe', [
            'change_password[currentPassword]' => 'ancienmdp',
            'change_password[newPassword][first]' => 'nouveaumdp',
            'change_password[newPassword][second]' => 'nouveaumdp',
        ]);

        self::assertResponseRedirects('/mon-compte');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($this->reload(User::class, $user->getId()), 'nouveaumdp'));
    }

    public function testChangePasswordRequiresTheCurrentPassword(): void
    {
        $user = $this->createUser('camille@example.com', 'ancienmdp');
        $this->client->loginUser($user);

        $this->client->request('GET', '/mon-compte');
        $this->client->submitForm('Changer le mot de passe', [
            'change_password[currentPassword]' => 'mauvais',
            'change_password[newPassword][first]' => 'nouveaumdp',
            'change_password[newPassword][second]' => 'nouveaumdp',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="change_password"]', 'Le mot de passe actuel est incorrect.');
    }

    public function testDeleteAccountDeletesTheProjectsAndLogsOut(): void
    {
        $user = $this->createUser('camille@example.com', 'motdepasse');
        $project = $this->createProject($user, $this->createTheme());
        $step = $this->createStep($project, 'Étape', 1);
        $this->client->loginUser($user);

        $this->client->request('GET', '/mon-compte');
        $this->client->submitForm('Supprimer mon compte', [
            'delete_account[password]' => 'motdepasse',
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Ton compte est supprimé.');
        self::assertSelectorTextContains('nav', 'Se connecter');

        self::assertNull($this->reload(User::class, $user->getId()));
        self::assertNull($this->reload(MiniProject::class, $project->getId()));
        self::assertNull($this->reload(Step::class, $step->getId()));
    }

    public function testDeleteAccountRequiresThePassword(): void
    {
        $user = $this->createUser('camille@example.com', 'motdepasse');
        $this->client->loginUser($user);

        $this->client->request('GET', '/mon-compte');
        $this->client->submitForm('Supprimer mon compte', [
            'delete_account[password]' => 'mauvais',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNotNull($this->reload(User::class, $user->getId()));
    }
}
