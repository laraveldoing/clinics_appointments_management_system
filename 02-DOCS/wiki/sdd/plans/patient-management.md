---
type: plan
title: Plan — Gestión de pacientes
description: Plan técnico de estructura para gestionar datos de contacto y archivo reversible sin ampliar el expediente clínico.
tags: [sdd, plan, patients]
timestamp: 2026-12-23T18:20:00Z
topic: sdd
slug: patient-management
status: approved
---

# Plan — Gestión de pacientes

> Spec: [../specs/patient-management.md](../specs/patient-management.md) · Constitution: [../constitution.md](../constitution.md) · Status: approved
> Last updated: 2026-12-23

## 0. Global Constraints

- **Stack:** PHP 8.3 mínimo, Laravel 13 actual del repositorio, Eloquent y PostgreSQL/MySQL según el entorno.
- **Arquitectura:** controladores delgados; Form Requests para validación y autorización; políticas/gates para acceso; capa de servicio solo para lógica compartida; Eloquent para persistencia.
- **Privacidad:** pacientes y recursos clínicos se filtran por clínica; el formulario no acepta ni muestra `medical_history_summary`.
- **Archivo:** solo se archiva un paciente sin citas `scheduled` o `confirmed`; archivar/restaurar conserva citas e identificador.
- **Base de datos:** cambios de estado usan la operación de borrado lógico existente de Eloquent.
- **Calidad:** Pint, PHPStan, PHPUnit/Pest y la suite aplicable de Playwright deben pasar; no silenciar errores.
- **Autoría:** commits convencionales con prefijo gitmoji; sin Co-Authored-By de IA ni pie generado.

## 1. Context & constraints

- La spec exige búsqueda y mantenimiento de contacto/demografía por admin y recepción, con acceso denegado a médicos y otras clínicas (`spec §Acceptance #1–#13`).
- El plan reutiliza el modelo existente `Patient`, su relación con `Clinic` y el borrado lógico ya definido.
- El esquema actual ya contiene nombre, apellidos, teléfono, correo, fecha de nacimiento, género, dirección y resumen médico; solo la interfaz y el contrato de gestión excluyen el resumen médico.
- El aislamiento, la matriz de permisos y la auditoría existente siguen los principios de la constitución.
- Fuera de alcance: cuentas de pacientes, expediente clínico, adjuntos, duplicados, exportación masiva y datos clínicos.

## 2. Architecture

```text
[ Navegador ] --HTTP protegido/CSRF--> [ Routes ]
        |                                   |
        v                                   v
[ Blade patient views ] <-result-- [ Controllers delgados ]
                                           |
                                           v
                                  [ Form Requests ]
                                           |
                                           v
                            [ Policies / clinic scope ]
                                           |
                                           v
                           [ Patient service / Eloquent ]
                                           |
                                           v
                                    [ patient rows ]
```

- **Routes** (interno) — expone listados, creación, edición, archivo y restauración bajo autenticación.
- **Patient controllers** (interno) — reciben formularios y delegan validación, autorización y reglas de negocio.
- **Form Requests** (interno) — definen contrato de entrada y mensajes accesibles en español.
- **Patient policy** (interno) — permite gestionar solo a admin y recepción del mismo ámbito de clínica.
- **Patient service** (interno) — verifica citas activas y realiza archivo/restauración de forma consistente.
- **Patient model/Eloquent** (interno) — mantiene SoftDeletes, datos permitidos y relaciones existentes.
- **Blade views** (interno) — presentan lista activa/archivada, búsqueda y formularios sin resumen médico.

**Top architectural decision:** mantener `Patient` y usar un service pequeño para operaciones sensibles de archivo/restauración, porque las pruebas concurrentes exigen comprobar citas activas y cambiar el estado bajo una unidad de consistencia sin duplicar reglas en controladores.

## 3. Interfaces & contracts

```text
PatientService.archive(PatientId, ClinicId) -> ArchivedPatient | ActiveAppointmentsError | Forbidden
  - precondition: usuario autorizado y paciente pertenece a su clínica
  - invariant: si existe scheduled/confirmed, el registro no cambia
  - postcondition: el registro queda archivado y citas históricas conservan nombre e identificador

PatientService.restore(PatientId, ClinicId) -> RestoredPatient | Forbidden
  - postcondition: el registro vuelve a active y puede usarse en citas nuevas

PatientFormRequest.create/update -> valid input / field errors preserving submitted values
  - accepted: first_name, last_name, phone, email, birth_date, gender, address
  - excluded: medical_history_summary y todo campo clínico
  - invariant: el servidor rechaza y no persiste un campo no permitido

PatientPolicy.manage(User, Clinic) -> allow | deny
  - allow solo: admin o recepcionista
  - deny: médico, invitado y usuario de otra clínica
```

## 4. Data model & flow

**Entities**

- **Patient** — contacto/demografía existente y relación con Clinic, appointments, medical records e invoices.
- **Appointment** — puede estar scheduled/confirmed/histórica; determina si el archivo está permitido.
- **Clinic** — delimita búsqueda, creación y acceso.

**Primary flow** (`admin/recepción crea, busca o edita`)

1. La ruta autenticada valida entrada y ámbito de clínica.
2. La política permite solo admin/recepción.
3. El Form Request conserva valores válidos ante errores y rechaza campos clínicos.
4. Eloquent crea/actualiza el paciente dentro de la clínica autenticada.
5. La vista devuelve lista, búsqueda o ficha actualizada sin resumen médico.

**Primary flow** (`archivo/restauración`)

