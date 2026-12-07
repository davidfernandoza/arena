# Logo de la empresa arriba del nombre

## 0. Prompt inicial

> "el logo de la empresa debe de ir arriba no abajo"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

En los formularios de empresa, el campo del logo ahora va **arriba** del nombre, igual que la foto de perfil en
"Tus datos".

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `resources/js/pages/onboarding/Index.vue` | editado | Paso "Empresa" del asistente: logo primero. |
| `resources/js/pages/companies/Index.vue` | editado | Crear/editar empresa (plataforma): logo primero. |

## 3. Comportamiento relevante

Solo cambia el orden en pantalla. El foco inicial sigue en el campo del nombre.

## 4. Pruebas y verificaciones

`vp check` en los 2 archivos: OK. No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

Ninguno.

## 6. Detalle técnico (para agentes)

Se intercambiaron los bloques `grid gap-2` de `ImageCropField name="logo"` y del input `name`. No hubo cambios en el backend.
