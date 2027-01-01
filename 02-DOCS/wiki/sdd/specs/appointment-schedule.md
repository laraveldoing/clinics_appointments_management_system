---
type: spec
title: Spec — Agenda operativa y disponibilidad
description: WHAT and WHY for a daily/weekly appointment schedule with doctor filtering and occupied/free slots.
tags: [sdd, spec]
timestamp: 2027-01-01T11:53:57Z
topic: sdd
slug: appointment-schedule
status: planned
---

# Spec — Agenda operativa y disponibilidad

> Slug: `appointment-schedule` · Status: draft · Created: 2027-01-01
> Inherits: [constitution](../constitution.md)

## Problem & why

Recepción y administración necesitan ver la agenda por fecha y médico. El listado paginado actual
ordena todas las citas como filas y no permite identificar rápidamente una jornada libre u ocupada.

## Cost of not building it

La operación seguirá buscando citas fila por fila y comparando horarios manualmente. Esto aumenta
el tiempo para asignar o reprogramar citas y puede llevar a citas redundantes fuera de franjas útiles.

## The cheapest alternative

Conservar el listado actual y filtrar por fecha desde SQL o revisar cada cita manualmente. Esta opción
resuelve menos casos y no ofrece una vista visual ni permite comprobar un hueco en un solo vistazo.

## Goals

- Mostrar la agenda de una clínica agrupada por día y médico.
- Permitir navegar entre días y entre vistas diaria y semanal.
- Identificar citas ocupadas y huecos disponibles dentro de la jornada.
- Conservar el aislamiento por clínica y los permisos existentes por rol.

## Non-goals / out of scope

- Configuración de horarios laborales por clínica o médico.
- Calendarios externos, Google Calendar o sincronización.
- Crear citas directamente haciendo clic en un hueco.
- Reglas de duración por tipo de cita.
- Recordatorios, esperas, recursos físicos o múltiples salas.
- Edición masiva o arrastrar citas.

## Users & context

Recepcionistas y administradores gestionan la agenda completa de su clínica. Los médicos consultan
su propia agenda. Los usuarios trabajan desde escritorio o móvil y necesitan abrir una fecha concreta
sin revisar páginas de resultados.

## What the user can do

- Un administrador o recepcionista puede abrir la agenda de su clínica.
- Un administrador o recepcionista puede cambiar la fecha mostrada y alternar entre vista diaria y semanal.
- Un administrador o recepcionista puede filtrar la vista por un médico.
- Un médico puede abrir la agenda y solo ve sus propias citas.
- Un usuario sin acceso válido no puede consultar citas de otra clínica.

## What result they get

- Una vista con citas visibles en franjas horarias y etiquetas para estados ocupados y libres.
- Una vista vacía muestra explícitamente que no hay citas en el rango seleccionado.
- En móviles, los datos siguen legibles sin perder la relación entre hora, médico y cita.
- Referencia visual: una cuadrícula o lista responsiva agrupada por fecha y médico; no se requiere
  una biblioteca de calendario ni un diseño gráfico aprobado adicional.

## What it must respect

- El aislamiento multi-clínica y la política de autorización por rol vigente.
- Las reglas existentes de solapamiento y estados activos.
- Solo `scheduled` y `confirmed` representan tiempo ocupado.
- Las citas canceladas, completadas y no presentadas no reservan huecos.
- El idioma español y la accesibilidad WCAG 2.2 AA.
- No se modifica el contrato del listado actual ni las acciones existentes sobre citas.

## How it proves it

- Pruebas de feature cubren vista diaria, vista semanal, navegación por fecha, filtro de médico,
  aislamiento por clínica, rol médico y estados activos/inactivos.
- Pruebas verifican que una cita ocupa el tramo correspondiente sin solapar franjas contiguas.
- PHPStan, Pint y la suite completa pasan.
- Evidencia visible: capturas o pruebas E2E de escritorio y móvil cuando la interfaz esté disponible.

## Behaviour

- Main path: el usuario abre la agenda, ve la fecha actual y las citas de su alcance.
- Vista diaria: muestra el rango seleccionado en una lista o cuadrícula horaria.
- Vista semanal: muestra los siete días desde el lunes de la semana seleccionada.
- Navegación: anterior, siguiente y hoy vuelven a rangos de fecha explícitos.
- Filtro de médico: limita resultados al médico seleccionado dentro de la clínica.
- Edge cases: no hay citas; citas fuera de la jornada asumida; citas con duraciones parciales;
  varias citas contiguas; cambio de semana.
- Error paths: médico inexistente o de otra clínica devuelve contenido vacío o 404, sin revelar datos
  ajenos; una fecha inválida devuelve la vista actual sin errores técnicos.

## Acceptance criteria

- Given un usuario autenticado, When abre la agenda, Then ve solo citas de su clínica.
- Given un doctor autenticado, When abre la agenda, Then solo ve citas asignadas a su usuario.
- Given un administrador o recepcionista, When selecciona un médico, Then la vista muestra solo las
  citas de ese médico.
- Given una fecha del 15 de enero, When cambia a vista diaria, Then se muestran únicamente las citas
  del 15 de enero.
- Given una fecha dentro de una semana, When cambia a vista semanal, Then se muestran los días
  correspondientes a esa semana desde lunes.
- Given citas `scheduled` o `confirmed`, When abre la agenda, Then sus intervalos aparecen como ocupados.
- Given citas `cancelled`, `completed` o `no_show`, When abre la agenda, Then no reservan un hueco.
- Given una cita fuera del rango horario asumido, When se muestra la agenda, Then no se considera un
  hueco disponible ni se corta visualmente.
- Given una pantalla móvil, When abre la agenda, Then las columnas y controles siguen navegables y
  mantienen nombre de encabezado, hora y estado.
- Given el usuario pulsa anterior, siguiente o hoy, Then la vista navega al rango correspondiente.

## Points to clarify

- **suposición tomada** — La jornada disponible inicial será 08:00–18:00 en intervalos de 30 minutos.
  *Base:* no existe configuración de horarios ni demanda aprobada diferente.
  *Riesgo:* una clínica con horario distinto necesitará configuración posterior.
- **suposición tomada** — "Disponible" significa que no hay una cita activa en ese intervalo, no una
  confirmación de disponibilidad laboral del médico.
  *Base:* no existen horarios laborales ni calendario externo.
  *Riesgo:* recepción podría necesitar validaciones más estrictas antes de crear citas.
- **decisión diferida** — Configuración de jornada, duración variable por servicio y creación desde
  huecos quedan fuera de este ciclo.
- **decisión diferida** — Sincronización con calendarios externos queda fuera.

## Clarifications

- 2027-01-01 — Modulo en autopilot: la jornada inicial será 08:00–18:00 en intervalos de 30 minutos.
  Motivo: no existe un horario laboral aprobado ni configuración por clínica o médico.
- 2027-01-01 — Modulo en autopilot: disponible significa que no existe una cita activa en el intervalo.
  Motivo: los datos disponibles no incluyen horarios laborales ni disponibilidad confirmada por médico.
