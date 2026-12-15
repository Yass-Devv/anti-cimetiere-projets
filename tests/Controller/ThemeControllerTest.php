<?php

namespace App\Tests\Controller;

use App\Entity\Theme;
use App\Entity\User;
use App\Tests\DatabaseWebTestCase;

class ThemeControllerTest extends DatabaseWebTestCase
{
    public function testMemberCannotManageThemes(): void
    {
        $theme = $this->createTheme();
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/themes');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/themes/nouveau');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/themes/'.$theme->getId().'/supprimer');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminSeesThemesWithTheirProjectCount(): void
    {
        $admin = $this->admin();
        $dev = $this->createTheme('Dev');
        $this->createTheme('Création', '#DB2777');
        $this->createProject($admin, $dev);
        $this->client->loginUser($admin);

        $this->client->request('GET', '/themes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('nav', 'Thèmes');
        self::assertSelectorTextContains('main', '1 projet');
        self::assertSelectorTextContains('main', '0 projet');
    }

    public function testAdminCreatesATheme(): void
    {
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/themes/nouveau');
        $this->client->submitForm('Enregistrer', [
            'theme[name]' => 'Sport',
            'theme[color]' => '#0d9488',
        ]);

        self::assertResponseRedirects('/themes');
        $theme = $this->entityManager->getRepository(Theme::class)->findOneBy(['name' => 'Sport']);
        self::assertNotNull($theme);
        self::assertSame('#0d9488', $theme->getColor());
    }

    public function testThemeNameMustBeUnique(): void
    {
        $this->createTheme('Dev');
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/themes/nouveau');
        $this->client->submitForm('Enregistrer', ['theme[name]' => 'Dev']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Ce thème existe déjà.');
    }

    public function testAdminEditsATheme(): void
    {
        $theme = $this->createTheme('Dev');
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/themes/'.$theme->getId().'/modifier');
        $this->client->submitForm('Enregistrer', ['theme[name]' => 'Développement']);

        self::assertResponseRedirects('/themes');
        self::assertSame('Développement', $this->reload(Theme::class, $theme->getId())->getName());
    }

    public function testAdminDeletesAnUnusedTheme(): void
    {
        $theme = $this->createTheme('Inutile');
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/themes');
        $this->submitButtonLabelled('Supprimer le thème Inutile');

        self::assertResponseRedirects('/themes');
        self::assertNull($this->reload(Theme::class, $theme->getId()));
    }

    public function testThemeUsedByAProjectIsNotDeleted(): void
    {
        $admin = $this->admin();
        $theme = $this->createTheme('Dev');
        $this->createProject($admin, $theme);
        $this->client->loginUser($admin);

        $token = $this->client->request('GET', '/themes')->filter('form[action$="/supprimer"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/themes/'.$theme->getId().'/supprimer', ['_token' => $token]);

        self::assertResponseRedirects('/themes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'est utilisé par 1 projet(s)');
        self::assertNotNull($this->reload(Theme::class, $theme->getId()));
    }

    private function admin(): User
    {
        return $this->createUser('admin@example.com', pseudo: 'Admin', roles: ['ROLE_ADMIN']);
    }
}
