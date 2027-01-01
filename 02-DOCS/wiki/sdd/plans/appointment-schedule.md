---
type: plan
title: Plan — Agenda operativa y disponibilidad
description: Technical plan for the appointment schedule view, doctor filtering, and available slots.
tags: [sdd, plan]
timestamp: 2027-01-01T11:53:57Z
topic: sdd
slug: appointment-schedule
status: draft
---

# Plan — Agenda operativa y disponibilidad

> Spec: [../specs/appointment-schedule.md](../specs/appointment-schedule.md) · Constitution: [../constitution.md](../constitution.md) · Status: draft
> Last updated: 2027-01-01

## 0. Global Constraints

- **PHP / Laravel:** PHP 8.3 mínimo y Laravel 13; usar Blade, Eloquent y Form Requests o parámetros validados por el controlador.
- **Authorization:** toda consulta usa `Gate::authorize('viewAny', Appointment::class)` y aplica el límite de clínica antes de cargar datos.
- **Clinic isolation:** cada consulta solo incluye citas de `auth()->user()->clinic_id`.
- **Doctor scope:** usuarios con rol `doctor` solo ven citas cuyo `user_id` es el usuario autenticado.
- **Active states:** solo `scheduled` y `confirmed` ocupan intervalos.
- **Language:** labels y mensajes visibles en español.
- **Accessibility:** WCAG 2.2 AA: semántica, navegación por teclado, foco visible y objetivo táctil mínimo.
- **Schedule assumptions:** 08:00–18:00 y intervalos de 30 minutos hasta que exista configuración laboral.
- **Out of scope:** no rutas de creación desde huecos, no configuración laboral, no sincronización externa y no migraciones.

## 1. Context & constraints

- El spec exige una vista diaria/semanal, filtros por médico y navegación por fecha: spec §Acceptance.
- La constitution exige controladores delgados, acceso por Policy/Gate y PHPStan/Pint/pruebas verdes.
- El comportamiento actual debe conservarse: el listado paginado sigue en `/appointments`.
- Las citas deben seguir usando `start_time`, `end_time`, `status`, `clinic_id` y `user_id`.
- No se requiere nuevo almacenamiento ni migración.

## 2. Architecture

```text
[ Browser ]
    |
    v
[ Schedule route ] -> [ AppointmentController::schedule ]
                          |
                          v
                    [ ScheduleQuery service ]
                          |
                          v
                    [ Appointment Eloquent query ]
                          |
                          v
[ Blade schedule view ] <- [ schedule data model ]
```

- **Schedule route** (internal) — recibe fecha, vista y filtro; valida el rango antes de consultar.
- **AppointmentController** (internal) — autoriza, delega la consulta y presenta el resultado.
- **ScheduleQuery** (internal) — construye el rango diario/semanal, aplica clínica/rol/médico y devuelve citas agrupadas.
- **ScheduleData** (internal) — genera los intervalos de 30 minutos y marca ocupados/libres.
- **Blade schedule view** (internal) — presenta navegación, filtros y agenda responsiva.

**Top architectural decision:** mantener el calendario como una vista derivada de las citas existentes.
No se crea una entidad de disponibilidad ni una migración. Esta decisión reutiliza el modelo existente
y evita duplicar horarios que podrían divergir de las citas reales.

## 3. Interfaces & contracts

```text
GET /appointments/schedule
  inputs: date?: ISO date; view?: day|week; doctor_id?: integer
  success: 200 with schedule data
  errors: unauthenticated -> login; invalid date/view/doctor -> 422 or safe redirect
  invariant: only appointments in auth user's clinic; doctor users remain limited to own user_id

ScheduleQuery.build(clinicId: integer, user: User, date: Date, view: day|week, doctorId?: integer)
  -> ScheduleViewData
  - reads no records outside clinic
  - doctorId must belong to clinic for admin/receptionist
  - active appointments = status scheduled|confirmed

ScheduleData.slots(dateRange: DateRange, appointments: AppointmentCollection)
  -> { start: time, end: time, status: free|busy, appointments: [...] }[]
  - fixed range 08:00–18:00
  - 30-minute steps
  - an appointment overlaps its containing slot and no canceled/no-show/completed status creates a busy slot
```

## 4. Data model & flow

**Entities**

- **Appointment** — existing fields `start_time`, `end_time`, `status`, `clinic_id`, `user_id`.
- **User** — existing doctor identity and role.
- **ScheduleViewData** — derived in memory; no persistence.

**Primary flow**

1. The authenticated user opens `/appointments/schedule`.
2. The route validates date/view/filter inputs.
3. The controller authorizes the action and delegates the clinic-safe query.
4. The query loads active and inactive appointments for the requested range and scope.
5. The view data groups appointments by date and generates 30-minute slots.
6. Blade renders navigation, doctor filter and the responsive schedule.

- Consistency boundaries: each read is one query per range plus a clinic/user scope check.
- Migration impact: none.

## 5. Testing strategy

