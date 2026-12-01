# Fase 9 — Logs y envío de errores a Sentry (+ plan de pendientes post-MVP)

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md`, sección "Fase 9" (P16: sourcemaps en CI sí; P17: sin tracing).
Pedido previo del usuario: "pon lo que no hay en otro plan" → `.plans/context/post-mvp/plan.md`
(notificaciones, invitación por correo, menciones con @, calendario/Gantt, ordenar arrastrando, árbol
del proyecto, mejoras de formularios y dashboard, tiempo real, roles por empresa, tono de textos,
vista previa de archivos), con preguntas y recomendaciones.

## 1. Qué se pidió, qué se hizo y por qué

- **Código por petición:** cada petición recibe un código único (`request_id`) que se guarda en cada
  línea de log, se envía a Sentry y vuelve en el header `X-Request-Id`.
- **Quién hizo la petición, sin datos personales:** logs y Sentry guardan solo el id del usuario y el
  de su empresa (nunca correo ni nombre).
- **Sentry (backend y navegador):** errores no controlados se envían a Sentry. **Sin DSN no se envía
  nada** (local y pruebas quedan limpios). Sin medición de rendimiento (P17).
- **No saturar:** el mismo error se reporta como máximo 10 veces por minuto (configurable). Laravel ya
  no reporta 404, 403, validaciones, CSRF ni límites de uso.
- **Logs diarios** con 14 días de historia, opción JSON en producción (`LOG_JSON=true`) y los errores
  también al canal de Sentry.
- **Página de error en español** (403, 404, 429, 500, 503) que muestra el código de la petición para
  compartirlo con soporte. "Página expirada" (419) vuelve atrás con un aviso.
- **Sprints:** si el comando programado falla, queda un log de error (además de los errores por área).
- **Sourcemaps del frontend (P16):** se generan ocultos y se suben a Sentry solo en CI (rama main) si
  existen los secretos; luego se borran, nunca quedan públicos.

## 2. Archivos

**Creados**
- `app/Http/Middleware/AssignRequestId.php` (global) y `app/Http/Middleware/AddRequestContext.php` (web).
- `config/sentry.php` (publicado del paquete; PII apagado, tracing apagado por defecto).
- `resources/js/lib/sentry.ts`, `resources/js/pages/ErrorPage.vue`.
- `tests/Feature/ObservabilityTest.php`.
- `.plans/context/post-mvp/plan.md`.

**Editados**
- `bootstrap/app.php`: middlewares; `Integration::handles()`; `throttle` de reportes; página de error.
- `config/logging.php`: canal `sentry` (nivel error) y formato JSON opcional en `daily`.
- `config/arena.php`: `errors.report_per_minute`.
- `.env` / `.env.example`: `LOG_STACK=daily,sentry`, `LOG_DAILY_DAYS`, `LOG_JSON`, `SENTRY_*`, `VITE_SENTRY_*`.
- `routes/console.php`: `onFailure` del comando de sprints.
- `resources/js/app.ts` (Sentry + `ErrorPage` sin layout), `vite.config.ts` (plugin de sourcemaps
  condicionado), `resources/js/types/global.d.ts`.
- `.github/workflows/tests.yml`: paso de build con subida de sourcemaps (solo main + secretos).
- `composer.json/lock` (`sentry/sentry-laravel`), `package.json/lock` (`@sentry/vue`, `@sentry/vite-plugin`).

## 3. Configuración para producción

| Variable | Para qué |
|---|---|
| `SENTRY_LARAVEL_DSN` | DSN del proyecto backend en Sentry |
| `SENTRY_ENVIRONMENT` / `SENTRY_RELEASE` | ambiente y versión (ej. el commit) |
| `VITE_SENTRY_DSN` / `VITE_SENTRY_ENVIRONMENT` | errores del navegador (se compilan en el build) |
| `LOG_JSON=true` | logs en JSON |
| Secretos de GitHub `SENTRY_AUTH_TOKEN`, `SENTRY_ORG`, `SENTRY_PROJECT` | subir sourcemaps en CI |

## 4. Verificaciones

- `php artisan test`: 111 pasan, 2 saltados. Nuevos: 3 tests (header `X-Request-Id` generado y
  reutilizado si es UUID válido; contexto con `user_id`/`company_id` y sin correo; página de error 500
  con el mismo código del header y 404 en español).
- Log real local: `local.WARNING: prueba fase 9 {"request_id":"test-123"}`.
- `config:cache` OK. `phpstan` 0, `pint` OK, `vue-tsc` OK, `vp lint` OK, `npm run build` OK (sin `.map` sin token).
- **No probado contra Sentry real:** no hay DSN configurado.

## 5. Pendientes, riesgos y desde dónde seguir

- Configurar DSN/secretos y hacer una prueba real (ej. `php artisan sentry:test` con DSN).
- Las páginas de error se ven solo con `APP_DEBUG=false` (en local se sigue viendo el detalle técnico).
- **Continuar desde:** Fase 10 (auditoría de cambios con `spatie/laravel-activitylog`).

## 6. Sección técnica

- `AssignRequestId` es global (`prepend`) para que exista aun si la petición falla antes del grupo web;
  `AddRequestContext` va en `web` porque necesita la sesión. `Context` de Laravel agrega los datos a cada log.
- Sentry: `Integration::handles($exceptions)`; `configureScope` con `setUser(['id'])` y tags
  `request_id`, `company_id`. `send_default_pii=false`, `traces_sample_rate=null`.
- `$exceptions->throttle(fn ($e) => Limit::perMinute(N)->by($e::class))`.
- `respond()`: si `!app.debug` y no JSON y status ∈ {403,404,429,500,503} → `Inertia::render('ErrorPage')`;
  419 → `Inertia::flash('toast')` + `back()`.
- Sentry JS v11 ya no tiene `sendDefaultPii` (sin PII por defecto); el usuario se setea en `router.on('navigate')`.
- Vite: `build.sourcemap = 'hidden'` y `sentryVitePlugin` solo si `SENTRY_AUTH_TOKEN`; `filesToDeleteAfterUpload`.
