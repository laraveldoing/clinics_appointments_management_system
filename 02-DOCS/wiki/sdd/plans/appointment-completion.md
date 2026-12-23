---
type: plan
title: Plan — Marcar citas como completadas y no asistidas
description: Plan técnico para transicionar citas activas a estados terminales de atención.
tags: [sdd, plan, appointments]
timestamp: 2026-12-14T00:00:00Z
topic: sdd
slug: appointment-completion
status: implemented
branch: feature/appointment-completion
---

# Plan — Marcar citas como completadas y no asistidas

> Spec: [../specs/appointment-completion.md](../specs/appointment-completion.md) ·
> Constitution: [../constitution.md](../constitution.md) · Status: draft

## 0. Global Constraints

- **Role scope:** "Admin y receptionist pueden completar o marcar como no asistida citas `scheduled` o `confirmed` de su clínica." "Un doctor puede completar o marcar como no asistida solo sus propias citas asignadas."
- **Reserved statuses:** Solo `scheduled` y `confirmed` reservan horario. `completed`, `no_show` y `cancelled` no reservan.
- **Terminal states:** Una cita `completed`, `no_show` o `cancelled` no se puede completar ni marcar como no asistida de nuevo.
- **New time:** No aplica — no hay cambio de fecha, solo transición de estado.

## 1. Context & constraints

- Los criterios de aceptación de la spec fijan el alcance: transición a `completed`/`no_show`, permisos por rol y clínica, estados terminales, nota opcional y liberación de horario.
- La spec de [prevención de solapamientos](../specs/appointment-overlaps.md) ya fija que solo `scheduled` y `confirmed` reservan horario; al pasar a `completed`/`no_show` se libera el slot automáticamente.
- La constitución requiere Form Requests para autorización/validación, capa de servicio para lógica de negocio, políticas centralizadas, pruebas y formato limpio.
- Fuera de alcance: reabrir citas, historial de auditoría, notificaciones, citas recurrentes, campos nuevos en el esquema.
- La cancelación ya usa `cancellation_note`; se reusa el mismo campo para la nota de completación/no-show para evitar migración.

## 2. Architecture

```text
[Appointment list and actions] (INTERNAL)
              |
              v
[Authenticated routes + AppointmentPolicy + Form Requests] (INTERNAL)
              |
              v
[AppointmentController] (INTERNAL, HTTP orchestration)
              |
              v
[AppointmentService] (INTERNAL, terminal state transitions)
        |                   |
        |                   +-- shared availability rule (slot release)
        v
[Appointments data]
              |
              v
[PostgreSQL / SQLite] (EXTERNAL infrastructure)
```

- **AppointmentPolicy** — autoriza `complete` y `markNoShow` usando role, clinic ownership y, para doctores, asignación directa de la cita.
- **Form Requests** — validan la nota opcional (máximo 500 caracteres) y rechazan peticiones de roles no autorizados.
- **AppointmentController** — sirve las acciones y traduce resultados del service en redirecciones, errores de validación y mensajes de estado.
- **AppointmentService** — posee las transacciones `markAsCompleted()` y `markAsNoShow()` y libera el slot al cambiar de estado activo a terminal.
- **Blade views** — exponen acciones de completar y no-show solo a roles autorizados y muestran la nota opcional dentro del alcance de visibilidad existente.

**Decisión arquitectónica:** centralizar las transiciones de estado terminal en el servicio existente y reusar el campo `cancellation_note` para la nota opcional, evitando una migración de esquema.

## 3. Interfaces & contracts

```text
AppointmentPolicy.mayComplete(user, appointment) -> allowed | denied
  - precondition: user is authenticated
  - invariant: admin/receptionist of the appointment's clinic, OR the doctor assigned to the appointment

AppointmentPolicy.mayMarkNoShow(user, appointment) -> allowed | denied
  - precondition: user is authenticated
  - invariant: admin/receptionist of the appointment's clinic, OR the doctor assigned to the appointment

AppointmentService.markAsCompleted(appointment, ?note) -> completed appointment | invalid state | conflict
  - precondition: appointment status is scheduled or confirmed
  - invariant: note is optional, max 500 characters
  - postcondition: status is completed, record remains, slot is released

AppointmentService.markAsNoShow(appointment, ?note) -> no-show appointment | invalid state | conflict
  - precondition: appointment status is scheduled or confirmed
  - invariant: note is optional, max 500 characters
  - postcondition: status is no_show, record remains, slot is released
```

