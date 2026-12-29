---
type: guide
title: Despliegue de demo gratuito
description: Operación de la demo Laravel en Render Free con PostgreSQL de Supabase Free.
topic: stack
---

# Despliegue de demo gratuito

Esta guía cubre una demo pública con datos ficticios. No es un entorno de producción y no debe
recibir datos reales de pacientes ni información clínica.

**Límites revisados el 2026-12-29.** Los proveedores pueden cambiar precios, cuotas y disponibilidad;
comprueba sus páginas oficiales antes de crear los recursos.

## Límites y coste

### Render Free

- El servicio duerme tras 15 minutos sin tráfico y puede tardar alrededor de un minuto en despertar.
- El sistema de archivos es efímero: las cargas y los cambios locales desaparecen al reiniciar,
  desplegar o dormir el servicio.
- Cada workspace recibe 750 horas gratuitas de instancia al mes. El ancho de banda saliente y los
  minutos de compilación tienen cuotas mensuales incluidas independientes.
- Si se agota una cuota, Render puede cobrar excesos cuando hay un método de pago; sin método de
  pago puede suspender servicios o bloquear compilaciones hasta el siguiente mes. Revisa el uso y
  evita funciones o recursos de pago si el objetivo es mantener el coste en cero.
- Un volumen inusualmente alto de tráfico saliente iniciado por el servicio, incluido tráfico hacia
  una base de datos externa, también puede suspender un servicio Free.
- Render puede reiniciar el servicio. No hay disco persistente ni garantía de disponibilidad para
  instancias Free.

### Supabase Free

- Incluye actualmente 500 MB de base de datos, 5 GB de egreso, 5 GB de egreso en caché y 1 GB de
  almacenamiento de archivos; permite hasta dos proyectos activos.
- Un proyecto Free puede pausarse después de una semana de inactividad. Reactívalo desde el panel
  de Supabase cuando ocurra.
- El plan Free no incluye backups automáticos descargables. La demo debe considerarse descartable:
  no se promete recuperación de datos.

Estas cuotas pueden agotarse o cambiar. Comprueba el panel de uso y facturación de ambos
proveedores. Esta configuración no crea una base de datos pagada de Render ni un disco persistente.

## Preparación y configuración inicial

1. **Crea un proyecto Supabase Free dedicado a la demo.** No reutilices una base de datos con datos
   reales o de otros proyectos. Elige la región antes de crear el proyecto.
2. **Elige una región compatible antes de crear Render.** Los recursos no permiten cambiar de
   región después de crearse. Opciones geográficas coincidentes actuales:

   | Render | Supabase |
   | --- | --- |
   | Oregon | West US (Oregon) |
   | Ohio | East US (Ohio) |
   | Virginia | East US (North Virginia) |
   | Frankfurt | Central EU (Frankfurt) |
   | Singapore | Southeast Asia (Singapore) |

   El [Blueprint](../../../render.yaml) deja la región sin fijar para que el propietario la
   seleccione durante la creación; no aceptes el valor predeterminado de Oregon sin comprobar que
   coincide con Supabase.
3. En Supabase, abre **Connect**, selecciona **Session pooler** y copia el URI que muestra el panel.
   Usa el host y el usuario exactos de ese URI. Si la contraseña contiene caracteres reservados,
   codifícalos para URL. No pegues el URI en el repositorio ni en el chat.
4. **Protege `main` en GitHub.** Exige Pull Requests y los cuatro checks con estos nombres exactos:
   `quality`, `e2e`, `php83-compatibility` y `deployment-smoke`. El check de despliegue corre también
   sobre `main` para que Render pueda comprobar el commit que va a desplegar. No habilites despliegue
   de Pull Requests ni permitas omitir checks.
5. **Conecta el repositorio a Render una sola vez.** Crea el servicio desde el Blueprint
   [`render.yaml`](../../../render.yaml), selecciona la rama `main`, la región elegida y el plan
   Free. El Blueprint establece `autoDeployTrigger: checksPass` y la comprobación de salud `/up`.
