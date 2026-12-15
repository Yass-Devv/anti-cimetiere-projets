<?php

namespace App\DataFixtures;

use App\Entity\Blocker;
use App\Entity\MiniProject;
use App\Entity\Step;
use App\Entity\Theme;
use App\Entity\User;
use App\Enum\MiniProjectStatus;
use App\Enum\StepStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private const THEMES = [
        'Dev' => '#2563EB',
        'Création' => '#DB2777',
        'Organisation' => '#16A34A',
        'Apprentissage' => '#D97706',
    ];

    private const USERS = [
        ['email' => 'demo@anti-cimetiere.test', 'pseudo' => 'Demo', 'password' => 'demo1234', 'roles' => []],
        ['email' => 'khodl@anti-cimetiere.test', 'pseudo' => 'khodl', 'password' => 'khodl1234', 'roles' => ['ROLE_ADMIN']],
    ];

    /**
     * Each step is [title, done]. Each blocker is [description, resolved].
     */
    private const PROJECTS = [
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Dev',
            'title' => 'Bot Discord de rappels',
            'goal' => 'Un bot qui rappelle les révisions du groupe chaque soir à 20 h, déployé et utilisé par 5 personnes.',
            'nextAction' => 'Écrire la commande /rappel qui enregistre une date',
            'status' => MiniProjectStatus::Active,
            'daysAgo' => 12,
            'steps' => [
                ['Créer l\'application sur le portail Discord', true],
                ['Répondre à /ping', true],
                ['Écrire la commande /rappel', false],
                ['Envoyer les rappels avec une tâche planifiée', false],
                ['Déployer sur un VPS', false],
            ],
            'blockers' => [
                ['Quel hébergeur gratuit accepte un processus qui tourne en continu ?', false],
                ['Le token est refusé au démarrage', true],
            ],
        ],
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Création',
            'title' => 'Fanzine de 12 pages sur le quartier',
            'goal' => 'Un fanzine imprimé en 30 exemplaires et déposé dans 3 commerces du quartier.',
            'nextAction' => 'Faire le chemin de fer des 12 pages sur une feuille A3',
            'status' => MiniProjectStatus::Active,
            'daysAgo' => 20,
            'steps' => [
                ['Choisir les 5 lieux à présenter', true],
                ['Prendre les photos', true],
                ['Faire le chemin de fer', false],
                ['Mettre en page sur Affinity Publisher', false],
                ['Imprimer à la reprographie', false],
            ],
            'blockers' => [
                ['Le boulanger accepte-t-il qu\'on publie sa photo ?', false],
            ],
        ],
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Apprentissage',
            'title' => 'Apprendre les 300 kanji du niveau N5',
            'goal' => 'Reconnaître les 300 kanji du JLPT N5 avec 90 % de réussite sur Anki.',
            'nextAction' => 'Faire la session Anki de 15 minutes ce soir',
            'status' => MiniProjectStatus::Active,
            'daysAgo' => 45,
            'steps' => [
                ['Installer Anki et le paquet N5', true],
                ['Kanji 1 à 100', true],
                ['Kanji 101 à 200', false],
                ['Kanji 201 à 300', false],
                ['Passer un test blanc', false],
            ],
            'blockers' => [],
        ],
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Organisation',
            'title' => 'Ranger et numériser les papiers administratifs',
            'goal' => 'Tous les papiers importants scannés, classés dans un dossier cloud, et le reste au recyclage.',
            'nextAction' => 'Acheter 5 pochettes cartonnées',
            'status' => MiniProjectStatus::Active,
            'daysAgo' => 3,
            'steps' => [
                ['Rassembler tous les papiers dans une boîte', false],
                ['Trier : garder, scanner, jeter', false],
                ['Scanner avec le téléphone', false],
                ['Classer dans le cloud', false],
            ],
            'blockers' => [
                ['Combien de temps faut-il garder les fiches de paie ?', false],
            ],
        ],
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Dev',
            'title' => 'Portfolio personnel',
            'goal' => 'Un site d\'une page avec 3 projets, en ligne sur un nom de domaine.',
            'nextAction' => 'Rédiger la description du 3e projet',
            'status' => MiniProjectStatus::Paused,
            'daysAgo' => 60,
            'steps' => [
                ['Choisir un modèle HTML', true],
                ['Écrire la section « À propos »', true],
                ['Décrire les 3 projets', false],
                ['Acheter le nom de domaine', false],
            ],
            'blockers' => [
                ['En pause jusqu\'à la fin des partiels', false],
            ],
        ],
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Création',
            'title' => 'Podcast sur les jeux de société',
            'goal' => 'Publier 3 épisodes de 20 minutes.',
            'nextAction' => 'Aucune : projet abandonné',
            'status' => MiniProjectStatus::Abandoned,
            'daysAgo' => 120,
            'steps' => [
                ['Acheter un micro', true],
                ['Enregistrer l\'épisode pilote', false],
            ],
            'blockers' => [
                ['Pas de co-animateur disponible', false],
            ],
        ],
        [
            'owner' => 'demo@anti-cimetiere.test',
            'theme' => 'Apprentissage',
            'title' => 'Faire un pull au tricot',
            'goal' => 'Porter un pull que j\'ai tricoté moi-même.',
            'nextAction' => 'Le porter et prendre une photo',
            'status' => MiniProjectStatus::Done,
            'daysAgo' => 90,
            'steps' => [
                ['Choisir le patron et la laine', true],
                ['Tricoter le dos et le devant', true],
                ['Tricoter les manches', true],
                ['Assembler', true],
            ],
            'blockers' => [
                ['Comment faire une diminution ?', true],
            ],
        ],
        [
            'owner' => 'khodl@anti-cimetiere.test',
            'theme' => 'Dev',
            'title' => 'Script de sauvegarde automatique',
            'goal' => 'Un script qui sauvegarde le dossier Documents sur un disque externe chaque dimanche.',
            'nextAction' => 'Tester rsync sur un dossier de test',
            'status' => MiniProjectStatus::Active,
            'daysAgo' => 7,
            'steps' => [
                ['Choisir l\'outil (rsync)', true],
                ['Écrire le script', false],
                ['Le planifier avec launchd', false],
            ],
            'blockers' => [
                ['Comment détecter que le disque n\'est pas branché ?', false],
            ],
        ],
        [
            'owner' => 'khodl@anti-cimetiere.test',
            'theme' => 'Organisation',
            'title' => 'Planifier le voyage à Lisbonne',
            'goal' => 'Billets, logement et programme de 4 jours réservés.',
            'nextAction' => 'Comparer 3 logements dans l\'Alfama',
            'status' => MiniProjectStatus::Paused,
            'daysAgo' => 30,
            'steps' => [
                ['Fixer les dates', true],
                ['Réserver les billets d\'avion', false],
                ['Réserver le logement', false],
            ],
            'blockers' => [],
        ],
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $themes = [];
        foreach (self::THEMES as $name => $color) {
            $themes[$name] = (new Theme())->setName($name)->setColor($color);
            $manager->persist($themes[$name]);
        }

        $users = [];
        foreach (self::USERS as $data) {
            $user = (new User())->setEmail($data['email'])->setPseudo($data['pseudo'])->setRoles($data['roles']);
            $user->setPassword($this->passwordHasher->hashPassword($user, $data['password']));
            $users[$data['email']] = $user;
            $manager->persist($user);
        }

        foreach (self::PROJECTS as $data) {
            $createdAt = new \DateTimeImmutable(\sprintf('-%d days', $data['daysAgo']));

            $project = (new MiniProject())
                ->setOwner($users[$data['owner']])
                ->setTheme($themes[$data['theme']])
                ->setTitle($data['title'])
                ->setGoal($data['goal'])
                ->setNextAction($data['nextAction'])
                ->setStatus($data['status'])
                ->setCreatedAt($createdAt)
                ->setUpdatedAt($createdAt->modify('+1 day'));

            foreach ($data['steps'] as $position => [$title, $done]) {
                $project->addStep((new Step())
                    ->setTitle($title)
                    ->setPosition($position + 1)
                    ->setStatus($done ? StepStatus::Done : StepStatus::Todo));
            }

            foreach ($data['blockers'] as [$description, $resolved]) {
                $project->addBlocker((new Blocker())
                    ->setDescription($description)
                    ->setCreatedAt($createdAt)
                    ->setResolved($resolved));
            }

            $manager->persist($project);
        }

        $manager->flush();
    }
}