El payload acepta solo una nota opcional (`cancellation_note`). No puede alterar `clinic_id`, `patient_id`, `user_id`, `reason` ni `status`.

- **Cancellation note:** Se reusa el campo existente `cancellation_note` (máximo 500 caracteres) para la nota opcional de completación o no-show.
- **Tenant boundary:** La clínica del usuario autenticado sigue siendo el límite principal de cada consulta.
- **Privacy:** Los datos médicos se tratan con el mínimo necesario (principio de mínimo acatamiento).
- **Authorization:** Autenticación y autorización con Laravel/Auth + policies y gates; sin lógica de permisos dispersa en controladores.
- **Branching:** Trabajo en rama desde `main`; merge por Pull Request. No push directo a `main`.
- **Quality:** Código formateado y linter-clean en cada commit (`pint`, cero advertencias). Pruebas PHPUnit rojo→verde→refactorizar. `composer analyse` con cero errores.
- **Database:** PostgreSQL 16 local; CI usa SQLite en memoria.


## 4. Data model & flow

**Entities**

- **Appointment** — existente: clinic, patient, doctor, start/end, status, reason, cancellation_note. Se reusa `status` para `completed`/`no_show` y `cancellation_note` para la nota opcional. Sin campos nuevos.
- **User** — clínica y rol determinan la acción permitida.
- **Patient** — permanece vinculado a la cita.

**Complete flow**

1. Un usuario autorizado abre la acción de completar para una cita activa en su clínica (o asignada al doctor).
2. Se presenta una nota opcional de evolución.
3. El service valida que la cita esté en estado `scheduled`/`confirmed`, cambia a `completed`, guarda la nota opcional y libera el slot en una transacción.
4. El usuario vuelve al listado y ve la cita como «Completada».

**No-show flow**

1. Un usuario autorizado abre la acción de no-show para una cita activa en su clínica (o asignada al doctor).
2. Se presenta una nota opcional de motivo.
3. El service valida que la cita esté en estado `scheduled`/`confirmed`, cambia a `no_show`, guarda la nota opcional y libera el slot en una transacción.
4. El usuario vuelve al listado y ve la cita como «No asistió».

- **Consistency boundary:** cambio de estado y nota se escriben en una misma transacción.
- **Migration impact:** ninguna (se reusan campos existentes).
- **Slot release:** al pasar de `scheduled`/`confirmed` a `completed`/`no_show`/`cancelled`, la cita deja de filtrarse en `assertAvailable` (que solo considera estados `scheduled` y `confirmed`).


## 5. Testing strategy

| Acceptance criterion | Level | Asserts | Fakes / mocks |
| --- | --- | --- | --- |
| AC1: admin/receptionist complete appointment | Integration | Status becomes `completed`, record remains, slot released | No database fake |
| AC2: admin/receptionist mark no-show | Integration | Status becomes `no_show`, record remains, slot released | No database fake |
| AC3: doctor completes own appointment | Integration | Doctor can complete assigned appointments only | No database fake |
| AC4: doctor cannot complete other's appointment | Integration | 403 forbidden, no data mutation | Authenticated test user |
| AC5: clinic boundary | HTTP feature | Cross-clinic requests reveal no appointment and do not mutate data | Separate clinic fixtures |
| AC6: terminal states rejected | Integration | `completed`/`no_show`/`cancelled` reject both actions | No database fake |
| AC7: note limit | Integration | Note max 500 characters; optional note accepted | No database fake |
| AC8: UI visibility | HTTP feature | List shows actions only to authorized roles and active appointments | Authenticated test user |

