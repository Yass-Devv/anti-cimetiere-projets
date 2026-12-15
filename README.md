# Anti-Cimetière de Projets

Une application Symfony pour terminer ses petits projets personnels au lieu
de les abandonner. Chaque projet a un objectif final, une prochaine action
concrète, des étapes ordonnées, des blocages et un thème.

- Dépôt : https://github.com/Yass-Devv/anti-cimetiere-projets (public)
- Technologies : Symfony 8.2, PHP 8.4 ou plus récent, Doctrine ORM, SQLite,
  Twig, Bootstrap 5 (via AssetMapper, sans build Node.js), Turbo.

## Fonctionnalités

- **Zone membre** : inscription (pseudo, email, mot de passe saisi deux fois,
  sans email de confirmation), connexion, déconnexion. Un nouveau membre est
  connecté dès son inscription.
- **Page « Mon compte »** (`/mon-compte`) : modifier le pseudo et l'email,
  changer le mot de passe (le mot de passe actuel est demandé), supprimer le
  compte. La suppression demande le mot de passe, supprime tous les projets
  du membre, puis le déconnecte.
- **Projets** : liste, création, affichage, modification, suppression. Chaque
  membre voit seulement ses propres projets.
  - Statuts : `ACTIF`, `EN_PAUSE`, `TERMINE`, `ABANDONNE`. Sur la page d'un
    projet, un bouton change le statut en un clic.
  - Filtres par statut et par thème. Une liste filtrée a sa propre URL, par
    exemple `/projets?status=ACTIF&theme=2`.
  - Alerte de focus : au-delà de 3 projets actifs, la liste et un message
    flash proposent d'en mettre quelques-uns en pause.
- **Étapes** : ajout rapide depuis la page du projet, cocher ou décocher en
  un clic, monter ou descendre, modifier (titre, ordre, statut), supprimer.
- **Blocages** : ajout rapide, résoudre ou rouvrir en un clic (la date de
  résolution est enregistrée), modifier, supprimer.
- **Progression** : une barre de progression sur chaque projet, calculée par
  `ProjectProgressService`.
- **Thèmes** (administrateurs seulement) : liste avec le nombre de projets par
  thème, création, modification, suppression. Un thème encore utilisé par un
  projet ne peut pas être supprimé.
- Pages d'erreur 403 et 404 en français, dans
  `templates/bundles/TwigBundle/Exception/`. Symfony les affiche seulement
  quand le mode debug est désactivé. En dev, ouvrir `/_error/403` ou
  `/_error/404` pour les voir.
- Chaque formulaire est validé, avec des messages en français. Chaque action
  qui modifie des données passe en POST avec un jeton CSRF, et affiche un
  message flash.

## Installation

