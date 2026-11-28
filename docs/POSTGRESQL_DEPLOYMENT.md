# PostgreSQL deployment for Credit Transfer

Provision a dedicated PostgreSQL database through university IT. The application
requires PHP with PDO PostgreSQL. The migration command also requires PDO SQLite.
Use the university-approved PostgreSQL version and keep the PLO source on its
separate read-only connection.

Set these values in the production environment. Supply the database password
and other private settings through the university's secrets management process.
Use the CA certificate issued for the database service.

```dotenv
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=pgsql
DB_HOST=postgres.university.example
DB_PORT=5432
DB_DATABASE=credit_transfer
DB_USERNAME=credit_transfer_app
DB_SSLMODE=verify-full
DB_SSLROOTCERT=/etc/credit-transfer/database-ca.pem
```

Use a database owner or migration role for provisioning and cutover, then run
the portal with a restricted application role. Grant the application role the
required table and sequence access in the dedicated schema. Clear cached Laravel
configuration after changing database settings and restart the workers.

## New university installation

Run `php artisan migrate --force` and seed the standard vocabulary with
`php artisan db:seed --force`. Provision an administrator using
`php artisan portal:create-admin`. Use the university's approved catalogue and
intake data. The local demonstration database includes fictional records.
For a clean university launch, start with the new database and retain the
development snapshot as a separate archive.

## Transfer an existing SQLite installation

1. Rehearse the transfer on staging. At cutover, stop traffic, scheduled tasks
   and queue workers on the source so the database and upload directories
   represent the same point in time.
2. Make a consistent SQLite backup with the SQLite backup API or the existing
   encrypted backup command. Save the private file store and the legacy student
   upload directories, retaining each file's relative path. Preserve the
   original Laravel `APP_KEY` for existing encrypted values. Include each path
   referenced by application documents, curriculum imports, credit import
   drafts, academic requests and student registration or transfer uploads.
3. Apply the same portal migrations to a working copy of the SQLite snapshot
   and a fresh PostgreSQL database. Keep the original backup for recovery.
   Restore the upload directories and compare their file checksums with the source.
   Run the following command with configuration pointing at the fresh
   PostgreSQL database. Run it before seeding or creating accounts.

   ```sh
   php artisan portal:import-sqlite /secure/path/to/working-snapshot.sqlite
   ```

   The command reads the snapshot in a read-only transaction. It checks the
   SQLite database, compares the schema and migration histories, and imports
   every table, including archived rows, audit history and stored jobs or
   sessions. It checks that stored upload paths resolve, verifies copied values
   and counts, validates PostgreSQL foreign keys and advances ID sequences
   beyond existing and retired IDs.
   If a value, constraint or schema check fails, the entire target import
   rolls back. The command prints table names and counts.
4. Open representative documents through authorised accounts. Verify active
   application states, staff assignments, exemptions, study plans and audit
   history before reopening the portal. Review migrated pending jobs before
   starting workers.

## Backups and readiness

Use the university database service's automated backups and point-in-time
recovery, or a PostgreSQL-native backup and WAL archive procedure. Back up the
upload directories as well and rehearse a combined restore in staging. The
portal's built-in SQLite backup schedule only runs for SQLite. Monitor
PostgreSQL backups through the university backup service.

For PostgreSQL testing, set `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` to an isolated disposable test
database, then run `php artisan test`. The test suite recreates the test schema. Use staged load tests to verify concurrent submissions, document
uploads and review decisions against expected intake volumes.
