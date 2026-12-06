# Bloque J — Sprints: ponerse al día en una sola ejecución

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **J**: "Si el cron estuvo apagado varios sprints, ponerse al día en
una sola ejecución (hoy avanza uno por hora)". Orden: sección 3.1, punto 5. Con J terminan los bloques de
esta vuelta: C, G, J, y M quedó cubierto por W.

## 1. Qué se pidió, qué se hizo y por qué

- **Antes:** si el servidor estuvo apagado (o sin cron) varias semanas, cada ejecución horaria creaba un
  solo sprint, con las fechas viejas.
  - Ejemplo: con sprints de 7 días y 3 semanas sin cron, había que esperar varias horas.
  - Mientras tanto el "sprint actual" tenía fechas del pasado.
- **Ahora:** en la primera ejecución el sprint vencido se cierra en su fecha y se abre **un solo sprint
  nuevo que ya cubre el día de hoy**.
  - Respeta el mismo ritmo: si los sprints empezaban los martes a las 9:00, el nuevo también.
- **Por qué no crea los sprints intermedios:** quedarían vacíos (las tareas no se mueven solas desde el
  bloque 0) y cada uno mandaría dos avisos de "sprint cerrado/abierto". Así es un sprint y un par de
  avisos.
  - La numeración sigue seguida: Sprint 1 → Sprint 2, aunque entre ellos haya un hueco de fechas.
- **Sin cambios:**
  - el cierre manual ("Nuevo sprint" / "Cerrar sprint ahora") cierra el actual ahora y abre el siguiente
    desde ahora;
  - cuando el cron funciona normal, el siguiente sprint empieza justo cuando termina el anterior;
  - las tareas abiertas se pasan con el botón "Pasar al siguiente sprint", como antes.

## 2. Archivos

| Archivo | Cambio |
|---|---|
| `app/Actions/Sprints/CloseSprint.php` | Nuevo `catchUpStart()`. Si el sprint venció, el nuevo empieza en el periodo de hoy. |
| `app/Console/Commands/RolloverSprints.php` | Solo documentación: una ejecución basta. |
| `tests/Feature/SprintTest.php` | 1 prueba nueva. |

## 3. Rutas y reglas

- Sin rutas nuevas. El comando `arena:rollover-sprints` sigue corriendo cada hora.

## 4. Verificaciones

- `php artisan test --compact`: **167 pruebas OK** (1038 aserciones). La prueba nueva:
  - Sprint 1 vence el 8/12 a las 9:00 y el cron vuelve el 25/12.
  - Con dos ejecuciones solo existen Sprint 1 y Sprint 2.
  - Sprint 1 cerró el 8/12; Sprint 2 va del 22/12 al 29/12 a las 9:00.
  - Después, el Sprint 3 empieza pegado al 2, el 29/12 a las 9:00.
- Las pruebas que ya existían (cierre normal, cierre manual, doble clic, mover tareas) siguen pasando.
- `pint`, `phpstan` (0 errores): OK. No hubo cambios de frontend.

## 5. Pendientes, riesgos y desde dónde seguir

- No hay que migrar nada.
- Si se prefiere crear todos los sprints intermedios (uno por periodo perdido, vacíos), es un cambio
  chico en `CloseSprint`. Se eligió no hacerlo por los avisos repetidos y los sprints vacíos.
- **Bloques de esta vuelta terminados.** Queda **K** (roles por empresa), solo cuando una empresa vaya a
  crear o editar sus propios roles. A.1, D, E, F, H, I y N quedan para otra vuelta.

## 6. Sección técnica

- `catchUpStart($endedAt, $days, $now)` calcula `k = floor(diffInDays(endedAt, now) / days)` y devuelve
  `endedAt + k·days`.
- Después ajusta un periodo hacia adelante o hacia atrás, para garantizar `inicio <= now < inicio + days`
  aunque haya redondeos u horario de verano.
- El sprint vencido conserva su `end_date`. Ya no se sobrescribe, y antes el valor era el mismo.