- Los tests de feature cubren permisos por rol y clínica, transiciones a `completed`/`no_show`, estados terminales, límite de nota y visibilidad UI.
- No se mockea la transacción ni la consulta de disponibilidad en tests que prueban estado persistido, tenencia o comportamiento de conflicto.

## 6. Sequencing & dependencies

1. Add failing completion/no-show feature tests — no dependencies — serial.
2. Implement policy methods `mayComplete` and `mayMarkNoShow` — depends on step 1 — serial.
3. Implement service methods `markAsCompleted` and `markAsNoShow` — depends on steps 1–2 — serial.
4. Add Form Requests for completion and no-show validation — depends on step 3 — serial.
5. Add controller actions, routes and Blade views — depends on steps 3–4 — serial.
6. Run focused tests, PHPStan, the full suite and Pint — depends on steps 1–5 — serial.

- Parallel candidates: none. El flujo de transiciones de estado toca el mismo camino y debe integrarse secuencialmente.

## 7. Risks & open decisions

| Risk | Trigger | Impact | Mitigation |
| --- | --- | --- | --- |
| A doctor completes another doctor's appointment | Missing ownership check in policy | Unauthorized state change | Scope policy to clinic + assigned doctor; test with cross-doctor fixtures |
| Cross-clinic completion/no-show | Missing clinic scoping | Data disclosure across clinics | Clinic-scoped lookup in policy; assert no mutation in tests |
| Stale slot remains reserved | Transition not reflected in availability rule | Double booking after completion | `assertAvailable` only considers `scheduled`/`confirmed`; covered by existing tests |
| Note exceeds 500 chars | Missing validation | Excessive stored data | Form Request validation; test boundary |

**Open decisions:** Ninguna. La spec deja solo explícitamente diferido el historial de auditoría y la reversión.


## Tasks

| ID | [P] | Task | Done-check | Depends-on | Trace | Risk |
| --- | --- | --- | --- | --- | --- | --- |
| T001 |  | Add failing completion/no-show feature tests | `php artisan test tests/Feature/AppointmentCompletionTest.php --compact` fails on missing lifecycle behavior | — | AC1–8 | 1 |
| T002 |  | Implement policy methods for complete/no-show | Policy authorizes admin/receptionist and assigned doctor correctly | T001 | AC3–5 | 1 |
| T003 |  | Implement service methods for terminal transitions | `php artisan test tests/Feature/AppointmentCompletionTest.php --compact` passes for AC1–2, AC6–7 | T001, T002 | AC1–2, AC6–7 | 1 |
| T004 |  | Add Form Requests for completion/no-show | Validation rejects >500 char notes and unauthorized roles | T003 | AC4–5, AC7 | 1 |
| T005 |  | Add controller actions, routes and Blade views | UI exposes actions to authorized roles; tests pass including UI visibility | T003, T004 | AC8 | 1 |
| T006 |  | Verify the completed feature | `composer analyse && php artisan test && vendor/bin/pint --test && git diff --check` passes | T001–T005 | AC1–8 | — |

## Review Workload Forecast

| Dimension | Forecast | Why |
| --- | --- | --- |
| Estimated changed lines | 200–300 | Policy, service, requests, controller, routes, Blade, tests |
| Files / areas | 8–10 | Policy, service, requests, controller, routes, Blade, tests, docs |
| Risk | Max tier 1 | No schema changes; reuses existing fields and patterns |
| Suggested delivery | One PR to `main` | Human merge approval remains mandatory |

## Implementation evidence

- `php artisan test tests/Feature/AppointmentCompletionTest.php --compact` → 20 passed, 59 assertions.
- `php artisan test --compact` → 89 passed, 1 skipped (PostgreSQL concurrency), 297 assertions.
- `vendor/bin/pint --test` → passed, 67 files, zero style issues.
- `composer analyse` → passed, zero errors.
- `composer validate --no-check-publish --no-interaction --strict` → valid.
- `git diff --check` → passed.
- `composer audit` → 28 pre-existing advisories in third-party dependencies (guzzle, symfony), none introduced by this feature.