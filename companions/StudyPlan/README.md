# Standalone Study Plan Management

This is the original HTML/JavaScript Study Plan application from `academic mananagment system/study plan/FYP`. The FYP 2 application files match (FYP additionally has a lockfile). It is separate from the updated Laravel Credit Transfer portal and the Laravel PLO application. The unused React entry in the original folder has mock fallback data; that entry is not launched here. No mock users, plaintext user fixtures, React mock constants or database initialization pages are shipped or run in this working copy.

## Run locally

Requires Python 3. From this folder run:

```bash
python3 -m http.server 8002 --bind 127.0.0.1 --directory public
```

Open http://127.0.0.1:8002 or use Study Plan Management in the Academic Hub. Each page has a return link to the local hub at http://127.0.0.1:8765/lobby; change those links for another deployment. The FYP1 local launcher also starts this static site when its folder and URL are configured. Only serve `public/`, not the parent folder.

## Database configuration and limits

This application uses its own Supabase PostgreSQL project, not the PLO MariaDB database or the Credit Transfer portal database. The supplied public project hostname could not resolve during the read-only setup check on 28 October 2026. No student records were downloaded and no remote data was changed. A reachable local sign-in page does not prove that its database, accounts or plan workflows work.

For a new installation, copy `public/config.example.js` to `public/config.js` and enter the university's actual project URL and browser publishable/anon key. The local working configuration retains the original supplied values but is excluded from the source package. Browser configuration is public: never put a service-role key, database password or other secret there. Ensure the Supabase SDK CDN is reachable. The source's other external resources require internet access.

A notice on the login page records the unresolved setup check. Once university IT verifies the actual connection and successfully tests accounts and plans, replace that notice with accurate current connection guidance. The `database_schema.sql` in the original lecturer folder is a schema reference, not a verified executable migration or database backup; it was not executed. No new Supabase project or fake replacement database was created.

## Scope of this handover

Changes start the actual supplied HTML application, configure its distinct hub entry, add return links, label sign-in inputs, remove unsupported login statistics and separate browser connection settings. This is not a rewrite of its authentication/business logic. The existing source compares passwords in browser-side code and relies on browser-stored identity. It needs server-verified authentication and database authorization review before production. Do not treat the newer Credit Transfer portal's security or test coverage as certification of this legacy application. Existing accounts/passwords were not changed. Authenticated workflows remain unverified until the university restores/confirms the Supabase project.