| Acceptance criterion | Level | Asserts | Fakes / mocks |
| --- | --- | --- | --- |
| Spec AC1–AC2 clinic and doctor scope | Feature | guest redirect; cross-clinic hidden; doctor own appointments only | Real SQLite DB; real auth |
| Spec AC3 doctor filter | Feature | filter by valid clinic doctor; reject other-clinic doctor | Real SQLite DB |
| Spec AC4–AC5 day/week ranges | Feature/unit | only selected dates; Monday start for week | Real dates |
| Spec AC6–AC7 occupancy | Unit/Feature | scheduled/confirmed busy; canceled/completed/no_show free | Real appointment records |
| Spec AC8 outside range | Feature/unit | out-of-hours appointment remains visible and not converted to free | Real appointment records |
| Spec AC9–AC10 responsive/navigation | E2E/Feature | navigation controls and accessible mobile layout | Browser + real test user |

- PHPUnit remains the primary backend runner.
- Playwright covers the responsive agenda route if E2E infrastructure is available.
- Real SQLite or PostgreSQL behavior is used for the query scope; no mock of authorization.

## 6. Sequencing & dependencies

1. T001–T002: add failing feature tests and implement schedule range authorization. — serial.
2. T003–T004: add failing unit/feature tests and implement occupancy grouping. — depends on T002.
3. T005–T006: add failing view/E2E checks and implement responsive Blade UI. — depends on T004.
4. T007: run focused suite, PHPStan, Pint and full suite. — depends on all.

- Parallel candidates: backend tests and UI fixture planning can proceed after T002, but implementation should remain serial to avoid shared file changes.
- Hard ordering: authorization/query before UI; UI is not a substitute for server-side filtering.

## 7. Risks & open decisions

**Risks** (ranked, most likely/impactful first)

| Risk | Trigger | Impact | Mitigation / spike to retire it |
| --- | --- | --- | --- |
| Assumed 08:00–18:00 differs from clinic hours | Existing clinics have no schedule | Out-of-hours overlap or misleading slots | Keep range constants isolated and document the later configuration seam |
| Multi-day appointments | End time is outside selected day | Slot calculation misses or duplicates occupancy | Split overlaps by selected day; test boundary and contiguous intervals |
| Mobile readability | Table has many columns | Users lose context or horizontal scrolling dominates | Use a responsive stacked layout with header labels and semantic tables |
| Authorization bypass via manipulated doctor_id | Filter accepts a foreign doctor | Cross-clinic data leak | Validate doctor belongs to clinic and reapply clinic scope in the query |

**Open decisions** (no blocking user input; assumptions recorded in the spec)

- Clinic-specific opening hours remain deferred.
- Click-to-create remains deferred.

## Tasks
<!-- generated by tasks on 2027-01-01; IDs are stable, do not renumber -->

| ID | [P] | Task | Done-check | Depends-on | Trace | Risk |
| --- | --- | --- | --- | --- | --- | --- |
| T001 |  | Add schedule authorization and range feature tests | `php artisan test tests/Feature/AppointmentScheduleTest.php` fails for missing route/access before implementation | — | AC1–AC2, AC4–AC5 | 1 |
| T002 |  | Implement schedule route and clinic-safe range query | T001 test green; admin/receptionist sees clinic range and doctor sees own range | T001 | AC1–AC2, AC4–AC5 | 1 |
| T003 |  | Add doctor filter and occupancy tests | `php artisan test tests/Feature/AppointmentScheduleTest.php tests/Unit/AppointmentScheduleTest.php` fails before implementation | T002 | AC3, AC6–AC8 | 1 |
| T004 |  | Implement doctor filter and 30-minute occupancy grouping | T003 tests green; active states occupy slots, inactive states leave slots free | T003 | AC3, AC6–AC8 | 1 |
| T005 |  | Add responsive agenda view checks | E2E/feature check fails before UI implementation for navigation and mobile semantics | T004 | AC9–AC10 | 1 |
| T006 |  | Implement responsive Blade agenda and navigation | T005 checks green; day/week navigation, doctor filter and no-results state are visible | T005 | AC9–AC10 | 1 |
| T007 |  | Run full verification and review | `composer analyse`, `php artisan test`, `vendor/bin/pint --test`, and focused E2E pass | T002, T004, T006 | all ACs | 1 |

**T002 — Interfaces**
- Consumes: `auth()->user()`; existing `Appointment` and `User` Eloquent models; date, view and doctor_id request inputs.
- Produces: `GET /appointments/schedule -> 200 ScheduleViewData | 302 login | 422 invalid input`.
- Invariant: all records are clinic-scoped before role scoping.

**T004 — Interfaces**
- Consumes: schedule range and active/inactive appointments from T002.
- Produces: slot records with `{ start, end, status: free|busy, appointments }`.
- Invariant: only `scheduled` and `confirmed` create busy slots; interval overlap uses `[start, end)`.

**T006 — Interfaces**
- Consumes: schedule view data from T002/T004.
- Produces: accessible Spanish HTML for day/week, filters, navigation and empty state.
- Invariant: no action may expose a foreign-clinic or foreign-doctor record.

## Review Workload Forecast

| Dimension | Forecast | Why |
| --- | --- | --- |
| Estimated changed lines | 300–500 | controller/query/view/tests plus responsive Blade CSS |
| Files / areas | 8–12 | route, controller or service, view, tests and maybe CSS |
| Risk | max tier 1 | no schema, deployment or secret change is planned |
| Suggested delivery | single-pr | within the review budget and low predicted risk |
