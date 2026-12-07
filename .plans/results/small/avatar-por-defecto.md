# Avatar por defecto en el campo de foto

## 0. Prompt inicial

> "cuando se pife la foto de perfil debe de aparecer en el circulo el default"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

Cuando se pide la foto de perfil (por ejemplo, en el paso "Tus datos" del registro) el círculo salía vacío.
Sin foto, el campo mostraba las iniciales del nombre, y en ese paso todavía no hay nombre.

Ahora, si no hay imagen, el círculo muestra un avatar por defecto: la silueta de una persona en índigo sobre fondo
índigo claro. En el campo del logo de empresa (forma cuadrada) se muestra un edificio.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/components/common/ImageCropField.vue` | editado | Ícono por defecto (`UserRound` / `Building2`) en vez de iniciales; fondo `bg-secondary`. |

## 3. Comportamiento relevante

Aplica en todos los lugares donde se usa el campo: registro ("Tus datos"), aceptar invitación, perfil y logo de empresa.
La prop `fallback` ahora solo se usa como texto accesible (`aria-label`).

## 4. Pruebas y verificaciones

`npm run types:check`: OK. `vp check` del archivo: OK. Sin tests de PHP afectados.

## 5. Pendientes, limitaciones y riesgos

No se revisó en el navegador.

## 6. Detalle técnico (para agentes)

Se quitó `useInitials` de este componente. Los avatares de las listas (`UserAvatar.vue`) siguen mostrando iniciales.
