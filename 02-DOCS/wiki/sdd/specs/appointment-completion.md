---
type: spec
title: Marcar citas como completadas y no asistidas
description: Contrato de comportamiento para transicionar citas activas a estados terminales de atención.
tags: [sdd, spec, appointments]
timestamp: 2026-12-14T00:00:00Z
topic: sdd
slug: appointment-completion
status: approved
branch: feature/appointment-completion
---

# Spec — Marcar citas como completadas y no asistidas

> Slug: `appointment-completion` · Status: draft · Created: 2026-12-14
> Inherits: [constitution](../constitution.md)

## Problem & why

El personal puede crear, reprogramar y cancelar citas, pero no puede registrar cuando una cita se atendió realmente ni cuando el paciente no asistió. Los estados `completed` y `no_show` ya existen en el modelo, pero no hay rutas, service ni UI para llegar a ellos. Esto deja la agenda con citas "activas" que ya ocurrieron, impidiendo liberar el horario y distorsionando los reportes de ocupación.

## Cost of not building it

Una cita atendida o con paciente ausente sigue apareciendo como `scheduled` o `confirmed`. Como las citas activas reservan el horario del doctor y del paciente, una cita obstruida también puede bloquear reservas válidas y los indicadores de la clínica no reflejan la realidad.

## The cheapest alternative

Cambiar el estado directamente en labase de datos. No basta: evade la autorización, las reglas de negocio y no deja rastro controlado en la aplicación.

## Goals

- Admin y receptionist pueden marcar una cita `scheduled` o `confirmed` como `completed` (atendida).
- Admin y receptionist pueden marcar una cita `scheduled` o `confirmed` como `no_show` (paciente no asistió).
- Un doctor puede marcar como `completed` o `no_show` solo sus propias citas asignadas.
- Una cita `completed` o `no_show` deja de reservar horario y no se puede modificar.
- Se conserva el registro y se puede registrar una nota opcional (motivo de no asistencia o nota de evolución).


## Non-goals / out of scope

- Reabrir citas `completed`, `no_show` o `cancelled`.
- Notificar a pacientes o doctores, enviar recordatorios o gestionar citas recurrentes.
- Crear historiales médicos completos o facturas automáticamente al completar una cita.
- Cambiar el paciente, el doctor o el motivo de una cita existente.
- Configurar zonas horarias o cambiar el comportamiento horario existente.

## Users & context

Admin y receptionist administran la agenda de su clínica. Un doctor consulta las citas que tiene asignadas y, a diferencia del flujo de crear/reprogramar/cancelar, puede cerrar sus propias citas como atendidas o no asistidas.

## What the user can do

- Admin y receptionist pueden completar o marcar como no asistida una cita `scheduled` o `confirmed` de su clínica.
- Un doctor puede completar o marcar como no asistida solo una cita `scheduled` o `confirmed` asignada a su usuario.
- Completar cambia el estado a `completed`, conserva el registro y acepta una nota opcional de evolución.
- Marcar como no asistido cambia el estado a `no_show`, conserva el registro y acepta una nota opcional de motivo.
- La nueva nota tiene un máximo de 500 caracteres.
- Una cita `completed`, `no_show` o `cancelled` no se puede completar ni marcar como no asistida de nuevo.
- Liberar el horario: una cita `completed` o `no_show` deja de contar como reserva activa para el doctor y el paciente.


## What result they get

La lista muestra acciones de completar y no-show para citas activas según el rol del usuario. Al completar correctamente, la lista presenta el estado «Completada». Al marcar como no asistido, presenta «No asistió». Cada rol ve solo las acciones que le corresponden y solo sobre citas de su clínica (o asignadas al doctor).

Si se intenta completar o marcar una cita en estado terminal, se informa el error y la cita no cambia. Abandonar la acción no modifica la cita.

## What it must respect

- La matriz aprobada en [autorización por rol](./role-based-access.md) extendida: admin y receptionist gestionan la agenda de su clínica; doctor gestiona solo sus citas asignadas para completar/no-show.
- El aislamiento entre clínicas en consultas y escrituras.
- Las reglas de [prevención de solapamientos](./appointment-overlaps.md): solo `scheduled` y `confirmed` reservan horario.
- La privacidad de datos médicos y el acceso autenticado exigidos por la constitución.


## How it proves it

Las pruebas de feature cubren permisos por rol y clínica, transición a `completed` y `no_show`, estados terminales rechazados, nota opcional con límite de 500 caracteres, liberación del horario y la restricción de que doctores solo actúen sobre sus citas asignadas. La evidencia de cierre conserva la salida de `php artisan test`, `composer analyse`, `vendor/bin/pint --test` y los checks de CI.

## Behaviour

- Main path — un usuario autorizado completa una cita activa; la agenda muestra «Completada» y el registro permanece.
- Main path — un usuario autorizado marca una cita activa como no asistida; la agenda muestra «No asistió» y el horario queda libre.
- Edge case — una cita ya `completed`, `no_show` o `cancelled` no se puede completar ni marcar como no asistida.
- Edge case — un doctor intenta completar o marcar como no asistida una cita de otro doctor; recibe acceso denegado.
- Edge case — un usuario de otra clínica intenta completar o marcar una cita ajena; no obtiene acceso y no muta datos.
- Error path — usuarios sin permiso o citas de otra clínica no se pueden modificar.
- Error path — citas en estado terminal rechazan ambas acciones.

## Acceptance criteria

- Given una cita `scheduled` o `confirmed` de la clínica, When admin o receptionist la marca como `completed`, Then el estado pasa a `completed` y el registro permanece.
- Given una cita `scheduled` o `confirmed` de la clínica, When admin o receptionist la marca como `no_show`, Then el estado pasa a `no_show` y el horario deja de reservarse.
- Given una cita asignada a un doctor, When ese doctor la marca como `completed` o `no_show`, Then la transición se acepta.
- Given una cita asignada a otro doctor, When un doctor intenta marcarla como `completed` o `no_show`, Then recibe `403` y no cambia ningún dato.
- Given una cita de otra clínica, When un usuario intenta marcarla como `completed` o `no_show`, Then no obtiene acceso y no muta datos.
- Given una cita `completed`, `no_show` o `cancelled`, When se intenta completar o marcar como no asistida, Then se rechaza.
- Given una nota opcional, When se completa o marca como no asistida, Then la nota se guarda (máximo 500 caracteres); sin nota, no se muestra contenido vacío.
- Given una cita completada o no asistida, When se consulta el listado, Then la cita ya no reserva horario para el doctor ni el paciente.

## Points to clarify

- **decisión diferida** — registrar quién hizo cada cambio y conservar un historial completo de transiciones; queda fuera de esta entrega.
- **decisión diferida** — permitir revertir una completación o no-show; para esta entrega estos estados son terminales.

## Clarifications

- 2026-12-14 — Completar y no-show son acciones independientes y terminales. *Motivo:* limitar la feature a cerrar el ciclo de vida sin ampliar la edición de citas.
- 2026-12-14 — Los doctores pueden completar o marcar como no asistida solo sus propias citas asignadas. *Motivo:* diferenciar del flujo de crear/reprogramar/cancelar, donde solo admin y receptionist actúan.
- 2026-12-14 — La nota opcional tiene un máximo de 500 caracteres. *Motivo:* mantenerla como una explicación breve y reducir los datos almacenados.
- 2026-12-14 — No se añaden campos nuevos al esquema; se reusa `status` y opcionalmente `cancellation_note` para la nota. *Motivo:* evitar migración innecesaria y mantener la entrega mínima.