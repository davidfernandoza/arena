# Rol "usuario"

## 0. Prompt inicial

> "hay que crear un rol nuevo que se llame usuario el cual va a trabajar en un proyecto"

Cambio pequeño, sin plan previo.

## 1. Qué se pidió, qué se hizo y por qué

Se creó el rol de compañía `usuario` para la persona que trabaja dentro de los proyectos de sus teams.
Puede ver el proyecto y su tablero, crear y editar o mover tareas, comentar, subir archivos, ver formularios
y ver la actividad. No puede:

- borrar tareas;
- administrar el proyecto (editarlo, ni gestionar sus estados, áreas o grupos);
- ver proyectos de otros teams;
- ver la lista de usuarios ni la de teams.

Se agregó como plantilla en `config/arena.php`, igual que `product manager` y `cliente`. Así es un rol del sistema:
se crea con el seeder, todas las empresas lo pueden asignar y no se puede borrar ni renombrar.
Sus permisos se pueden ajustar después desde la pantalla Roles (solo plataforma), y el seeder no pisa esos cambios.

## 2. Archivos

| Archivo | Estado | Propósito |
|---|---|---|
| `config/arena.php` | editado | Plantilla `usuario` en `company_role_templates`. |
| `tests/Feature/DatabaseSeederTest.php` | editado | Verifica que exista el rol y los permisos que tiene y no tiene. |
| `tests/Feature/CompanyRoleTest.php` | editado | La lista de roles visibles ahora incluye `usuario`. |

## 3. Comportamiento relevante

- Permisos: `projects.view`, `status.view`, `areas.view`, `groups.view`, `tasks.view`, `tasks.create`, `tasks.update`,
  `comments.view`, `comments.create`, `comments.update`, `files.view`, `files.create`, `forms.view`, `activity.view`.
- Qué proyectos ve lo deciden las policies (`Project::isVisibleTo`): los de sus teams o las tareas donde está vinculado.
  Por eso hay que meter a la persona en el team del proyecto.
- Comentarios: según `CommentPolicy`, solo edita y borra los suyos.

## 4. Pruebas y verificaciones

- `php artisan test` en DatabaseSeeder, CompanyRole, TaskManagement y ProjectManagement: **35 pasan, 264 aserciones**.
- `php artisan db:seed --class=RolesAndPermissionsSeeder` en la BD local: el rol quedó creado con los 14 permisos.

## 5. Pendientes, limitaciones y riesgos

- `tasks.update` permite editar cualquier tarea visible, no solo las asignadas a la persona.
  Si se quiere limitar a "solo mis tareas", hace falta una regla nueva en `TaskPolicy`.
- Sin `users.view`: si alguna pantalla de tareas necesitara ese permiso para listar responsables, habría que agregarlo.
  En las pruebas no fue necesario.

## 6. Detalle técnico (para agentes)

- `RolesAndPermissionsSeeder::seedCompanyRole()` crea el rol si no existe y le da sus permisos solo al crearlo.
  En corridas siguientes solo agrega permisos nuevos del catálogo.
- `Role::isSystem()` usa los nombres de `company_role_templates`, así que `usuario` queda protegido contra borrado o renombre.
