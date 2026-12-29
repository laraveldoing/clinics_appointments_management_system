---
type: spec
title: Spec — Free demo deployment
description: Prepare a reproducible, no-cost public demo of the Laravel app using synthetic data.
tags: [sdd, spec, deployment, render, supabase]
timestamp: 2026-12-29T17:59:58Z
topic: sdd
slug: free-demo-deployment
status: clarified
branch: feat/render-supabase-free-demo
---

# Spec — Free demo deployment

> Slug: `free-demo-deployment` · Status: clarified · Created: 2026-12-29
> Inherits: [constitution](../constitution.md)

## Problem & why

The application currently has no reproducible public demo environment. A prospective reviewer
cannot try its existing appointment and patient workflows without running it locally. The owner
needs a no-cost demonstration environment that is explicitly limited to fictitious data.

## Cost of not building it

Reviewers will continue to need a local setup or a live walkthrough, making the application harder
to evaluate. This does not block local development, but it prevents a self-service public demo.

## The cheapest alternative

A screen recording or a local demonstration costs less to prepare, but reviewers cannot explore the
application themselves or try its existing workflows.

## Goals

- Make the current application available as a public demo using Render Free and Supabase Free.
- Let the owner configure the initial administrator credential directly in Render without sharing
  it in chat or storing it in the repository.
- Populate the demo with only synthetic clinic, staff, patient, and appointment records so the
  existing workflows can be explored.
- Automatically deploy future changes merged into protected `main` after its required CI
  checks pass, without requiring the assistant to retain a Render API key.
- Make the deployment reproducible from version-controlled configuration and document the free-tier
  limitations and setup steps.

## Non-goals / out of scope

- Production hosting, uptime guarantees, paid plans, or storing real patient or clinical data.
- Creating or connecting the owner's Render or Supabase accounts, entering provider secrets, or
  performing actions in those provider dashboards.
- Deploying unmerged feature branches or bypassing the repository's pull-request and CI checks.
- Adding public registration, staff-management screens, new application features, or a new UI.
- Persisting uploaded files or other application state on the web service's local filesystem.
- Creating demo medical records, clinical summaries, or role-specific demo logins.
- Implementing a clinical-data privacy, retention, encryption, or regulatory-compliance program.
- Treating the free demo as a backup or durable data store.

## Users & context

The project owner connects the repository to Render and configures the hosting providers and demo
administrator's password privately in Render. After that one-time connection, reviewed changes
merged into protected `main` are deployed automatically after CI succeeds. Reviewers use the
deployed application as `admin@clinica.test` to explore existing workflows with fictitious records.
No other demo account has published login credentials. No real clinic, patient, or clinical
information is permitted.

## What the user can do

- The owner can follow repository instructions to configure the demo and its provider secrets.
- After the owner connects the repository to Render once, future changes merged into protected
  `main` deploy automatically after required CI checks pass.
- A reviewer with the demo administrator credentials can sign in and explore the seeded fictitious
  clinic, staff, patients, and appointments. Only the admin login is documented; no role-specific
  demo credentials are provided.
- Guests can open the sign-in page but cannot create accounts or access protected application data.

## What result they get

After the owner configures Render and Supabase, the public demo starts successfully, `GET /up`
returns HTTP 200, and the sign-in page and seeded fictitious workflows are available. The
administrator account uses the password entered by the owner in Render. Data remains in the
database across web-service restarts; temporary suspension and cold starts are acceptable for this
demo. After the one-time GitHub connection, approved changes merged into protected `main` deploy
automatically only after required CI checks pass.

The expected result is checked mechanically through the health route, an authenticated admin
session, and the presence of synthetic records. This does not require changing the current UI.

## What it must respect

- The existing Laravel 13 / PHP 8.3 application and PostgreSQL database remain the application
  stack.
- The application's existing `/up` health route is used; adding a new health endpoint is out of
  scope.
- For this deployment, Laravel 13 / PHP 8.3 in the application manifest and the constitution's
  latest stack amendment are authoritative. Resolving older Laravel 11/12 wording elsewhere in the
  constitution is outside this change.
- Existing authentication and clinic-scoped authorization remain in force; no protected data
  becomes public.
- The repository's pull-request and CI requirements remain the gate for new features; deployment
  automation does not deploy unmerged branches or bypass review.
- The owner performs the one-time Render/GitHub connection in the provider interface. The assistant
  does not need, retain, or transmit a Render API key to deploy commits from the connected branch.
- No password, application key, database connection string, or other secret is committed, written
  into the image, or shared in chat.
- The general development seeder must not expose accounts using its fixed `password` factory
  default in the public demo. Only the admin has a configured, usable demo password; other seeded
  staff accounts have unique random passwords that are neither logged nor disclosed.
- Seeded records must be synthetic. Real patient, clinic, and clinical information must never be
  copied into the demo. No medical records or clinical summaries are seeded.
- The web service's filesystem is temporary. Persistent application records must not depend on
  local files.
- The demo accepts free-plan limitations: Render can suspend an idle service and cause a cold
  start; Supabase Free has limited storage and can pause an inactive project. These limits can
  change and must be documented as current provider terms, not guarantees.
- The work remains on `feat/render-supabase-free-demo` and is delivered through a pull request.

## How it proves it