Prérequis : PHP 8.4 ou plus récent avec l'extension `pdo_sqlite`, et
Composer. La [CLI Symfony](https://symfony.com/download) est facultative :
elle fournit le serveur web local.

```bash
git clone https://github.com/Yass-Devv/anti-cimetiere-projets.git
cd anti-cimetiere-projets
composer install
```

La base de données par défaut est un fichier SQLite dans `var/`, défini dans
`.env`. Pour utiliser une autre base, mettre un autre `DATABASE_URL` dans
`.env.local`, que git ignore. L'application n'utilise pas le service
PostgreSQL de `compose.yaml`.

### Base de données : migrations et fixtures

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

- `doctrine:migrations:migrate` exécute les migrations de `src/Migrations/`
  et crée les tables. Avec SQLite, cette commande crée aussi le fichier de la
  base, `var/data_dev.db`.
- `doctrine:fixtures:load` vide la base, puis charge les données de démo de
  `src/DataFixtures/AppFixtures.php` : 2 utilisateurs, les 4 thèmes,
  9 projets dans les quatre statuts, 35 étapes et 8 blocages. Relancer cette
  commande à tout moment remet les données de démo à zéro.

### Lancer l'application

```bash
symfony serve -d
```

Ouvrir ensuite http://127.0.0.1:8000. Sans la CLI Symfony, utiliser le
serveur intégré de PHP : `php -S 127.0.0.1:8000 -t public`.

## Comptes de test

| Email | Mot de passe | Rôle | Ce qu'on peut tester |
|---|---|---|---|
| `demo@anti-cimetiere.test` | `demo1234` | membre | 7 projets, dont 4 actifs, donc l'alerte de focus est visible |
| `khodl@anti-cimetiere.test` | `khodl1234` | administrateur (`ROLE_ADMIN`) | 2 projets, et la page « Thèmes » |

Chaque compte voit seulement ses propres projets. Par exemple, quand `demo`
ouvre l'URL d'un projet de `khodl`, l'application répond par une erreur 403.

## Tests

```bash
php bin/phpunit
```

La suite contient 61 tests : des tests unitaires pour `MiniProjectVoter` et
`ProjectProgressService`, et des tests fonctionnels pour chaque page. Les
tests utilisent une base séparée, `var/data_test.db`.
`tests/DatabaseWebTestCase.php` recrée le schéma avant chaque test : les
tests n'ont besoin d'aucune préparation.

## Modèle de données

```mermaid
erDiagram
    USER ||--o{ MINI_PROJECT : possede
    THEME ||--o{ MINI_PROJECT : classe
    MINI_PROJECT ||--o{ STEP : "contient (ordonnees)"
    MINI_PROJECT ||--o{ BLOCKER : contient

    USER {
        int id PK
        string email UK "180"
        json roles
        string password "hache"
        string pseudo "50"
    }
    THEME {
        int id PK
        string name UK "50"
        string color "#RRGGBB"
    }
    MINI_PROJECT {
        int id PK
        string title "120"
        text goal
        string next_action "255"
        string status "ACTIF, EN_PAUSE, TERMINE, ABANDONNE"
        datetime created_at
        datetime updated_at
        int owner_id FK
        int theme_id FK
    }
    STEP {
        int id PK
        string title "150"
        int position
        string status "A_FAIRE, FAIT"
        int mini_project_id FK
    }
    BLOCKER {
        int id PK
        text description
        bool resolved
        datetime created_at
        datetime resolved_at "peut etre vide"
        int mini_project_id FK
    }
```

| Relation | Type | Règle |
|---|---|---|
| `MiniProject.owner` → `User` | ManyToOne, obligatoire | Supprimer un utilisateur supprime ses projets (`orphanRemoval`). |
| `MiniProject.theme` → `Theme` | ManyToOne, obligatoire | Un thème utilisé par un projet ne peut pas être supprimé. |
| `Step.miniProject` → `MiniProject` | ManyToOne, obligatoire | Supprimer un projet supprime ses étapes. Les étapes sont triées par `position`. |
| `Blocker.miniProject` → `MiniProject` | ManyToOne, obligatoire | Supprimer un projet supprime ses blocages. Les blocages ouverts passent en premier. |

Les statuts sont des enums PHP : `App\Enum\MiniProjectStatus` et
`App\Enum\StepStatus`. La colonne de l'ordre des étapes s'appelle
`position`, car `order` est un mot réservé en SQL.

## Structure du code

| Chemin | Rôle |
|---|---|
| `src/Entity/` | Les 5 entités Doctrine, avec leurs règles de validation |
| `src/Enum/` | Les statuts des projets et des étapes, avec leurs libellés en français |
| `src/Controller/` | `MiniProjectController`, `StepController`, `BlockerController`, `ThemeController`, `AccountController`, `SecurityController`, `RegistrationController`, `HomeController` |
| `src/Form/` | Les formulaires, dont `ProjectFilterType` pour les filtres de la liste |
| `src/Security/Voter/MiniProjectVoter.php` | Accorde `PROJECT_VIEW`, `PROJECT_EDIT` et `PROJECT_DELETE` au propriétaire du projet uniquement. Les actions sur les étapes et les blocages vérifient `PROJECT_EDIT` sur le projet parent. |
| `src/Service/ProjectProgressService.php` | Calcule la progression : la part d'étapes « Fait », 100 % pour un projet terminé, 0 % sans étape, et le nombre de blocages ouverts. Les templates l'appellent avec la fonction Twig `project_progress()`. |
| `src/EventListener/LoginFlashListener.php` | Affiche un message de bienvenue après la connexion |
| `src/Repository/` | Les requêtes : liste filtrée des projets, nombre de projets actifs, ordre des étapes, nombre de projets par thème |
| `templates/` | Les templates Twig, avec le thème de formulaires Bootstrap 5 |
| `tests/` | Les tests PHPUnit |

### Routes principales

| URL | Page |
|---|---|
| `/` | Accueil |
| `/inscription`, `/connexion`, `/deconnexion` | Inscription, connexion, déconnexion |
| `/mon-compte` | Profil, mot de passe et suppression du compte (membre) |
| `/projets` | Liste des projets avec les filtres (membre) |
| `/projets/nouveau`, `/projets/{id}`, `/projets/{id}/modifier` | Créer, afficher, modifier un projet |
| `/etapes/{id}/modifier`, `/blocages/{id}/modifier` | Modifier une étape ou un blocage |
| `/themes` | Gestion des thèmes (administrateur) |

`php bin/console debug:router` liste toutes les routes.

## Accès pour khodl

Le dépôt est public : tout le monde peut le lire et le cloner sans
invitation. L'utilisateur GitHub `khodl` est aussi invité comme collaborateur
avec le rôle **Write**, pour pouvoir pousser des commits.

Pour accepter l'invitation, `khodl` ouvre l'email d'invitation de GitHub, ou va sur
https://github.com/Yass-Devv/anti-cimetiere-projets/invitations.

Le propriétaire du dépôt peut vérifier l'accès ou renvoyer l'invitation :

```bash
# Liste les invitations en attente
gh api repos/Yass-Devv/anti-cimetiere-projets/invitations --jq '.[].invitee.login'
# Invite à nouveau khodl avec le rôle Write
gh api --method PUT repos/Yass-Devv/anti-cimetiere-projets/collaborators/khodl -f permission=push
```

Sans la CLI GitHub : dépôt, **Settings**, **Collaborators**, **Add people**,
`khodl`, rôle **Write**.

## Conventions de commit

Les commits suivent les [Conventional Commits](https://www.conventionalcommits.org/fr/) :
`feat(scope): ...`, `fix(scope): ...`, `test(scope): ...`, `build(deps): ...`,
`docs: ...`. `git log --oneline` montre l'historique du projet, étape par
étape.
