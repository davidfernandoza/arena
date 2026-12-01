# Plan: Análisis antivirus de archivos subidos

> Fuente de verdad: `AGENTS.md`, `.agents/rules/`, `.agents/skills/`.
> Depende de: Fase 6 del plan `arena-mvp` (archivos privados con `StoreFiles`) y Fase 7 (formularios
> públicos, donde suben archivos personas externas).
> Reporte al terminar: `.plans/results/antivirus/`.

## 1. Contexto

Hoy los archivos se validan por tamaño, extensión y tipo real, y se guardan en un disco privado, pero
no se revisa si traen virus. El riesgo sube con los formularios públicos (Fase 7): cualquier persona
con el link puede subir archivos que luego descargan los usuarios internos.

Objetivo: que ningún archivo se pueda descargar hasta que un antivirus lo marque como limpio, sin
volver lenta la subida y sin perder el soft delete (los infectados se conservan en cuarentena).

## 2. Propuesta (sin overengineering)

### Motor
- **ClamAV** (open source, estándar, sin costo por archivo) corriendo como servicio `clamd`
  (contenedor Docker oficial `clamav/clamav` o paquete del sistema). La app se conecta por TCP.
- Cliente: implementación propia mínima del protocolo `INSTREAM` de clamd (~40 líneas) detrás de una
  interfaz, para no depender de paquetes poco mantenidos. Alternativa a evaluar: un paquete PHP
  mantenido que hable con clamd (ver P1).

### Datos
- Migración: `files.scan_status` enum (`pending`, `clean`, `infected`, `failed`) default `pending`,
  `files.scanned_at`, `files.scan_result` (texto corto, ej. firma detectada). Enum PHP `FileScanStatus`.

### Flujo
1. `StoreFiles` guarda como hoy y deja `scan_status = pending`.
2. Despacha un job `ScanFile` (cola `database`, ya configurada) después del commit
   (`afterCommit`), con reintentos y backoff (`[10, 60, 300]`), `ShouldBeUnique` por archivo.
3. `ScanFile` lee el archivo del disco (stream, sirve con local o S3), lo envía a clamd y guarda el
   resultado:
   - limpio → `clean`;
   - virus → `infected` + soft delete del archivo y sus vínculos (cuarentena: el físico se conserva,
     regla del sistema) + `report()` para que llegue a logs/Sentry (Fase 9);
   - clamd caído tras los reintentos → `failed` + `report()`.
4. `FileController::show` solo entrega archivos `clean`. `pending` → mensaje "en revisión";
   `infected`/`failed` → 403 con mensaje claro.
5. UI: los archivos muestran estado ("En revisión", "Bloqueado"); la lista se actualiza al recargar
   (sin polling, decisión P14).

### Configuración (`config/arena.php` + `.env`)
- `ARENA_ANTIVIRUS_ENABLED` (false en local/tests), `ARENA_CLAMAV_HOST`, `ARENA_CLAMAV_PORT` (3310),
  `ARENA_CLAMAV_TIMEOUT`, `ARENA_CLAMAV_MAX_BYTES` (igual o mayor que `files.max_kb`).
- Si está deshabilitado, los archivos nuevos quedan `clean` directamente (comportamiento actual).

### Operación
- Comando `arena:rescan-files {--status=failed}` para reintentar los que fallaron.
- Healthcheck: comando `arena:antivirus-ping` (PING/PONG de clamd) para monitoreo.
- Archivos existentes al activar: migración los marca `clean` (ya estaban en uso) o se reescanean con
  el comando (ver P3).
- ClamAV actualiza firmas solo (`freshclam`); documentar en el README de despliegue.

## 3. Tests (solo los necesarios)
- Interfaz del escáner con implementación falsa en tests (limpio / infectado / caído).
- Subida → `pending` → job → `clean` → descarga 200.
- Infectado → soft delete + descarga 403 + se reporta la excepción.
- Caído tras reintentos → `failed`; con antivirus deshabilitado → `clean` directo.

## 4. Preguntas (con recomendación)

| # | Pregunta | Recomendación |
|---|---|---|
| P1 | ¿Cliente propio de clamd o paquete? | Propio y mínimo (protocolo simple y estable), detrás de una interfaz. |
| P2 | Mientras se analiza, ¿se puede descargar? | No: solo `clean` se descarga. |
| P3 | ¿Re-escanear archivos ya existentes al activar? | Sí, con el comando, en segundo plano. |
| P4 | ¿Dónde corre ClamAV en producción? | Contenedor Docker junto al servidor de la app (necesita ~1–2 GB de RAM). |
| P5 | ¿Avisar a alguien cuando se detecta un virus? | Solo Sentry/logs en el MVP (Fase 9); aviso por correo después. |

## 5. Orden
1. Migración + enum + config. 2. Interfaz y cliente clamd. 3. Job y cambios en `StoreFiles` /
`FileController`. 4. UI de estado. 5. Comandos. 6. Tests y reporte.
