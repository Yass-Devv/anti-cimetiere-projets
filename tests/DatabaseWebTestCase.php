<?php

namespace App\Tests;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Entity\Step;
use App\Entity\Theme;
use App\Entity\User;
use App\Enum\MiniProjectStatus;
use App\Enum\StepStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Creates an empty database schema before each test.
 */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(string $email = 'camille@example.com', string $password = 'motdepasse', string $pseudo = 'Camille', array $roles = []): User
    {
        $user = (new User())->setEmail($email)->setPseudo($pseudo)->setRoles($roles);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    protected function createTheme(string $name = 'Dev', string $color = '#2563EB'): Theme
    {
        $theme = (new Theme())->setName($name)->setColor($color);

        $this->entityManager->persist($theme);
        $this->entityManager->flush();

        return $theme;
    }

    protected function createProject(User $owner, Theme $theme, string $title = 'Mon projet', MiniProjectStatus $status = MiniProjectStatus::Active): MiniProject
    {
        $project = (new MiniProject())
            ->setOwner($owner)
            ->setTheme($theme)
            ->setTitle($title)
            ->setGoal('Un objectif clair.')
            ->setNextAction('Une première action.')
            ->setStatus($status);

        $this->entityManager->persist($project);
        $this->entityManager->flush();

        return $project;
    }

    /**
     * The test client reboots the kernel before each request, so read the
     * project again with the entity manager of the new container.
     */
    protected function reloadProject(MiniProject $project): ?MiniProject
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->find(MiniProject::class, $project->getId());
    }

    protected function createStep(MiniProject $project, string $title, int $position, StepStatus $status = StepStatus::Todo): Step
    {
        $step = (new Step())->setTitle($title)->setPosition($position)->setStatus($status);
        $project->addStep($step);

        $this->entityManager->flush();

        return $step;
    }

    protected function createBlocker(MiniProject $project, string $description, bool $resolved = false): Blocker
    {
        $blocker = (new Blocker())->setDescription($description)->setResolved($resolved);
        $project->addBlocker($blocker);

        $this->entityManager->flush();

        return $blocker;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    protected function reload(string $class, int $id): ?object
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->find($class, $id);
    }

    /**
     * Submits the form of the button that has this aria-label. The icon
     * buttons of the project page have no text, so submitForm() cannot find them.
     */
    protected function submitButtonLabelled(string $label): void
    {
        $button = $this->client->getCrawler()->filter(\sprintf('button[aria-label="%s"]', $label));
        self::assertCount(1, $button, \sprintf('No button has the aria-label "%s".', $label));

        $this->client->submit($button->form());
    }
}