- Validate the deployment manifest and build the application image without provider credentials.
- Run the existing application tests and focused tests for safe, one-time demo provisioning.
- Verify that the application health route and sign-in route respond, the demo admin can
  authenticate with the configured secret, and seeded records are fictitious.
- Confirm repeat deployment does not reset or duplicate existing demo data, and that persistent
  records survive a web-service restart when backed by the configured database.
- Review the repository diff and built image for secrets; retain test and build output without
  printing secret values.
- Record which provider checks cannot run locally because they require the owner's Render and
  Supabase accounts.
- Verify the deployment trigger is configured for CI-checked commits on protected `main`; the
  owner completes the provider connection once.

## Behaviour

- Main path: the owner configures the providers and initial admin secret; reviewers can sign in to
  explore an application populated with fictitious records using `admin@clinica.test`.
- First setup: missing required credentials or an unreachable database prevents successful
  initialization; the system does not create an account with a fallback password.
- Other seeded staff accounts have non-shared random passwords; only the admin credential is
  available to reviewers.
- Subsequent deployments: existing demo records remain intact and are not reseeded or reset.
- Deployment: after a pull request is merged into protected `main`, Render deploys only after
  required CI checks pass. Unmerged branches are not deployed.
- Failed deployment: the last successful deployment remains live; the failed deploy is visible in
  Render's deployment status.
- Runtime: idle suspension and cold starts are acceptable; a temporary web-service filesystem is
  not treated as durable storage.
- Error paths: startup/configuration failures are visible in deployment status without exposing
  secret values; application debug output is not shown publicly.

## Acceptance criteria

- Given a correctly configured Render service and Supabase database, when `GET /up` is requested,
  then it responds with HTTP 200.
- Given a feature pull request is merged into protected `main` and required CI
  checks pass, when Render receives the connected branch update, then it deploys that commit
  without a manually supplied Render API key.
- Given a feature pull request is unmerged or its required CI checks fail, when a deployment is
  considered, then that feature commit is not deployed.
- Given the owner configured the initial administrator password directly in Render, when that
  administrator signs in as `admin@clinica.test`, then the existing authenticated admin experience
  is available.
- Given the demo is initialized, when a reviewer opens its existing workflows, then at least one
  synthetic clinic, staff user, patient, and appointment are available.
- Given the demo has seeded staff accounts, when their credentials are checked, then none uses the
  known `password` factory default and no non-admin login credentials are published.
- Given a guest opens the public demo, when they have not authenticated, then protected records
  remain inaccessible and no public registration path is available.
- Given the admin password or database configuration is missing or invalid, when initialization
  runs, then it fails visibly and creates no account with a shared or fallback password.
- Given the demo has been initialized, when a later deployment or service restart occurs, then
  existing database records remain and are not duplicated by provisioning.
- Given the deployment artifacts are built and reviewed, when the repository and image are checked,
  then no runtime secrets are present in tracked files, image layers, or build output.
- Given a reviewer follows the setup documentation, when they configure the free providers, then
  the instructions disclose cold starts, inactivity pauses, storage limits, and the prohibition on
  real clinical data.
- Given the owner follows the deployment instructions, when they connect GitHub to Render, then
  they can verify automatic deploys wait for required CI checks and do not require sharing an API
  key in chat or the repository.

## Points to clarify

- **decisión diferida** — role-specific demo logins remain out of scope; only the administrator
  account has credentials that reviewers can use.
- **suposición tomada** — automatic deploys run from protected `main` only after
  required CI checks pass; unmerged pull requests are not deployed. *Base:* the user wants future
  changes deployed autonomously and delegated the mechanism, while this repository requires PRs.
  *Riesgo:* this does not provide deploy previews for feature branches.
- **decisión diferida** — the exact Render region, Supabase connection endpoint, and provider
  dashboard values are selected by the owner during account setup; no credentials are needed in
  this repository or chat.
- **decisión diferida** — actual provider account creation and the live first deployment remain
  outside this repository change and require the owner to configure their accounts.

## Clarifications

- **2026-12-29 — Synthetic fixtures:** the user chose to include a fictitious clinic, staff, patients,
  and appointments so the existing workflows can be explored. No real data or clinical-record
  fixtures are included.
- **2026-12-29 — Administrator identity:** the user confirmed `admin@clinica.test`, the existing
  reserved `.test` sample address.
- **2026-12-29 — Demo access:** the user chose admin-only usable credentials. Other seeded staff
  accounts must not use a fixed/shared password, and their credentials will not be published.
- **2026-12-29 — Health check and runtime:** the repository already exposes `/up`, and its manifest
  declares PHP 8.3 / Laravel 13. This deployment preserves those current facts; older Laravel 11/12
  wording in the constitution is not changed here.
- **2026-12-29 — Future deployments:** the user wants future feature changes deployed autonomously
  and delegated the mechanism. The safe default is automatic deployment from protected `main` after
  required CI checks pass, with a one-time Render/GitHub connection and no
  API key retained by the assistant.

## Decisions

- Use Render Free for the Laravel web service and Supabase Free for PostgreSQL, as previously
  selected by the user.
- Seed the demo with synthetic records; never run the general development seeder with its fixed
  default password on the public service.
- The owner supplies the password for `admin@clinica.test` directly through Render's secret
  configuration.
