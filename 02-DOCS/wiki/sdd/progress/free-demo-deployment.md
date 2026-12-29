---
type: progress
title: Progreso — Despliegue demo gratuito
description: Registro append-only de ejecución y evidencia para el despliegue de demo.
topic: sdd
slug: free-demo-deployment
status: in_progress
branch: feat/render-supabase-free-demo
---

# Progreso — Despliegue demo gratuito

## Contexto aprobado

- Spec: `02-DOCS/wiki/sdd/specs/free-demo-deployment.md` — aprobada.
- Plan: `02-DOCS/wiki/sdd/plans/free-demo-deployment.md` — aprobado.
- Análisis previo: `02-DOCS/wiki/sdd/analysis/free-demo-deployment.md` — PASS.
- Entrega: un PR, según preferencia confirmada por el propietario; los controles tier 2 siguen vigentes.
- Rama: `feat/render-supabase-free-demo`.
- Cambios locales preexistentes en `.gitignore` y `.rsc.json` quedan fuera del PR.

## Registro de tareas

| Tarea | Estado | Evidencia |
| --- | --- | --- |
| T001 | done | The targeted suite fails on five expected bootstrap-behavior assertions with the registered no-op command; `vendor/bin/pint --test` passes. Actual `rsc risk` remains tier 1. |
| T002 | done | Targeted provisioning suite (6 tests/37 assertions), PHPStan, and Pint pass; actual `rsc risk` is tier 1. |
| T003 | done | Pinned Docker build and PostgreSQL container smoke pass; image reports `USER app`/UID 999, `demo:bootstrap` starts without dev-only Faker, `/up` is healthy, and Render enforces `DB_SSLMODE=require`. |
| T004 | done | Official Render JSON Schema and static service/secret contract checks pass; CLI semantic validation requires a workspace and is recorded as an owner action. |
| T005 | done | GitHub Actions `quality`, `e2e`, `php83-compatibility`, and `deployment-smoke` all pass on PR #22; local PostgreSQL image smoke, source/image secret scans, manifest contract, and proxy regression checks also pass. |
| T006 | done | Added the Spanish operator guide with current Render/Supabase free limits, aligned regions, exact branch checks, secret setup, rollback, and synthetic-data/no-backup warnings. |
| T007 | done | Required local and GitHub checks pass; three-round tier-two panel is recorded with no remaining findings; PR #22 is open; live provider configuration and deployment remain owner actions. |

## Cola de decisiones

T005 está planificada como tier 2 y requiere panel de tres refutadores y aprobación humana antes
del merge. T001/T002 pueden escalar por patrones de contraseñas o secretos; recalcular sobre cada
diff real. La puerta de la spec enlazada a la rama pasó antes de iniciar código.

## Notas append-only

- Inicio de implementación: 2026-12-29. T001 comenzará con una prueba de comportamiento roja.
- Antes de T001: `npx @ericrisco/rsc spec gate 02-DOCS/wiki/sdd/specs/free-demo-deployment.md` →
  PASS; la spec declara `feat/render-supabase-free-demo`.
- T001: `php artisan test tests/Feature/DemoProvisioningTest.php` → RED esperado (5 pruebas, 5
  fallos de aserción de comportamiento, 0 errores); `vendor/bin/pint --test ...` → PASS;
  `npx @ericrisco/rsc risk --base origin/main app/Console/Commands/DemoBootstrap.php
  tests/Feature/DemoProvisioningTest.php` → tier 1.
- T002: `php artisan test tests/Feature/DemoProvisioningTest.php` → PASS (6 pruebas, 37
  aserciones); `composer analyse -- --no-progress` → PASS; `vendor/bin/pint --test ...` → PASS;
  `npx @ericrisco/rsc risk --base origin/main app/Console/Commands/DemoBootstrap.php config/demo.php
  tests/Feature/DemoProvisioningTest.php` → tier 1.
- T003: `docker build -t clinics-demo:local .` → PASS; imagen no-root (`app`, UID 999), configuración
  Caddy válida con puerto Render `10000`, sin `.env` ni `.env.example`, con assets y comando Artisan
  presentes; `sh -n docker/start.sh` y `git diff --check` → PASS; riesgo real → tier 1.
- T003 note: Vite reported that the existing font plugin lacks optional `fontaine` optimization;
  asset generation completed successfully. No dependency or UI change was made.
- T004: official Render JSON Schema Draft 2020-12 validation and static checks for Free plan,
  `main`, `checksPass`, `/up`, secret slots, and absence of a Render database → PASS. Render CLI
  v2.46.1 requires a workspace for semantic validation; no login or API key was used.
- T002/T003 correction: the first production-image smoke exposed a call to dev-only Faker through
  model factories while the image installs Composer dependencies with `--no-dev`. The bootstrap
  now creates explicit synthetic records through typed model queries; focused tests, PHPStan,
  Pint, and the rebuilt image pass without installing Faker in production.
- T003 TLS contract: local PostgreSQL smoke uses `DB_SSLMODE=disable` only when `RENDER=false`;
  a separate container check confirms startup refuses that value when `RENDER=true`. Render's
  Blueprint continues to set `DB_SSLMODE=require`.
- T005 local image smoke: pinned PostgreSQL 17 accepts the bootstrap; `/up` returns successfully,
  counts remain `1 clinic, 1 admin, 4 patients, 4 appointments, 0 medical records, 0 attachments`
  after restart, and the production TLS guard passes. The GitHub Actions run remains required.
- T005 review round 1: 8 unique findings. Confirmed F1/F3/F5/F7/F8 were addressed with a
  provisioning marker and single-clinic guard, synthetic fixture and repeat-state assertions,
  source-tree secret scanning, whitespace-only password coverage, and distinct generated-password
  assertions. F2/F4 were refuted as blockers; automated manifest and persistence assertions were
  added. F6 was unproven; Render now trusts forwarded protocol only, with an integration test for
  spoofed client-IP headers. The guide states that data entered after initialization cannot be
  classified automatically and must remain fictitious.
- T005 post-review validation: `php artisan test` → 107 passed, 2 skipped; `composer analyse` and
  Pint → PASS; Render proxy integration test → PASS; CI and Render YAML parse/contract checks →
  PASS; Trivy source scan → 0 findings; production image build and PostgreSQL restart smoke → PASS.
- T005 review round 2: correctness/security lenses reported no significant issues. The tests lens
  reproduced one should-fix: when both `CODESPACES=true` and `RENDER=true`, Codespaces previously
  took precedence and restored broad forwarded-header trust. Render now takes precedence and CI
  explicitly exercises both flags; `CODESPACES=true RENDER=true php artisan test
  tests/Feature/RenderProxyTest.php`, PHPStan, Pint, and workflow YAML parsing pass.
- T005 review round 3: all three lenses approved the focused proxy-precedence fix; no significant
  findings remain. The local ledger records three rounds, 21 findings, all resolved.
- T005 GitHub Actions on PR #22: `quality`, `e2e`, `php83-compatibility`, and `deployment-smoke`
  all passed. The PR remains open; it was not merged and no provider deployment was triggered.
- T007: deployment verification is limited to the reviewed container, local PostgreSQL restart
  smoke, and passing CI. The owner's Render/Supabase setup and live `/up` check remain explicit
  post-merge actions; GitHub did not grant access to query branch-protection settings.
- T006: official Render Free, Render regions/Blueprint, Supabase pricing/connection/regions/backups,
  and GitHub protected-branch sources were checked on 2026-12-29 and linked from
  `02-DOCS/wiki/stack/deployment.md`.
