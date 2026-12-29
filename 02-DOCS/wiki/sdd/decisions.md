---
type: decisions
title: Decisiones — Clinics Appointments Management System
description: Registro append-only de decisiones arquitectónicas y de producto.
tags: [decisions]
timestamp: 2026-11-08T06:50:00Z
topic: sdd
---

# Decisiones

## 2026-11-08 — Primera vertical: autenticación mínima + listado de citas

- **Contexto:** el esquema existía sin interfaz; la constitución prohíbe exponer datos médicos sin
  autenticación.
- **Decisión:** incluir login por sesión en la primera entrega, no solo el listado.
- **Alternativa descartada:** listado público filtrado por parámetro de clínica (inaceptable por
  privacidad).
- **Consecuencia:** `rsc risk` clasifica el cambio como tier 2 y exige spec + panel de revisión.
- **Spec:** `specs/appointments-list.md`.

## 2026-11-08 — Límite de intentos de login

- **Contexto:** el panel de seguridad confirmó fuerza bruta ilimitada.
- **Decisión:** `throttle:5,1` en `POST /login`.
- **Consecuencia:** seis intentos por minuto desde la misma IP reciben `429`.

## 2026-11-08 — Enumeración de usuarios por tiempo (aceptada)

- **Contexto:** el panel midió ~31 ms de diferencia entre correo existente e inexistente por el
  coste de bcrypt.
- **Decisión:** no mitigar en esta entrega; el mensaje ya es genérico.
- **Riesgo residual:** un atacante con muchas muestras puede inferir qué correos existen. Se
  revisará si se añade un hash señuelo o un límite por cuenta.

## 2026-11-20 — Evitar solapamientos al crear citas

- **Contexto:** la creación de citas no impedía reservar el mismo intervalo para un médico o
  paciente que ya tenía una cita.
- **Decisión:** las citas `scheduled` y `confirmed` reservan tiempo. Se rechazan intervalos
  solapados para el mismo médico o paciente; los intervalos contiguos se permiten.
- **Alternativas descartadas:** validar solo al médico permitiría citas simultáneas del mismo
  paciente; bloquear todos los estados impediría reutilizar horarios cancelados o ya completados.
- **Concurrencia:** bloquear los registros del paciente y del médico dentro de una transacción
  serializa nuevas reservas que comparten alguno de esos recursos en PostgreSQL.
- **Spec:** `specs/appointment-overlaps.md`.

## Propuesta — Gestión de pacientes (pendiente de aprobación)

- Admin y recepción gestionarían los datos de contacto y demográficos de pacientes de su clínica.
- Los médicos solo verían el nombre del paciente en sus citas asignadas.
- El resumen médico permanecería fuera del formulario; su acceso y protección se definirían en un
  flujo separado.
- Se permitiría archivar y restaurar sin borrar citas; no se archivaría un paciente con citas
  `scheduled` o `confirmed`.
- **Estado:** propuesta registrada en `specs/patient-management.md`; no ratificada.

## 2026-12-23 — Aprobar spec de gestión de pacientes

- **Contexto:** el trabajo de gestión de pacientes separa contacto/demografía del expediente clínico.
- **Decisión:** aprobar la spec `specs/patient-management.md` para pasar a plan y tareas, sin
  aprobar ni implementar cambios sobre datos clínicos.
- **Alcance aprobado:** admin y recepción gestionan pacientes de su clínica; médicos conservan solo
  lectura de nombre en citas asignadas; archivar/restaurar es reversible y bloquea citas activas.
- **Alcance diferido:** cifrado, permisos, retención y auditoría de datos clínicos.

## 2026-12-29 — Automatizar el despliegue de la demo

- **Contexto:** la demo debe actualizarse cuando se desarrollen nuevas funcionalidades, pero el
  flujo debe permitir despliegues automáticos sin guardar credenciales de larga duración en el
  repositorio o en el contexto del asistente.
- **Decisión:** enlazar Render con GitHub una sola vez y desplegar automáticamente los commits
  fusionados en `main` cuando los checks de CI pasen. No usar ni almacenar una clave de API del
  propietario en el repositorio o en el asistente.
- **Consecuencia:** las ramas y PRs sin fusionar no se despliegan; el propietario debe completar la
  conexión y los secretos directamente en Render.
- **Spec:** `specs/free-demo-deployment.md`.

## 2026-12-29 — Migrar durante el arranque en Render Free

- **Contexto:** Render documenta `preDeployCommand` solo para servicios pagos; la demo requiere
  permanecer en el plan Free.
- **Decisión:** ejecutar migraciones antes de iniciar el servidor HTTP y mantener el servicio en
  una sola instancia. El bootstrap sintético será transaccional, idempotente y rechazará bases de
  datos de aplicación no vacías.
- **Consecuencia:** cada reinicio verifica las migraciones; solo se permiten cambios de esquema
  compatibles con la versión anterior para que un rollback de aplicación siga siendo viable.
- **Spec:** `specs/free-demo-deployment.md`.
