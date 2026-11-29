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

## Academic Hub companion services

The [PLO Assessment System](companions/PLO/) and [standalone Study Plan Management app](companions/StudyPlan/) are included as separate source folders. Credit Transfer can run on its own. The apps retain separate sign-ins and data stores.

- **PLO:** follow the companion README to install its dependencies, create its private configuration and connect its authorised MariaDB database. Give the Credit Transfer connector a separate SELECT-only PLO account. In Credit Transfer, expand **PLO** in the System Administrator sidebar and choose **Check PLO results** to run a manual check.
- **Study Plan Management:** serve only the companion's `public/` directory. Copy `public/config.example.js` to `public/config.js` and configure a working Supabase project with a browser publishable key. A reachable sign-in page is separate from access to saved plans.
- Set `PLO_SYSTEM_URL` and `STUDY_PLAN_SYSTEM_URL` in the portal's private `.env` to the corresponding services. For local setup, `python3 tools/start-academic-hub.py --check` checks the service ports. The same launcher, without `--check`, can start the prepared services.

The companion source ships without database snapshots, saved results, upload folders or live credentials. The PLO spreadsheet downloads are blank templates. See each companion's README for setup and production limitations.
