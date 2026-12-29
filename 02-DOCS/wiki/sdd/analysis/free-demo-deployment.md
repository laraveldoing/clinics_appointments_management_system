---
type: analysis
title: Análisis pre-implementación — Despliegue demo gratuito
description: Revisión de cobertura y coherencia de la spec, el plan, sus tareas y la constitución.
timestamp: 2026-12-29T20:00:00Z
topic: sdd
slug: free-demo-deployment
status: pass
---

# Análisis pre-implementación — Despliegue demo gratuito

> Spec: [free-demo-deployment](../specs/free-demo-deployment.md) ·
> Plan y tareas: [free-demo-deployment](../plans/free-demo-deployment.md)

## Veredicto

**GATE: PASS — 0 CRITICAL, 0 HIGH.** La spec y el plan aprobados, junto con sus tareas, son
coherentes y cubren los criterios de aceptación. No hay bloqueo previo a la implementación.

## Mapa de cobertura

| Criterio | Requisito | Plan | Tarea(s) | Estado |
| --- | --- | --- | --- | --- |
| AC1 | `/up` responde HTTP 200 | §2, §5 | T003, T005, T007 | covered |
| AC2 | Los merges a `main` despliegan tras pasar CI, sin API key | §0, §2–5 | T004–T006 | covered |
| AC3 | PRs sin fusionar o checks fallidos no se despliegan | §0, §2–3, §5–6 | T004–T006 | covered |
| AC4 | Admin inicia sesión con la clave configurada por el propietario | §0, §3–5 | T001, T002, T005 | covered |
| AC5 | Demo contiene clínica, personal, paciente y cita ficticios | §0, §3–5 | T001, T002, T005 | covered |
| AC6 | No hay claves compartidas por defecto ni credenciales de personal publicadas | §0, §3–5 | T001, T002, T005 | covered |
| AC7 | Invitados no acceden a datos protegidos ni se registran | §5 | T005 | covered |
| AC8 | Falta de clave o configuración inválida falla sin crear una cuenta | §3–5 | T001, T002, T005 | covered |
| AC9 | Reinicios y despliegues no duplican ni reinician registros | §3–5 | T001, T002, T005 | covered |
| AC10 | Secretos ausentes del repositorio, imagen y salida de build | §0, §3, §5 | T003, T005, T007 | covered |
| AC11 | Setup explica límites gratuitos, ausencia de backups y prohibición de datos reales | §0–1, §5–6 | T006 | covered |
| AC12 | El propietario conecta GitHub/Render una vez y verifica el despliegue automático | §0, §2–3, §5–7 | T004–T006 | covered |

## Hallazgos

| # | Severidad | Tipo | Artefacto A | Artefacto B | Conflicto | Resolver en |
| --- | --- | --- | --- | --- | --- | --- |
| — | — | — | — | — | No se encontraron contradicciones, brechas, deriva ni duplicación. | — |

## Resultados de los seis análisis

1. **Constitución:** el plan mantiene PHP 8.3, Laravel 13, PostgreSQL permitido por la constitución,
   pruebas previas, pull request, decisiones registradas y manejo privado de secretos. FrankenPHP
   es solo el servidor del contenedor; no cambia el stack de aplicación.
2. **Cobertura:** AC1–AC12 tienen secciones del plan y tareas verificables, como muestra el mapa.
3. **Deriva de alcance:** el arranque seguro, la imagen, el Blueprint, CI y las instrucciones de
   protección de `main` sirven a la demo y al auto-despliegue aprobados. No se agregan pantallas,
   datos clínicos de muestra ni acceso a proveedores.
4. **Contradicciones:** la ruta `/up`, los datos sintéticos, PostgreSQL, el secreto admin y el
   despliegue desde `main` coinciden entre spec y plan. La prevalidación previa a migraciones
   refuerza el requisito de fallar cerrado ante una base ocupada.
5. **Duplicación:** T001 registra solo el esqueleto necesario para que las pruebas fallen en
   aserciones de comportamiento; T002 implementa el contrato. T003–T007 entregan capas distintas.
   No se encontró trabajo repetido.
6. **Ambigüedad y portabilidad:** el plan contiene restricciones globales y contratos por tarea.
   La protección de `main` y la selección de región siguen como acciones explícitas del propietario,
   no como supuestos sobre acceso del asistente.

## Riesgos y límites de la evidencia

- T005 toca `.github/workflows/ci.yml`: `rsc risk` lo clasificó tier 2. Requiere el panel de tres
  refutadores y aprobación humana; la aprobación de este plan no sustituye esa aprobación de merge.
- El tamaño revisado del PR se estima en 900–1.200 líneas y 19 archivos, incluyendo los registros
  SDD requeridos. El propietario eligió un solo PR pese al presupuesto de 400 líneas/12 archivos;
  el análisis de riesgo real se repetirá sobre cada diff, porque T001/T002 podrían subir a tier 2
  por patrones de secretos o contraseñas.
- El propietario prefiere un solo PR y confirmó que aprobará el merge. Esto acepta el exceso del
  presupuesto de revisión, pero no elimina el panel tier 2.
- El estado actual de protección de `main` no pudo leerse: GitHub respondió 403 al endpoint de
  protección. T006 documentará que el propietario debe exigir PR y los cuatro checks (`quality`,
  `e2e`, `php83-compatibility`, `deployment-smoke`) antes de conectar Render.
- La validación en los paneles de Render/Supabase y el primer despliegue quedan para cuando el
  propietario configure sus cuentas. No se usó ni se guardó una API key.
- La validación semántica del CLI de Render requiere un workspace configurado. El esquema oficial
  de Render y los contratos estáticos del Blueprint se validaron localmente; la comprobación en el
  workspace y la selección regional quedan para el propietario.
- No se ha implementado código de aplicación ni se ha probado una imagen; esto es la puerta previa
  a la aprobación del plan.

## Evidencia

- `npx @ericrisco/rsc spec gate 02-DOCS/wiki/sdd/specs/free-demo-deployment.md` → PASS.
- `npx @ericrisco/rsc risk` por rutas de tareas → T001–T004 tier 1, T005 tier 2, T006 tier 0.
- `git diff --check` → sin errores.
- Fuentes de Render, Supabase y FrankenPHP enlazadas en el plan.
- La revisión del detalle de T001/T002 conserva AC1–AC12; T001 registra un comando no-op para que
  la prueba roja falle por comportamiento, y T002 fija el origen del secreto en `config/demo.php`.
- Render CLI v2.46.1 confirmó que `blueprints validate` requiere un workspace; el esquema oficial
  (JSON Schema Draft 2020-12) y las aserciones del Blueprint pasaron sin autenticación.
