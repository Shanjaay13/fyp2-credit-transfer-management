# Lecturer PLO Assessment System — Academic Hub working copy

This is the actual Laravel PLO application supplied in `academic mananagment system/ALO/plo`, copied alongside the updated `FYP1` study-planning portal. The original source and original MariaDB data directory are unchanged.

The local application is at http://127.0.0.1:8001 and includes an Academic Hub return link. Its local database is a recovered copy of `ALO/db_data`, running with native MariaDB 10.11 on loopback port 3307. The source was verified to contain zero students and zero result rows, with its existing module and assessment configuration retained. No demo grades were added.

## Runtime

Use PHP 8.3 (the supplied lockfile supports PHP 8.1–8.4, not the newer portal’s PHP 8.5 runtime). On the configured Mac, PHP is `/opt/homebrew/opt/php@8.3/bin/php`. Install locked production dependencies using that PHP runtime:

```bash
/path/to/php8.3 /path/to/composer.phar install --no-dev --prefer-dist
```

Copy `.env.example` to a private `.env`, configure the database account, create an application key only for a new installation, and start:

```bash
/path/to/php8.3 artisan serve --host=127.0.0.1 --port=8001
```

Use a prepared lecturer database, or restore the supplied SQL dump into a fresh database through university IT. Do not run unreviewed migrations/seeders over a restored lecturer database. This source archive excludes database files, account passwords, sessions, logs, uploads, vendor and node_modules. Built front-end assets and the source lockfiles are included.

Configure `APP_URL`, `DB_*`, `SESSION_COOKIE=raffles_plo_session` and `ACADEMIC_HUB_URL`. Use a database-scoped application account for PLO and a different SELECT-only account for the FYP1 reader. Do not grant the reader write privileges. The local generated service credentials are stored only in private `.env` files and are not distributed.

## Sign-in and navigation

PLO retains the existing admin and lecturer accounts from the supplied database. Their passwords were not changed. Study Planning login does not automatically authenticate a PLO account; the two applications use separate sessions. The Academic Hub provides both launch entries; the PLO login pages and navigation provide a return link.

From `FYP1`, `python3 tools/start-academic-hub.py --check` checks service ports. `python3 tools/start-academic-hub.py` starts missing local processes when the applications, private configuration, dependencies and prepared database are present. See `FYP1/README.md` for full setup and restart instructions.

## Scope

The working-copy changes add hub navigation, accessible login labels/error feedback and remove unsupported hard-coded dashboard growth percentages. They do not rewrite the lecturer’s assessment logic. This original Laravel 10 application's own authorization, registration routes and lifecycle policies are separate from the newer portal's MFA/SSO/soft-delete controls. Review its existing security and dependencies before a public university deployment. The newer portal's automated test count does not certify this separate application.
