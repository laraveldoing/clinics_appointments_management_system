---
type: analysis
title: Análisis — Gestión de pacientes
description: Consistencia entre constitución, spec, plan y tareas antes de implementar.
timestamp: 2026-12-23T18:30:00Z
topic: sdd
slug: patient-management
status: final
---

# Análisis — Gestión de pacientes

GATE: PASS — 0 CRITICAL, 0 HIGH, 1 MEDIUM, 0 LOW.

## Coverage map

| REQ-ID | Spec requirement | Plan section | Task(s) | Status |
| --- | --- | --- | --- | --- |
| R1 | Admin/recepción ven y buscan pacientes activos de su clínica | §2–§5 | T001, T002, T004, T007 | covered |
| R2 | Crear y editar contacto/demografía sin resumen médico | §3–§5 | T002, T005, T007 | covered |
| R3 | Archivar/restaurar sin borrar citas | §2–§5 | T003, T006, T007 | covered |
| R4 | Bloquear archivo con citas scheduled/confirmed | §3–§4 | T003, T006 | covered |
| R5 | Conservar citas históricas y nombre visible | §4 | T003, T006, T008 | covered |
| R6 | Médicos invitados y otros tenants reciben denegación | §2–§3 | T001, T004 | covered |
| R7 | No exponer ni aceptar resumen médico | §0, §3–§5 | T002, T005, T007 | covered |
| R8 | Validación accesible preserva datos válidos | §3, §5 | T002, T005, T007 | covered |
| R9 | Concurrencia nunca deja cita activa con paciente archivado | §3–§5 | T003, T006 | covered |
| R10 | Evidencia completa de closing | §5–§6 | T008 | covered |

## Findings

| # | Severity | Type | Artifact A (loc) | Artifact B (loc) | Conflict | Resolve in |
| --- | --- | --- | --- | --- | --- | --- |
| F1 | MEDIUM | Ambiguity / underspecification | Spec Points to clarify: límites y búsqueda | Plan §7: limits/búsqueda quedan como review-after | El plan puede implementarse con un comportamiento provisional no aprobado por la clínica | clarify |

## Why it matters

- **F1:** nombre, teléfono, correo y búsqueda son supuestos visibles; cambiar el límite o la
  coincidencia después puede alterar la validación y la interfaz.
  Queda registrado como review-after y no cambia el alcance aprobado.

## Recommended routing

1. Resuelta: la constitución ya declara Laravel 13 y PHP 8.3 mínimo.
2. Resuelta: T001 incluye denegación por UI y petición directa para médico, invitado y otro tenant.
3. `clarify`: decidir si los límites actuales y la búsqueda insensible a mayúsculas son
   contractuales o deben ajustarse.
