---
type: spec
title: Gestión de pacientes
description: Reglas de acceso y comportamiento para mantener los datos de contacto de pacientes.
tags: [sdd, spec, patients]
timestamp: 2026-11-24T15:20:00Z
topic: sdd
slug: patient-management
status: approved
branch: feature/patient-management-spec
---

# Spec — Gestión de pacientes

> Slug: `patient-management` · Status: approved · Created: 2026-11-24 · Approved: 2026-12-23
> Inherits: [constitution](../constitution.md)

## Problem & why

El personal puede reservar citas solo para pacientes que ya existen, pero hoy no dispone de una
pantalla para crear o mantener sus datos. Esto obliga a preparar los registros fuera del flujo
habitual y dificulta corregir datos de contacto.

## Cost of not building it

Una clínica no puede completar desde la aplicación el ciclo normal de registrar a un paciente y
reservarle una cita. Los datos pueden quedar desactualizados o depender de tareas manuales ajenas al
flujo de agenda.

## The cheapest alternative

Seguir cargando pacientes mediante tareas administrativas externas permite crear citas, pero separa
el mantenimiento de los datos de la agenda y no ofrece al personal una forma directa de corregirlos
o archivar registros.

## Goals

- Admin y recepción pueden consultar, buscar, crear y editar pacientes de su clínica.
- El personal puede archivar y restaurar pacientes sin borrar su historial de citas.
- Los datos personales se limitan a lo necesario para identificar y contactar al paciente.
- Los médicos solo acceden al nombre del paciente en las citas que tienen asignadas.

## Non-goals / out of scope

- Cuentas, inicio de sesión o autoservicio para pacientes.
- Edición del resumen médico, historiales clínicos o archivos adjuntos.
- Definir o cambiar el acceso, cifrado, retención o auditoría de información clínica.
- Borrado permanente, combinación de duplicados o exportación e importación masiva.
- Cambiar los permisos de agenda ni permitir que los médicos gestionen pacientes.
- Notificaciones a pacientes o integración con sistemas externos.

## Users & context

Admin y recepción mantienen los registros usados por la agenda de su clínica. Los médicos consultan
solo las citas que tienen asignadas y necesitan identificar al paciente de cada cita, no gestionar
su expediente desde esta feature.

## What the user can do

- Admin y recepción pueden ver los pacientes activos de su clínica, buscarlos por nombre, teléfono
  o correo, y crear o editar sus datos de contacto.
- Admin y recepción pueden archivar un paciente sin citas `scheduled` ni `confirmed`, y restaurar
  un paciente archivado.
- Los médicos no pueden abrir ni enviar acciones de gestión de pacientes, incluso si solicitan
  directamente una pantalla o envían una petición.
- Los médicos conservan el acceso de solo lectura al nombre del paciente en sus citas asignadas.
- Ningún usuario puede acceder a pacientes de otra clínica.

## What result they get

La vista de pacientes activos presenta el título «Pacientes», una búsqueda, la acción «Nuevo
paciente» y una lista con nombre, teléfono y correo. Cada fila permite editar o archivar. La vista
de archivados permite restaurar el registro. Si no hay resultados, se muestra un estado vacío claro.

El formulario permite editar nombre y apellidos obligatorios, teléfono obligatorio y correo,
fecha de nacimiento, género y dirección opcionales. No muestra ni acepta el resumen médico. Los
errores identifican el campo que debe corregirse sin perder los demás datos ingresados.

Archivar conserva las citas anteriores y el nombre del paciente que aparece en ellas. Si el
paciente tiene alguna cita `scheduled` o `confirmed`, la aplicación rechaza el archivo y explica
que primero hay que resolver esas citas. Un paciente archivado no aparece en la búsqueda activa ni
se puede elegir para una cita nueva. Al restaurarlo, vuelve a la lista activa y puede seleccionarse
de nuevo.

**Referencia de interfaz propuesta para aprobación:** una lista compacta con nombre, teléfono y
correo; búsqueda visible; botones «Nuevo paciente», «Editar», «Archivar» y «Restaurar» según el
estado. La ficha de edición se limita a datos demográficos y de contacto. Esta descripción es el
criterio visual de esta primera entrega; no se propone un rediseño general.

## What it must respect

- La matriz de [autorización por rol](./role-based-access.md): admin y recepción gestionan la
  información de la clínica; cada médico consulta solo sus citas asignadas.
- El aislamiento entre clínicas en [autorización por rol](./role-based-access.md).
- La privacidad y el principio de mínimo acatamiento de la [constitución](../constitution.md).
- El resumen médico existente no forma parte del flujo de gestión de contactos.
- La información clínica y las notas de evolución requieren un flujo y reglas de privacidad
  separados; su tratamiento actual queda documentado en la
  [propuesta de privacidad clínica](../proposals/clinical-data-privacy.md).
- Las citas anteriores no se eliminan ni se cancelan al archivar o restaurar un paciente.
- La creación de citas solo admite pacientes activos; archivar no debe abrir una vía para reservar
  pacientes archivados.
- Los invitados siguen redirigidos al login y no reciben datos de pacientes.

## How it proves it

Pruebas de feature verifican los permisos por rol y clínica, validación de campos, búsqueda,
creación y edición, archivo/restauración, el bloqueo cuando hay citas activas y la conservación de
las citas históricas. Playwright recorre la gestión de un paciente desde la interfaz con una base
de prueba aislada. La evidencia conserva las salidas de PHPUnit, Playwright, PHPStan, Pint y CI.

