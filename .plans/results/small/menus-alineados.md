# Menús y submenús alineados con el texto de los botones

## 0. Prompt inicial

> "me gustaria que en todos los menues y submenues siempre se vea una identacion para que el titulo de cada menu este al
> mismo nivel de los botones"

Se confirmó con el usuario: **título alineado al texto** de los botones (después del ícono), aplicado a **todos los menús**.

## 1. Qué se pidió, qué se hizo y por qué

- **Menú lateral:** el título "Plataforma" arranca donde arranca el texto de los botones (Inicio, Proyectos…). La línea del
  submenú de proyectos arranca en esa misma columna, así los proyectos quedan indentados bajo el texto de "Proyectos".
- **Menú desplegable de usuario:** "Configuración" y "Cerrar sesión" tenían un margen extra en el ícono. Ahora usan el
  mismo espacio que el resto, y su texto queda en la columna de los demás menús.
- **Menú de Configuración:** las opciones (Perfil, Seguridad, Apariencia, Notificaciones) ahora tienen ícono, como el menú
  lateral, y su texto queda en la misma columna.
- **Regla en `AGENTS.md`:** sección "Menús: títulos y submenús alineados con el texto de los botones".

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/NavMain.vue` | editado | `SidebarGroupLabel class="pl-8"`; `SidebarMenuSub class="mx-0 mr-1 ml-8 px-2"`. |
| `resources/js/components/UserMenuContent.vue` | editado | Enlaces `flex items-center gap-2` (antes `block`); íconos `size-4` sin `mr-2`. |
| `resources/js/layouts/settings/Layout.vue` | editado | Íconos `UserRound`, `ShieldCheck`, `Palette`, `Bell`. |
| `AGENTS.md` | editado | Regla de alineación de menús. |

## 3. Comportamiento relevante

Con el menú lateral colapsado (solo íconos), el título y el submenú se ocultan, como antes.

## 4. Pruebas y verificaciones

`vp check` en los 3 archivos: OK. `npm run types:check`: OK. No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

El bloque con la foto y el nombre en el menú de usuario es un encabezado con avatar, no un título de texto, así que se
dejó como está.

## 6. Detalle técnico (para agentes)

- `pl-8` = 8 px de padding del `SidebarMenuButton` + 16 px del ícono + 8 px de `gap-2` = 32 px.
- En `DropdownMenuItem as-child`, una clase `block` en el hijo anula el `flex gap-2` del item. Por eso hay que usar `flex`.
