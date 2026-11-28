# Credit Transfer Management System

Final Year Project II. Laravel portal for provisional intake, academic evidence review, constraints-based personal study plans, student progress and plan-change requests. Current workspaces: System Administrator, Administration Officer, Programme Director, Dean and Student.

## Run locally

1. Install PHP 8.3 or later, Composer and the PHP extensions listed in Composer. Keep the SQLite PDO driver for local tests or PostgreSQL PDO for the university deployment.
2. Run `composer install`. Copy `.env.example` to `.env` and run `php artisan key:generate`.
3. For local SQLite, create an empty `database/database.sqlite` and set `DB_CONNECTION=sqlite`. Run `php artisan migrate --seed`. Provision the first administrator with `php artisan portal:create-admin`.
4. Run `php artisan serve` and open the address shown in your terminal. Compiled frontend assets are included. To rebuild them, run `npm ci` and `npm run build`.

Use the [PostgreSQL deployment guide](docs/POSTGRESQL_DEPLOYMENT.md) for production and keep the university PLO connector on a separate read-only account. Transcripts and schedules benefit from a PDF text extractor on the application host. Use the [role walkthrough notes](docs/ROLE_REBUILD_CHANGES.md) and [fictional input samples](docs/demo-inputs/) for local exercises.

## Focused verification

```sh
php artisan test --compact --filter='RoleRequirementsWorkflowTest|TranscriptReaderTest|StudyPlanBlockersTest'
```

The release contains application source, dependency locks, compiled assets, migrations, tests and fictional examples. Live databases, account secrets and private uploads are excluded.