## Behaviour

- Main path — admin o recepción registra un paciente con nombre y teléfono; el paciente aparece en
  la lista activa y queda disponible para crear una cita.
- Main path — admin o recepción edita datos de contacto válidos; los cambios aparecen en la lista
  sin alterar las citas asociadas.
- Main path — el personal busca por nombre, teléfono o correo; la lista solo muestra coincidencias
  de su clínica.
- Main path — el personal archiva un paciente sin citas activas y puede restaurarlo desde la vista
  de archivados.
- Edge case — un paciente sin teléfono o con nombre incompleto no se guarda; los campos inválidos
  conservan sus valores para corregirlos.
- Edge case — un correo, teléfono o nombre compartido no impide registrar otra persona; la búsqueda
  ayuda a detectar registros que podrían ser duplicados.
- Error path — un paciente con una cita `scheduled` o `confirmed` no puede archivarse; ni el
  paciente ni sus citas cambian.
- Error path — doctores, invitados y usuarios de otra clínica no obtienen acceso a las pantallas ni
  a los datos de gestión.
- Privacy — las pantallas y respuestas de gestión no muestran ni guardan cambios al resumen médico.

## Acceptance criteria

- Given un admin o recepcionista autenticado, When abre pacientes, Then ve únicamente pacientes
  activos de su clínica.
- Given un admin o recepcionista, When busca por una parte del nombre, teléfono o correo, Then ve
  solo los pacientes coincidentes de su clínica.
- Given los campos obligatorios y datos válidos, When el personal crea un paciente, Then aparece
  una sola vez en la lista activa y puede seleccionarse en una cita nueva.
- Given un paciente existente, When el personal actualiza datos válidos, Then se conservan las
  citas asociadas y se muestran los datos actualizados.
- Given un paciente sin citas `scheduled` o `confirmed`, When el personal lo archiva, Then deja de
  aparecer en la lista activa y en la selección de pacientes para citas nuevas.
- Given un paciente con una cita `scheduled` o `confirmed`, When el personal intenta archivarlo,
  Then recibe un error y no cambia el paciente ni sus citas.
- Given una solicitud de archivar y otra de crear una cita para el mismo paciente al mismo tiempo,
  When ambas se procesan, Then nunca queda una cita activa asociada a un paciente archivado.
- Given un paciente archivado, When admin o recepción lo restaura, Then vuelve a la lista activa
  y puede seleccionarse para una cita nueva.
- Given citas históricas de un paciente archivado, When el personal o el médico asignado consulta
  esas citas, Then el nombre del paciente sigue visible dentro del alcance de acceso ya existente.
- Given un médico, When intenta consultar, crear, editar, archivar o restaurar pacientes mediante
  la interfaz o una petición directa, Then recibe acceso denegado y no cambia ningún dato.
- Given un usuario de otra clínica, When intenta acceder a un paciente por identificador, Then no
  obtiene sus datos ni puede modificarlo.
- Given una petición de gestión de pacientes, When incluye un resumen médico, Then el formulario y
  el servidor no exponen ni actualizan ese campo.
- Given una entrada inválida, When se envía el formulario, Then se informa el campo inválido y los
  datos válidos ingresados se conservan para corregirlo.

## Points to clarify

- **suposición tomada** — nombre y apellidos aceptan hasta 100 caracteres, el teléfono hasta 50 y
  el correo hasta 150; el correo y la fecha de nacimiento son opcionales, y la fecha no puede ser
  futura. *Base:* los límites y campos actuales ya están definidos en el contrato de datos.
  *Riesgo:* si la clínica necesita otros límites, cambiará la validación visible.
- **suposición tomada** — se permiten teléfonos y correos compartidos; la búsqueda informa de
  posibles coincidencias, pero no bloquea registros. *Base:* un contacto puede pertenecer a varios
  miembros de una familia y el esquema actual no impone unicidad. *Riesgo:* puede haber duplicados
  que requieran resolución manual.
- **suposición tomada** — la lista es paginada y la búsqueda no distingue mayúsculas/minúsculas.
  *Base:* mantiene un comportamiento predecible para listas crecientes.
  *Riesgo:* si se necesita una búsqueda avanzada, cambiarán los controles de la pantalla.
- **decisión diferida** — fusionar duplicados y restaurar pacientes automáticamente por coincidencia;
  queda fuera de esta entrega.
- **decisión diferida** — gestionar el resumen médico o dar acceso de paciente a su propio
  expediente; requiere una decisión de privacidad separada.
- **decisión diferida** — definir el acceso y la protección de notas de evolución, diagnósticos,
  tratamientos, resúmenes médicos y adjuntos; se trata en la propuesta clínica separada.
- **pregunta abierta** — ¿apruebas la referencia de interfaz propuesta en «What result they get»?

## Clarifications

- 2026-11-24 — Admin y recepción gestionan pacientes; los médicos solo ven el nombre en sus citas
  asignadas. *Motivo:* mantener la matriz existente de acceso y limitar la exposición de datos.
- 2026-11-24 — El formulario incluye contacto y datos demográficos, pero excluye el resumen médico.
  *Motivo:* separar el mantenimiento de contactos de la información clínica.
- 2026-11-24 — Archivar usa el comportamiento reversible de archivo y se incluye restauración.
  *Motivo:* corregir un archivo accidental sin borrar el historial.
- 2026-11-24 — No se archivan pacientes con citas `scheduled` o `confirmed`.
  *Motivo:* evitar dejar citas activas asociadas a un paciente no disponible para la agenda.
