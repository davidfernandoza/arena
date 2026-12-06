# Bloque Y — Todos los formularios en ventanas centradas

## 0. Plan utilizado

`.plans/context/post-mvp/plan.md`, bloque **Y** y revisión del auditor (fila 10): reemplazar el panel
lateral `FormSheet` por un componente común `FormDialog` con **la misma interfaz** (cambio mecánico). El
detalle de la tarea (modal grande `?task=ID`, bloque 0) y lo del bloque X no usan este componente.

## 1. Qué se pidió, qué se hizo y por qué

- **Antes:** crear o editar algo abría un panel que salía desde la derecha.
- **Ahora:** se abre una **ventana en el centro** de la pantalla, con el fondo oscurecido. Se cierra con la X,
  con Esc, haciendo clic afuera o al guardar.
- Aplica a **todos** los formularios:
  - teams, usuarios, invitar, roles y empresas;
  - proyectos (crear y editar);
  - estados, áreas y grupos;
  - tareas;
  - formularios y sus campos;
  - subir documentos.
- Los formularios con muchas opciones (**roles**, **tareas** y **campos de formulario**) usan una ventana más
  ancha.
- Si el formulario es largo, la ventana hace scroll por dentro y no se sale de la pantalla.
- El cambio está en **un solo componente** (`FormDialog`). Si mañana se quiere otro estilo, se cambia ahí.

## 2. Archivos

**Creados**
- `resources/js/components/common/FormDialog.vue`
- `resources/js/composables/useFormDialog.ts`

**Eliminados** (reemplazados)
- `resources/js/components/common/FormSheet.vue`
- `resources/js/composables/useFormSheet.ts`

**Editados** (solo el import y la etiqueta `FormSheet` → `FormDialog`)
- `components/projects/AreasPanel.vue`, `components/projects/StatusesPanel.vue`
- `pages/companies/Index.vue`, `pages/documents/Index.vue`, `pages/forms/Index.vue`, `pages/forms/Show.vue`
- `pages/projects/Index.vue`, `pages/projects/Show.vue`, `pages/roles/Index.vue`, `pages/tasks/Index.vue`
- `pages/teams/Index.vue`, `pages/users/Index.vue`
- `components/tasks/TaskForm.vue` (solo el comentario)

## 3. Rutas y reglas

Sin cambios en backend ni rutas. Solo frontend.

## 4. Verificaciones

- `vue-tsc` OK, `vp lint` OK, `vp fmt` aplicado, `npm run build` OK, `php artisan test`: **140 pasan**
  (primera corrida detenida por falta de memoria del equipo; repetida al día siguiente, verde).
- No hay pruebas de navegador en el proyecto: revisar a mano que los selectores múltiples (MultiSelect) y el
  recortador de imagen (ventana dentro de ventana en Empresas y Perfil) se ven y funcionan bien.

## 5. Pendientes, riesgos y desde dónde seguir

- Algunas variables internas siguen llamándose `areaSheet`, `groupSheet`, `fieldSheet`, `sheetOpen`. Es solo
  el nombre interno; no cambia nada visible. Se puede renombrar en una limpieza.
- El modal de crear tarea se rediseña en el bloque **0** (orden de campos, descripción con formato); por
  ahora usa este `FormDialog` ancho.
- Siguiente bloque según 3.1: **0** (rediseño de tareas, prioridad 1).

## 6. Sección técnica

- `FormDialog` props: `title`, `description?`, `size?: 'md' | 'xl'` (`sm:max-w-lg` / `sm:max-w-2xl`);
  `v-model:open`; slot por defecto. Misma interfaz que `FormSheet` + `size` opcional.
- `DialogContent` con `max-h-[90svh] flex flex-col overflow-hidden`; el slot va en un contenedor con
  `overflow-y-auto` (`-mx-6 px-6` para que el scroll llegue al borde).
- `useFormDialog<T>()` = mismo contrato que `useFormSheet` (`open`, `editing`, `create`, `edit`, `close`).
- Diálogos anidados (recortador dentro del formulario de Empresas/Perfil) y popovers (MultiSelect) dentro
  del diálogo: reka-ui maneja las capas (DismissableLayer) y el foco.
