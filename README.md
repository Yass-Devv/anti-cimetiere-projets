# Anti-Cimetière de Projets

A Symfony application to finish small personal projects instead of
abandoning them. Each project has a final goal, one concrete next action,
ordered steps, blockers and a theme. The interface is in French.

- Repository: https://github.com/Yass-Devv/anti-cimetiere-projets (private)
- Stack: Symfony 8.2, PHP 8.4 or later, Doctrine ORM, SQLite, Twig, Bootstrap 5
  (through AssetMapper, no Node.js build), Turbo.

## Features

- **Member area**: registration (pseudo, email, password typed twice, no
  confirmation email), login, logout. A new member is logged in right after
  registration.
- **Account page** (`/mon-compte`): change the pseudo and the email, change
  the password (the current password is required), delete the account. The
  deletion asks for the password, deletes all the projects of the user, then
  logs the user out.
- **Projects**: list, create, show, edit, delete. Each member sees only the
  projects that the member owns.
  - Statuses: `ACTIF`, `EN_PAUSE`, `TERMINE`, `ABANDONNE`. A button on the
    project page changes the status in one click.
  - Filters by status and by theme. A filtered list has its own URL, such as
    `/projets?status=ACTIF&theme=2`.
  - Focus alert: with more than 3 active projects, the list and a flash
    message suggest pausing some of them.
- **Steps**: quick add from the project page, check or uncheck in one click,
  move up or down, edit (title, order, status), delete.
- **Blockers**: quick add, resolve or reopen in one click (the resolution
  date is saved), edit, delete.
- **Progress**: a progress bar on each project, computed by
  `ProjectProgressService`.
- **Themes** (admin only): list with the number of projects per theme,
  create, edit, delete. A theme that a project still uses cannot be deleted.
- Error pages for 403 and 404 in French, in
  `templates/bundles/TwigBundle/Exception/`. Symfony shows them only when
  debug is off. In dev, open `/_error/403` or `/_error/404` to see them.
- Every form is validated, with messages in French. Every action that
  changes data uses POST with a CSRF token, and shows a flash message.

## Installation

