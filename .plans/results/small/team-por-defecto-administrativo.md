# Team por defecto "Administrativo" al registrar la empresa

## 0. Prompt inicial

> "se debe de crear un team por defecto a la hora de registro que se llamara Administrativo, y el usuario que esta
> registrando la empresa quedara en este team, este team no se podra eliminar pero si modificar su nombre."

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

- Al registrar una empresa nueva se crea solo un team llamado **"Administrativo"**, y la persona que registra queda
  como miembro.
- Ese team **no se puede eliminar**:
  - en la pantalla Teams y en el paso "Teams" del asistente no aparece el botón de borrar;
  - si alguien intenta borrarlo de otra forma, el servidor responde "prohibido" (403).
- Sí se puede **renombrar** y cambiar su logo y sus miembros, como cualquier team.
- En la pantalla Teams lleva la etiqueta "Por defecto", con un texto al pasar el puntero que explica que no se puede
  eliminar.
- Efecto en el asistente: el paso "Teams" ya cumple el mínimo de "al menos un team" desde el inicio.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `database/migrations/2026_12_08_120000_add_is_default_to_teams_table.php` | creado | Columna `teams.is_default` (boolean, false por defecto). |
| `config/arena.php` | editado | `default_team_name` = "Administrativo". |
| `app/Actions/Fortify/CreateNewUser.php` | editado | Crea el team por defecto y mete a quien registra. |
| `app/Models/Team.php` | editado | Cast `is_default` boolean y `@property`. |
| `app/Policies/TeamPolicy.php` | editado | `delete()` devuelve false si `is_default`. |
| `app/Http/Resources/TeamResource.php` | editado | Envía `is_default`. |
| `app/Http/Controllers/OnboardingController.php` | editado | `teams[].is_default` en el asistente. |
| `resources/js/pages/teams/Index.vue` | editado | Sin "Eliminar" y con la etiqueta "Por defecto" en ese team. |
| `resources/js/pages/onboarding/Index.vue` | editado | Sin "Quitar" en ese team. |
| `resources/js/types/models.ts` | editado | `TeamRow.is_default`. |
| `tests/Feature/Auth/RegistrationTest.php` | editado | El registro crea "Administrativo" con la persona. |
| `tests/Feature/TeamManagementTest.php` | editado | Se renombra, pero borrarlo da 403. |

## 3. Comportamiento relevante

- `is_default` no está en `Fillable`: se marca con `forceFill` solo al registrar. Nadie lo puede cambiar desde un
  formulario.
- La persona queda como miembro, no como líder. Si se quiere que sea líder, se agrega `setLeader($user->id)` en
  `CreateNewUser`.

## 4. Pruebas y verificaciones

- `php artisan migrate` aplicado en la BD local.
- `php artisan test` completo: **209 pasan, 1419 aserciones**.
- `types:check`, `vp check` y `pint`: OK. No se revisó en el navegador.

## 5. Pendientes, limitaciones y riesgos

- **Las empresas que ya existían no tienen team "Administrativo".** Solo se crea en registros nuevos. Si hace falta, se
  puede hacer una migración de datos que lo cree en cada empresa con su dueño (`id_owner`).
- Las empresas creadas por la plataforma desde "Empresas" tampoco lo reciben. Esa pantalla no crea un dueño, solo la
  empresa.

## 6. Detalle técnico (para agentes)

- En `CreateNewUser::create()`, dentro de la transacción y después de `id_owner`:
  `Team::create([...])`, luego `forceFill(['is_default' => true])->save()` y `syncPivot($team->users(), [$user->id])`.
- El nombre pasa por el cast `NameCase:first` ("Administrativo" queda igual).
- `TeamPolicy::delete`: `! $team->is_default && can('teams.delete') && canAccessCompany()`.
- Frontend: `v-if="can('teams.delete') && !row.is_default"` en Teams y `v-if="!team.is_default"` en el asistente.
