---
type: plan
title: Plan — Free demo deployment
description: Structure-level plan for the Render/Supabase demo and checked automatic deploys.
tags: [sdd, plan, deployment, render, supabase]
timestamp: 2026-12-29T18:02:49Z
topic: sdd
slug: free-demo-deployment
status: approved
branch: feat/render-supabase-free-demo
---

# Plan — Free demo deployment

> Spec: [../specs/free-demo-deployment.md](../specs/free-demo-deployment.md) ·
> Constitution: [../constitution.md](../constitution.md) · Status: approved
> Last updated: 2026-12-29

## 0. Global Constraints

- **Runtime:** PHP `^8.3`; Laravel 13; PostgreSQL.
- **Environment:** `APP_ENV=production`; `APP_DEBUG=false`.
- **Health:** use the existing `GET /up` endpoint.
- **Demo records:** use synthetic clinic, staff, patient, and appointment records only; seed no
  medical records or clinical summaries.
- **Admin access:** login email `admin@clinica.test`; its password is supplied only through Render
  secret configuration.
- **Other staff accounts:** no fixed/shared passwords; no non-admin login credentials are published.
- **Secrets:** no password, application key, database connection string, or other secret in tracked
  files, image layers, build output, or chat.
- **Seed safety:** never run the general development seeder on the public service.
- **Storage:** treat Render's local filesystem as ephemeral; keep durable application state in
  Supabase PostgreSQL.
- **Plans:** Render web service is Free; Supabase database is Free; no paid disk or Render database.
- **Deploys:** only changes merged into protected `main` after required CI checks pass are deployed.
  Do not deploy unmerged pull requests or bypass review.
- **Delivery:** changes remain on `feat/render-supabase-free-demo` and ship through a pull request.

## 1. Context & constraints

- Spec acceptance criteria that shape the design: §Acceptance #1–12, especially the secret-safe
  admin bootstrap, checked automatic deploys, and fake-data boundary.
- The app already uses Laravel 13/PHP 8.3, PostgreSQL, database-backed sessions/cache, and the
  `/up` health route. `config/database.php` supports `DB_URL` and `DB_SSLMODE`.
- The existing `DatabaseSeeder` creates fake appointments and role accounts, but `UserFactory`
  defaults to the fixed password `password`; it is not safe to run on a public service. The
  production bootstrap creates explicit synthetic records without factories because the container
  omits dev-only Faker.
- Existing CI runs quality, E2E, and PHP 8.3 checks on pull requests and pushes to `main`. It does
  not currently build a production image or test the deployment bootstrap against PostgreSQL.
- Render documents that `preDeployCommand` is available only for paid web services, private
  services, and workers. A Free web service therefore cannot use it to run migrations.
- Render Free web services sleep after 15 minutes without inbound traffic, take about a minute to
  wake, use ephemeral local storage, and receive 750 included instance-hours per workspace/month.
  Outbound bandwidth and build-pipeline minutes have separate monthly included amounts; overages
  can be billed when a payment method is present, and services/builds are suspended when no payment
  method is available. Unusually high service-initiated public traffic (including database traffic)
  can also suspend a Free service.
- Supabase Free currently includes 500 MB of database storage, 5 GB of egress, 5 GB of cached
  egress, and 1 GB of file storage, with up to two active projects. Projects may pause after one
  week of inactivity; automatic backups are not included and database backups are unavailable for
  download.
- Supabase recommends the shared session pooler for persistent backends on IPv4-only networks.
  Render's service connects through this endpoint using TLS; the owner copies the exact host and
  username from the Supabase Connect dialog.
- Render services and Supabase projects cannot change region in place. The owner chooses matching
  regions when creating both resources; the Blueprint intentionally omits `region` so Render's
  Oregon default is not silently selected.
- Out of scope: paid/production service guarantees, real clinical data, public registration,
  role-specific demo credentials, persistent uploads, and provider account creation or secret
  entry by the assistant. The pre-existing local `.rsc.json` and `.gitignore` skill-install changes
  are not deployment deliverables and will not be included in the PR.

Official provider references consulted:

