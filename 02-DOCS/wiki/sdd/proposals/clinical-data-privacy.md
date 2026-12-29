---
type: proposal
title: Propuesta — Privacidad de datos clínicos
description: Delimitar las decisiones de acceso y protección antes de ampliar el uso de datos clínicos.
timestamp: 2026-12-23T17:55:00Z
topic: sdd
slug: clinical-data-privacy
status: proposal
---

# Propuesta — Privacidad de datos clínicos

## Problem

El sistema ya tiene campos clínicos en su esquema y permite una nota al completar o marcar una cita
como no asistida. La nota se guarda en `cancellation_note` y se muestra a quienes pueden ver la
cita. En los modelos actuales, `clinical_notes` usa cifrado de Laravel, mientras que el resumen
médico, el diagnóstico y el plan de tratamiento no tienen ese cast. No hay todavía pantallas de
gestión de historiales clínicos.

## Intent

Definir qué información clínica se permitirá guardar, quién podrá verla y modificarla, y qué
protecciones deben estar acordadas antes de ampliar esos flujos o usar datos reales.

## Scope / Non-scope

- Revisar por separado las notas asociadas a citas, el resumen médico, los historiales y sus
  adjuntos.
- Acordar clasificación de datos, permisos por rol y clínica, protección en almacenamiento,
  retención y auditoría necesarios.
- No cambiar ni borrar datos existentes durante esta etapa de propuesta.
- No afirmar cumplimiento de una regulación específica sin conocer jurisdicción y requisitos de
  la clínica.
- Mantener fuera del flujo de gestión de contactos de pacientes el resumen médico y el expediente.

## Research input

- `AppointmentService` guarda notas de completación y no-show en `cancellation_note`.
- El listado de citas presenta esa nota para todos los usuarios que pueden ver la cita.
- `MedicalRecord` cifra `clinical_notes`, pero `diagnosis` y `treatment_plan` no tienen cast
  cifrado.
- `Patient` incluye `medical_history_summary` como atributo sin cast cifrado.
- La implementación de acceso a historiales y adjuntos aún no forma parte de las rutas.
- Estas observaciones proceden del código local y no establecen por sí solas obligaciones legales.

## Alternatives considered

1. **Separar y definir una política clínica antes de ampliar esos flujos — recomendada.**
   Evita tratar notas operativas y datos de atención como equivalentes, y permite acordar permisos
   y manejo de claves antes de añadir más accesos.
2. **Mantener una nota genérica en la cita y posponer la política.**
   Reduce el trabajo inicial, pero deja ambiguo si se pueden introducir datos clínicos y quién debe
   verlos.
3. **No construir manejo de información clínica en esta etapa.**
   Mantiene el alcance de pacientes en datos de contacto, pero obliga a evitar datos clínicos en
   las funciones actuales hasta que se decida su tratamiento.

## Tradeoffs

- Cifrar campos puede limitar búsqueda, ordenamiento e índices sobre esos valores.
- Restringir notas por rol puede requerir separar notas administrativas de notas clínicas.
- La política debe contemplar claves, backups, exportaciones, archivos adjuntos y datos ya
  existentes, no solo el esquema principal.

## Risks

- Un formulario de pacientes limitado a contacto no corrige la exposición potencial de notas
  clínicas en el flujo actual de citas.
- La política legal y operativa aplicable depende de la jurisdicción y de los procedimientos de la
  clínica, aún no especificados.

## Rollback

No se propone ningún cambio de código ni migración en esta etapa. Cualquier implementación futura
deberá acordar cómo conservar, migrar o restringir los valores existentes antes de desplegarse.

## Success criteria

- Se distingue qué campos son datos de contacto, notas administrativas o información clínica.
- Se acuerda qué roles pueden leer y modificar cada categoría.
- Se documentan requisitos de almacenamiento, claves, retención, auditoría y tratamiento de
  adjuntos.
- La política resultante tiene una spec separada y criterios verificables antes de implementar
  cambios en los flujos clínicos.

## Open decisions

- ¿La nota de completar/no-show es administrativa o puede contener evolución clínica?
- ¿Qué roles necesitan leer o escribir notas clínicas, diagnósticos, tratamientos y resúmenes?
- ¿Qué reglas de retención, corrección, eliminación y auditoría exige la clínica?
- ¿Qué almacenamiento y controles se requieren para archivos adjuntos?
- ¿Qué jurisdicción y requisitos de cumplimiento aplican?