1. El service obtiene el paciente dentro del ámbito de clínica.
2. Comprueba citas activas bajo el límite de consistencia definido por el stack de base de datos.
3. Si existen citas activas, devuelve un error sin cambiar pacientes ni citas.
4. Si no existen, aplica SoftDeletes; restaurar revierte el estado.

- Consistency boundaries: verificación de citas activas y archivo son una operación transaccional.
- Migration impact: se reutilizan campos y SoftDeletes existentes; no se espera migración para el primer alcance.

## 5. Testing strategy

| Acceptance criterion | Level | Asserts | Fakes / mocks |
| --- | --- | --- | --- |
| AC1–AC3, búsqueda/aislamiento | feature | lista y búsqueda contienen solo registros activos de la clínica | base de datos aislada; datos reales |
| AC4, edición conserva citas | integration/feature | actualización cambia solo contacto/demografía y mantiene relaciones | base real |
| AC5–AC8, archivo/restauración | feature | estado activo/archivado y bloqueo por citas activas | base real |
| AC9, citas históricas | feature | nombre visible dentro del alcance ya permitido | base real |
| AC10–AC12, permisos/clínica | feature/adversarial | médico, invitado y otro tenant reciben denegación | base real |
| AC13, datos clínicos no se aceptan | feature | resumen médico no se expone ni persiste desde el flujo | base real |
| Main UI | Playwright | lista, búsqueda, alta, edición, archivo/restauración | base de prueba aislada |

- PHPUnit/Pest prueba contratos y privilegios sin navegador.
- Playwright prueba el flujo visible principal una vez por rol permitido.
- Las pruebas de concurrencia deben usar PostgreSQL solo cuando estén habilitadas por el entorno.

## 6. Sequencing & dependencies

1. Red: crear pruebas de autorización, aislamiento y búsqueda. — depends on: none — [serial]
2. Red: crear pruebas de validación y creación/edición. — depends on: T001 — [serial]
3. Red: crear pruebas de archivo/restauración y concurrencia. — depends on: T001 — [serial]
4. Implementar política, scopes y rutas protegidas. — depends on: T001 — [serial]
5. Implementar formularios, vistas y operaciones de paciente. — depends on: T002, T003, T004 — [serial]
6. Añadir recorrido Playwright y evidencia. — depends on: T005 — [serial]

- Parallel candidates: T001 y preparación de pruebas de UI no comparten estado, pero el UI depende del contrato y se ejecuta después.
- Hard ordering constraints: autorización antes de cualquier vista; archivo antes de UI; concurrencia antes de merge.

## 7. Risks & open decisions

**Risks**

| Risk | Trigger | Impact | Mitigation / spike to retire it |
| --- | --- | --- | --- |
| Registro archivado con cita activa concurrente | archivo y creación compiten | cita activa queda asociada a paciente archivado | bloqueos transaccionales sobre paciente y verificación de citas activa |
| Exposición a otro tenant | identificador directo o falta de scope | fuga de datos | scope por clinic_id en todas las consultas y política por recurso |
| Resumen médico expuesto o editable | Fillable, vista o request amplio | ampliación no aprobada de datos clínicos | allowlist explícita y prueba negativa |
| Supuestos de límites/búsqueda incorrectos | clínica necesita coincidencias distintas | UX o registro incorrecto | asumir contrato actual como review-after; no bloquear el plan |

**Open decisions**

- Ninguna decisión de implementación bloqueante. Los límites actuales de nombre, teléfono y correo y la
  búsqueda insensible a mayúsculas quedan como supuestos registrados en la spec.
- El cifrado, acceso y retención de datos clínicos están fuera de esta entrega y requieren spec aparte.

## Tasks

| ID | [P] | Title | Done-check | Depends-on | Trace | Risk forecast |
| --- | --- | --- | --- | --- | --- | --- |
| T001 |  | Add patient authorization and tenant-isolation tests | `php artisan test tests/Feature/PatientAuthorizationTest.php` → green; direct doctor/guest/foreign-clinic requests denied; Playwright verifies the doctor/guest/foreign-clinic UI and direct paths are denied | — | AC10–AC12 | Tier 2 |
| T002 |  | Add patient search, create, and update tests | `php artisan test tests/Feature/PatientManagementTest.php` → green for active-list, search, create, update and validation | T001 | AC1–AC4, AC13 | Tier 1 |
| T003 |  | Add archive, restore, and active-appointment tests | `php artisan test tests/Feature/PatientArchiveTest.php` → green; archived/historical cases proven | T001 | AC5–AC9 | Tier 2 |
| T004 |  | Implement patient policy, routes, and clinic-scoped queries | targeted feature tests T001–T003 → green and unauthorized requests remain denied | T001 | AC10–AC12 | Tier 2 |
| T005 |  | Implement patient form requests and create/update operations | T002 → green; allowed fields persist and `medical_history_summary` is rejected | T002, T004 | AC2–AC4, AC13 | Tier 1 |
| T006 |  | Implement archive and restore service operations | T003 → green; active-citation conflict has no state change | T003, T004 | AC5–AC9 | Tier 2 |
| T007 |  | Build active/archive patient views and accessible forms | Playwright patient-management flow → green and Blade fields remain limited to approved data | T005, T006 | AC1–AC13 | Tier 1 |
| T008 |  | Run full closing verification | PHPUnit, PHPStan, Pint and Playwright → green; spec acceptance evidence is linked | T007 | AC1–AC13 | Tier 2 |

Generated by tasks on 2026-12-23.