- [Render free services and limitations](https://render.com/docs/free)
- [Render pre-deploy command availability](https://render.com/docs/blueprint-spec#predeploycommand)
- [Render initial deploy hook](https://render.com/docs/blueprint-spec#initialdeployhook)
- [Supabase PostgreSQL connection methods](https://supabase.com/docs/guides/database/connecting-to-postgres)
- [Supabase Free plan limits](https://supabase.com/pricing)
- [Render runtime environment variables](https://render.com/docs/environment-variables)
- [Render regions](https://render.com/docs/regions)
- [GitHub protected branches and required status checks](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches)
- [Supabase project regions](https://supabase.com/docs/guides/platform/regions)
- [Supabase production checklist and backups](https://supabase.com/docs/guides/deployment/going-into-prod#backups)
- [FrankenPHP Docker images and non-root mode](https://frankenphp.dev/docs/docker/)

## 2. Architecture

```text
Feature PR
  │
  ├── GitHub CI: quality, e2e, php83-compatibility, deployment-smoke
  ├── deployment-smoke: PostgreSQL bootstrap + image build/start/restart
  │
  └── merge to protected main with checks green
          │
          ▼
    Render GitHub integration (auto-deploy after checks pass; no API key)
          │
          ▼
    Render Free Docker web service
          │ container start
          ├── run read-only database/secret preflight
          ├── apply pending migrations; seed only when database is fresh
          ├── set FrankenPHP's SERVER_NAME from Render's PORT
          └── start non-root FrankenPHP HTTP service on 0.0.0.0:$PORT
                  │
                  ├── GET /up health check
                  └── Laravel app ── TLS / shared session pooler ──> Supabase Free PostgreSQL
```

- **GitHub CI (external)** — proves the PHP code, deployment bootstrap, and container build before
  Render deploys a merge to `main`.
- **Render Blueprint (external service, configuration in repo)** — defines one Free web service,
  the Docker build, `/up` health check, and auto-deploy after CI checks pass.
- **Container (internal)** — builds Composer dependencies and Vite assets in separate build stages;
  serves Laravel's `public/` directory with a version-and-digest-pinned FrankenPHP image running
  as a non-root user, and writes application logs to stderr.
- **Startup bootstrap (internal)** — checks the database and first-run secret before any migration;
  it then applies migrations and initializes the synthetic demo once, before FrankenPHP starts.
- **Supabase PostgreSQL (external)** — stores application records, sessions, and cache across
  Render restarts; connection is through the shared session pooler with SSL required.

**Top architectural decision:** run one guarded `demo:bootstrap` command in the service's startup
sequence. It first checks database reachability, demo initialization state, the first-run admin
secret, and existing application data; only then does it apply migrations and seed transactionally.
Render does not offer a pre-deploy command on Free. This makes a bad database connection, missing
first-run secret, or populated non-demo database fail before migrations or fixtures are written.
The Blueprint keeps the web service to one instance, and the bootstrap is idempotent; the trade-off
is that each restart checks migrations before serving and migration compatibility is required for
rollbacks.

The alternative is a one-time Render initial-deploy hook for seeding. It avoids checking the seed
on each restart, but it runs only after the first successful deploy; a failed hook can leave the
demo without an admin and require an operator-only recovery path. The guarded startup bootstrap is
preferred for this Free service.

## 3. Interfaces & contracts

```text
container.start(environment) -> Ready | ConfigurationError | DatabaseError | BootstrapError
  - required runtime inputs: APP_KEY, DB_URL, DB_SSLMODE, PORT
  - DB_SSLMODE must be require when Render's RENDER=true runtime flag is present
  - DEMO_ADMIN_PASSWORD is required only when initializing an empty demo database
  - read-only preflight runs before migrations; migrations complete before HTTP starts
  - an already initialized demo gets pending migrations, but is not reseeded or reset
  - a non-empty, uninitialized application database is rejected before migrations or fixture writes

demo:bootstrap(database, adminPassword) -> Seeded | AlreadySeeded | UnsafeDatabase | MissingSecret
  - preflights existing application tables before running migrations
  - recognizes the stable demo clinic slug and its admin; initialized demos receive migrations only
  - creates the demo clinic, admin, staff, patients, and appointments in one transaction on first run
  - the admin email is admin@clinica.test
  - all seeded records are synthetic; no medical record or clinical summary is created
  - non-admin staff passwords are unique random values and are never logged or published

GitHub.merge(main, requiredChecks=green) -> RenderDeploy(commit)
  - no deploy for unmerged PRs or failed required checks
  - Render's GitHub connection is configured once by the owner
  - no Render API key is stored or provided to the assistant

GET /up -> HTTP 200 | HTTP 500
  - existing Laravel health route; no new health endpoint is introduced
```

Runtime configuration contracts:

- **Provider secrets:** Render's secret fields hold `APP_KEY`, `DB_URL`, and `DEMO_ADMIN_PASSWORD`;
  the Blueprint contains no literal credential values.
- **Database:** `DB_CONNECTION=pgsql`, `DB_SSLMODE=require` on Render; `DB_URL` is the Supabase
  shared session-pooler URI copied by the owner from the Supabase dashboard. The PostgreSQL CI
  smoke test uses `DB_SSLMODE=disable` only with `RENDER=false`; a focused check confirms Render
  startup rejects that setting.
- **Production safeguards:** `APP_ENV=production`, `APP_DEBUG=false`, secure HTTPS session cookies,
  Render forwarded-proxy headers trusted only in the hosted environment, database-backed
  sessions/cache, synchronous queue execution (no worker is currently needed), and stderr logging.
- **Public URL and proxy:** derive `APP_URL` from Render's documented `RENDER_EXTERNAL_URL`;
  trust forwarded proxy headers only when Render's documented `RENDER=true` is present, and force
  secure HTTPS session cookies.

## 4. Data model & flow

**Entities**

- **Clinic** — one synthetic demo clinic; stable demo identity for safe re-runs.
- **User** — one admin with the supplied secret and synthetic staff used by appointment fixtures.
- **Patient** — synthetic contact/demographic examples only.
- **Appointment** — synthetic appointments assigned to a synthetic doctor and patient.
- **Sessions and cache** — existing Laravel database tables, created by current migrations.
- **Medical records / clinical summaries** — not seeded.

**Primary flow** (first deployment)

1. Render starts the container with owner-configured secrets and a Supabase session-pooler URI.
2. `demo:bootstrap` verifies database reachability and checks the stable `public-demo` clinic slug
   and its admin. An initialized demo needs no initial admin secret; outstanding migrations still
   run, but existing records are not reseeded or reset.
3. If uninitialized, it requires the admin secret and rejects populated business tables before
   applying migrations. This preflight does not create or alter application tables.
4. On a fresh database, it applies outstanding migrations, then creates the synthetic fixtures in
   one transaction. A later run with non-demo application data and no valid demo identity fails
   rather than mixing records. The preflight checks every business table created by the current
   migrations, including clinics, users, patients, appointments, medical records, attachments,
   invoices, and invoice items.
5. The HTTP service binds to Render's port; Render checks `GET /up`.
6. On later feature merges, Render deploys the connected `main` commit only after CI passes; the
   bootstrap does not reset or duplicate records.

- **Consistency boundary:** fixture records commit or roll back as one transaction.
- **Migration impact:** no new business schema is planned. Existing Laravel migrations run on
  startup; future schema changes must be compatible with the previous app version so Render
  rollback remains possible.
- **Durability boundary:** PostgreSQL is the only persistent store. Uploaded files, logs, and other
  local filesystem changes are not durable.
- **Database safety:** the setup guide creates a dedicated Supabase project for the demo. Startup
  refuses to seed an existing non-empty application database, preventing accidental mixing with
  real or unrelated data.

## 5. Testing strategy

| Acceptance criterion | Level | Asserts | Fakes / mocks |
| --- | --- | --- | --- |
| Spec §Acceptance #1 — health route | Container smoke | Running image returns HTTP 200 from `/up` | Local PostgreSQL service |
| #2 and #3 — checked auto-deploy | Blueprint/config review | Blueprint targets `main` and `checksPass`; GitHub protects `main` with PR and required `quality`, `e2e`, `php83-compatibility`, and `deployment-smoke` checks; no feature-branch deploy setting | No external API key; provider wiring remains owner-configured |
| #4 — admin sign-in | Feature test on PostgreSQL | `admin@clinica.test` can authenticate with configured initial password | Ephemeral test password |
| #5 and #6 — safe synthetic fixtures | Feature test on PostgreSQL | Expected synthetic entities exist; no clinical fixtures; no account uses fixed `password`; non-admin credentials are not published | Fresh temporary database |
| #7 — guest isolation | Existing feature suite | Guest cannot view protected records or register | Existing auth/session test setup |
| #8 — missing secret / unsafe DB | Feature test on PostgreSQL | Read-only preflight fails before migrations when the first-run secret is missing or business tables are populated; existing records remain unchanged | Temporary PostgreSQL service |
| #9 — repeat initialization and restart durability | Feature/container test on PostgreSQL | Repeated bootstrap and an app-container restart leave fixture counts and record identities unchanged | Temporary PostgreSQL service |
| #10 — no image secrets | Image review/scan | `.env` is excluded; image layers and build output contain no runtime credentials | No real secrets supplied |
| #11 — free-plan documentation | Documentation review | Current provider limits, sources, check date, no-real-data warning, and no-backup warning are present | Official provider documentation |
| #12 — owner setup | Manual provider smoke after owner links GitHub | A merged commit with green checks deploys automatically; no Render API key is shared | Owner's Render/GitHub account |

- Keep the existing quality, E2E, and PHP 8.3 CI jobs. Add a container-build check and a
  PostgreSQL-backed test for migrations and demo provisioning.
- Build and smoke-test the container against an ephemeral PostgreSQL instance; never connect CI to
  the owner's Supabase project.
- Run the existing full PHPUnit, PHPStan, Pint, and E2E checks.
- Validate the Blueprint using Render's CLI/schema validation. The live GitHub-to-Render check
  cannot run until the owner completes the provider connection.
- Scan the built image with Hadolint/Trivy where available; do not print or pass production secrets
  to the build.

## 6. Sequencing & dependencies

1. Add failing feature tests for the pre-migration safety checks, transactional initialization, and
   admin-only usable credentials.
2. Implement `demo:bootstrap` with read-only preflight, migrations, and safe transactional seeding.
3. Build the non-root FrankenPHP production container and startup sequence around the tested bootstrap.
4. Define the Render Blueprint, production secrets, health check, and CI-checked auto-deploy.
5. Add PostgreSQL-backed CI and a container image build check for pull requests and `main`.
6. Write setup/limitations documentation and the stack deployment guide; index both in the wiki.
7. Run the full validation matrix, inspect image/configuration for secrets, record provider actions
   still required from the owner, and prepare the PR.

- Parallel candidates: documentation drafting can overlap code work only after the final Blueprint
  env names and startup behavior are settled; it shares no application files.
- Hard ordering: bootstrap tests → bootstrap implementation → container startup → Render Blueprint
  and CI integration → final docs/validation.
- No preview deployment is included; future deployments are from reviewed merges to `main`.

## 7. Risks and open decisions

**Risks**

| Risk | Trigger | Impact | Mitigation / spike to retire it |
| --- | --- | --- | --- |
| Free service cannot run migrations before deployment | Render Free omits `preDeployCommand` | New code may not start if migrations fail | Run migrations before HTTP startup; keep migrations backward-compatible and test on PostgreSQL |
| Bootstrap targets a database with existing records | Owner supplies the wrong Supabase URI | Demo fixtures could mix with unrelated or real data | Require a dedicated project; refuse seeding a non-empty application database; test no writes on refusal |
| Shared pooler connection differs from direct Postgres | Render connects over IPv4 to Supabase Free | Startup or migrations fail | Use Supabase's shared session pooler, copied host/username, TLS required; validate with a local PostgreSQL contract test and owner smoke |
| Automatic deploy runs after every eligible merge | Render GitHub connection and `checksPass` are enabled | A bad but green change reaches the demo | Preserve PR review and CI; include image-build and PostgreSQL jobs; keep Render rollback path documented |
| Render or Supabase free limits change/exhaust | Idle periods, traffic, build volume, or quota changes | Slow/unavailable demo or unexpected suspension/charges | Use no paid resource in Blueprint; document current quotas, billing behavior, and owner usage checks |
| Ephemeral filesystem loses local changes | Restart, deploy, or idle spin-down | Uploaded files/log files are lost | Keep persistent records in PostgreSQL; exclude file persistence from the demo contract |
| Secret or default password leaks | Incorrect Blueprint, image context, or seed path | Public admin compromise | `sync: false`, `.dockerignore`, no build secrets, non-default admin secret, random undisclosed staff passwords, image secret scan |
| Supabase project pauses or lacks backups | A week of inactivity or data loss | Slow restart or loss of demo data | Explicitly label the demo non-durable; no real data; document manual recreation and absence of Free backups |

**Open decisions**

- Owner selects Render/Supabase regions and creates a dedicated Supabase Free project during setup.
- Owner verifies GitHub `main` requires pull requests and the CI checks, connects the repository to
  Render once, and enters all secret values directly in provider dashboards. No API key or
  credential is needed in this repository or chat.
- The owner prefers one PR for the complete deployment change and will approve the final merge.
  This accepts the review-budget overage; it does not waive the tier-2 refuter panel or human
  approval gate.

## Tasks
<!-- generated by tasks on 2026-12-29; IDs are stable, do not renumber -->

| ID | [P] | Task | Done-check | Depends-on | Trace | Risk |
| --- | --- | --- | --- | --- | --- | --- |
| T001 |  | Write demo bootstrap feature tests | `php artisan test tests/Feature/DemoProvisioningTest.php` fails on behavior assertions with the registered no-op command skeleton, not on command lookup or test setup | — | AC4–9 | 1 |
| T002 |  | Implement safe demo provisioning | `php artisan test tests/Feature/DemoProvisioningTest.php` passes; `composer analyse` passes | T001 | AC4–9 | 1 |
| T003 |  | Build the production container | `docker build -t clinics-demo:local .` succeeds; `test "$(docker image inspect clinics-demo:local --format '{{.Config.User}}')" = "app"` confirms non-root | T002 | AC1, AC8–10 | 1 |
| T004 |  | Configure the Render Blueprint | The official Render JSON Schema and static contract checks pass; live CLI semantic validation and initial service creation remain owner actions because the CLI requires a configured workspace | T003 | AC1–3, AC12 | 1 |
| T005 |  | Add PostgreSQL and image CI checks | GitHub Actions reports green `deployment-smoke` checks for PostgreSQL bootstrap, image build, `/up`, and restart durability; existing `quality`, `e2e`, and `php83-compatibility` jobs remain green | T004 | AC1–10, AC12 | 2 |
| T006 | [P] | Document free demo operations | `git diff --check` passes; docs include current-limit sources checked 2026-12-29, setup, exact GitHub protection/check requirements, rollback, secrets, and no-real-data/no-backup warnings | T004 | AC2–3, AC11–12 | 0 |
| T007 |  | Verify the deployment change | Required PHP, frontend, Docker, official Blueprint-schema, and CI checks are recorded; deployment verification and review evidence are complete; owner-only provider actions are explicit; T005 checks are green | T001–T006 | AC1–12 | 0 |

- **T001 — interfaces:** register a no-op `demo:bootstrap` skeleton so tests reach behavior
  assertions before implementation. Tests exercise it against a fresh, missing-secret, unsafe,
  partially marked, and already-initialized database. They assert fail-closed preflight before
  migrations, one admin login, no fixed passwords, synthetic fixture counts, and no duplicate or
  reset on a second run.
- **T002 — interfaces:** consumes `DEMO_ADMIN_PASSWORD` only for first initialization and uses
  Laravel models with explicit synthetic values and no dev-only factory dependency; reads the
  secret through `config('demo.admin_password')` in `config/demo.php`; produces the stable clinic
  (`public-demo` slug), admin, staff, patient, and appointment records or a visible initialization
  error.
- **T003 — interfaces:** consumes the repository source and runtime environment; produces one
  non-root FrankenPHP image whose startup process runs `demo:bootstrap`, derives `APP_URL` from
  `RENDER_EXTERNAL_URL`, derives its `SERVER_NAME` from `$PORT`, trusts forwarded headers only
  when `RENDER=true`, and binds `0.0.0.0:$PORT`.
- **T004 — interfaces:** consumes the built container and owner-configured `sync: false` secrets;
  produces one Render Free web service with an external Supabase PostgreSQL connection. It does
  not provision a Render database or store provider credentials.
- **T005 — interfaces:** consumes the tested bootstrap, image, and Blueprint; produces the
  `deployment-smoke` GitHub check that Render can use for `checksPass`, alongside existing
  `quality`, `e2e`, and `php83-compatibility` checks. CI uses ephemeral test-only values and a
  temporary PostgreSQL service, never the owner's Supabase project.
- **T006 — interfaces:** documents the exact environment names and setup contracts from T002–T004;
  instructs the owner to require pull requests and all four named CI checks on `main` before
  linking Render; it does not include any real secret or user-provided API key.
- **T007 — outputs:** keeps an append-only progress ledger at
  `02-DOCS/wiki/sdd/progress/free-demo-deployment.md` and records final verification and review
  evidence under `02-DOCS/wiki/sdd/verifications/` and `02-DOCS/wiki/sdd/reviews/`. Checks that
  require unavailable provider credentials remain explicitly marked as owner actions, not passed.

## Review Workload Forecast

| Dimension | Forecast | Why |
| --- | --- | --- |
| Estimated changed lines | 900–1,200 | Includes the already-approved spec/plan/analysis, implementation, deployment docs, and required progress/verification/review records |
| Files / areas | 19 | App bootstrap/tests, container, Blueprint, CI, operations docs, and SDD evidence |
| Risk | Maximum tier 2; T005 is planned tier 2, and T001/T002 may elevate on secret/password content | Recompute `rsc risk` on each actual diff; every tier-2 task needs its three-refuter panel and human approval |
| Suggested delivery | One PR, `ask-on-risk` (owner preference confirmed) | The owner chose one cohesive PR despite the 400-line/12-file review budget and this larger estimate; no tier-2 review or human approval gate is waived |