6. Configura directamente en el panel de Render los secretos que solicita el Blueprint:

   | Variable | Valor |
   | --- | --- |
   | `APP_KEY` | Genera una clave localmente con `php artisan key:generate --show` y pégala directamente en Render. |
   | `DB_URL` | URI del Session pooler de Supabase. |
   | `DEMO_ADMIN_PASSWORD` | Contraseña fuerte y única para el administrador de la demo. |

   No compartas estos valores en chat, issues, logs ni commits. `DB_SSLMODE=require` y
   `DB_CONNECTION=pgsql` ya están definidos en el Blueprint.
7. Espera al despliegue inicial y verifica `https://<dominio-del-servicio>/up`. El bootstrap solo
   inicializa una base nueva y dedicada; si encuentra datos o un esquema parcial, falla sin
   mezclarlos ni borrarlos.

La cuenta inicial es `admin@clinica.test`; la contraseña se define únicamente en el secreto
`DEMO_ADMIN_PASSWORD`. No se publican credenciales de los otros usuarios sintéticos.
`DEMO_ADMIN_PASSWORD` solo se utiliza en la primera inicialización; cambiar el secreto después no
actualiza la contraseña ya guardada en la base de datos. Si una clave de API de Render se compartió
anteriormente, revócala: este flujo no la necesita ni la almacena.

El bootstrap verifica que la base dedicada esté vacía durante su inicialización. En reinicios
posteriores conserva los datos de la demo y no puede determinar si una persona ingresó información
real. Mantén el acceso de administrador privado y usa únicamente datos ficticios en todo momento.

## Despliegues posteriores

1. Cada cambio funcional entra por un Pull Request.
2. Espera los cuatro checks requeridos, revisa el cambio y aprueba el merge según las reglas del
   repositorio.
3. Render despliega el commit de `main` después de que pasen los checks; no se necesita una API key
   de Render en GitHub ni compartirla con quien mantenga el código.
4. Comprueba `/up` y la página de inicio de sesión desde el dominio público.

En Render Free, las migraciones se ejecutan al arrancar porque el comando previo al despliegue no
está disponible para este plan. Mantén las migraciones compatibles con la versión anterior de la
aplicación. Un rollback del contenedor no revierte automáticamente cambios del esquema de la base
de datos.

## Rollback y recuperación

- Desde el panel del servicio Render, abre **Events** y usa el rollback a un despliegue anterior que
  haya funcionado; después comprueba `/up`.
- Si el fallo se debe a una migración incompatible, el rollback del código puede no bastar. No
  borres ni recrees la base por defecto: revisa la migración y el estado de PostgreSQL antes de
  actuar.
- Supabase Free no proporciona backups automáticos descargables. Para esta demo ficticia, la
  recuperación prevista ante pérdida irrecuperable es crear un proyecto dedicado nuevo y volver a
  inicializarla. Nunca intentes recuperar datos clínicos reales en este entorno.

## Referencias oficiales

- [Render Free: cuotas, suspensión y sistema de archivos](https://render.com/docs/free)
- [Regiones de Render](https://render.com/docs/regions)
- [Blueprint de Render y disparador `checksPass`](https://render.com/docs/blueprint-spec#autodeploytrigger)
- [Comandos previos al despliegue de Render](https://render.com/docs/blueprint-spec#predeploycommand)
- [Límites del plan Free de Supabase](https://supabase.com/pricing)
- [Conexión PostgreSQL de Supabase y Session pooler](https://supabase.com/docs/guides/database/connecting-to-postgres)
- [Regiones de Supabase](https://supabase.com/docs/guides/platform/regions)
- [Backups en la lista de producción de Supabase](https://supabase.com/docs/guides/deployment/going-into-prod#backups)
- [Ramas protegidas y checks requeridos de GitHub](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches)