Requirements: PHP 8.4 or later with the `pdo_sqlite` extension, and
Composer. The [Symfony CLI](https://symfony.com/download) is optional: it
provides the local web server.

```bash
git clone https://github.com/Yass-Devv/anti-cimetiere-projets.git
cd anti-cimetiere-projets
composer install
```

The default database is a SQLite file in `var/`, set in `.env`. To use
another database, put a different `DATABASE_URL` in `.env.local`, which git
ignores. The application does not use the PostgreSQL service in
`compose.yaml`.

### Database: migrations and fixtures

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

- `doctrine:migrations:migrate` runs the migrations in `src/Migrations/` and
  creates the tables. With SQLite, it also creates the database file
  `var/data_dev.db`.
- `doctrine:fixtures:load` empties the database, then loads the demo data of
  `src/DataFixtures/AppFixtures.php`: 2 users, the 4 themes, 9 projects in
  all four statuses, 35 steps and 8 blockers. Run it again at any time to
  reset the demo data.

### Start the application

```bash
symfony serve -d
```

Then open http://127.0.0.1:8000. Without the Symfony CLI, use the PHP
built-in server: `php -S 127.0.0.1:8000 -t public`.

## Test accounts

| Email | Password | Role | What to test |
|---|---|---|---|
| `demo@anti-cimetiere.test` | `demo1234` | member | 7 projects, 4 of them active, so the focus alert is visible |
| `khodl@anti-cimetiere.test` | `khodl1234` | admin (`ROLE_ADMIN`) | 2 projects, and the "Thèmes" page |

Each account sees only its own projects. For example, when `demo` opens the
URL of a project of `khodl`, the application answers with a 403 error.

## Tests

```bash
php bin/phpunit
```

The suite has 61 tests: unit tests for `MiniProjectVoter` and
`ProjectProgressService`, and functional tests for every page. The tests use
a separate database, `var/data_test.db`. `tests/DatabaseWebTestCase.php`
recreates the schema before each test, so the tests need no setup.

## Data model

```mermaid
erDiagram
    USER ||--o{ MINI_PROJECT : owns
    THEME ||--o{ MINI_PROJECT : classifies
    MINI_PROJECT ||--o{ STEP : "has (ordered)"
    MINI_PROJECT ||--o{ BLOCKER : has

    USER {
        int id PK
        string email UK "180"
        json roles
        string password "hashed"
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
        datetime resolved_at "nullable"
        int mini_project_id FK
    }
```

| Relation | Type | Rule |
|---|---|---|
| `MiniProject.owner` → `User` | ManyToOne, required | Deleting a user deletes the user's projects (`orphanRemoval`). |
| `MiniProject.theme` → `Theme` | ManyToOne, required | A theme that a project uses cannot be deleted. |
| `Step.miniProject` → `MiniProject` | ManyToOne, required | Deleting a project deletes its steps. Steps are sorted by `position`. |
| `Blocker.miniProject` → `MiniProject` | ManyToOne, required | Deleting a project deletes its blockers. Open blockers come first. |

The statuses are PHP backed enums: `App\Enum\MiniProjectStatus` and
`App\Enum\StepStatus`. The step order column is called `position`, because
`order` is a reserved word in SQL.

## Code structure

| Path | Role |
|---|---|
| `src/Entity/` | The 5 Doctrine entities, with their validation rules |
| `src/Enum/` | Project and step statuses, with their French labels |
| `src/Controller/` | `MiniProjectController`, `StepController`, `BlockerController`, `ThemeController`, `AccountController`, `SecurityController`, `RegistrationController`, `HomeController` |
| `src/Form/` | Form types, including `ProjectFilterType` for the list filters |
| `src/Security/Voter/MiniProjectVoter.php` | Grants `PROJECT_VIEW`, `PROJECT_EDIT` and `PROJECT_DELETE` to the owner of the project only. The step and blocker actions check `PROJECT_EDIT` on the parent project. |
| `src/Service/ProjectProgressService.php` | Computes the progress: the share of steps marked "Fait", 100 % for a finished project, 0 % without steps, and the number of open blockers. Templates call it with the `project_progress()` Twig function. |
| `src/EventListener/LoginFlashListener.php` | Shows a welcome message after login |
| `src/Repository/` | Queries: filtered project list, active project count, step order, project count per theme |
| `templates/` | Twig templates, with the Bootstrap 5 form theme |
| `tests/` | PHPUnit tests |

### Main routes

| URL | Page |
|---|---|
| `/` | Home page |
| `/inscription`, `/connexion`, `/deconnexion` | Registration, login, logout |
| `/mon-compte` | Profile, password and account deletion (member) |
| `/projets` | Project list with filters (member) |
| `/projets/nouveau`, `/projets/{id}`, `/projets/{id}/modifier` | Create, show, edit a project |
| `/etapes/{id}/modifier`, `/blocages/{id}/modifier` | Edit a step or a blocker |
| `/themes` | Theme management (admin) |

`php bin/console debug:router` lists every route.

## Access for khodl

The repository is private. The GitHub user `khodl` is invited as a
collaborator with the **Write** role: read, clone, push and open pull
requests.

To accept, `khodl` opens the invitation email from GitHub, or goes to
https://github.com/Yass-Devv/anti-cimetiere-projets/invitations.

The owner of the repository can check the access or send the invitation
again:

```bash
# Lists pending invitations
gh api repos/Yass-Devv/anti-cimetiere-projets/invitations --jq '.[].invitee.login'
# Invites khodl again with the Write role
gh api --method PUT repos/Yass-Devv/anti-cimetiere-projets/collaborators/khodl -f permission=push
```

Without the GitHub CLI: repository, **Settings**, **Collaborators**, **Add
people**, `khodl`, role **Write**.

## Commit conventions

Commits follow [Conventional Commits](https://www.conventionalcommits.org/):
`feat(scope): ...`, `fix(scope): ...`, `test(scope): ...`, `build(deps): ...`,
`docs: ...`. `git log --oneline` shows the history of the project, step by
step.
