# Fase 0 — Fundamentos transversales

## 0. Plan utilizado

`.plans/context/arena-mvp/plan.md` (versión 2 + segunda auditoría), sección "Fase 0".

## 1. Qué se pidió, qué se hizo y por qué

Se pidió dejar listas las piezas que todos los módulos (CRUDs) van a reutilizar, para no repetir
código. Se hizo:

- **Filtro automático por empresa:** cualquier modelo que lo use (Team ahora; Project y Form después)
  solo muestra los registros de la empresa del usuario logueado. Quien tiene `companies.view-all` ve
  todas. Sin usuario (comandos, seeders) no filtra. Al crear, se llena la empresa sola.
- **Vínculos con papelera (soft delete) sin duplicados:** al quitar a alguien de un team no se borra la
  fila, se marca como borrada; si se vuelve a agregar, se restaura la misma fila.
- **Búsqueda segura** por texto para los listados.
- **Permisos nuevos:** `projects.view-all` y `tasks.view-all` (ahora son 51; el administrador los tiene todos).
- **Nombres cortos en la base de datos** para relaciones polimórficas (`user` en vez de `App\Models\User`).
- **Traducciones al español** de validaciones, login, contraseñas y paginación.
- **Frontend:** tabla reutilizable con buscador y paginación, diálogo de confirmar borrado, panel lateral
  para formularios, selector múltiple con buscador, `usePermissions()` para mostrar/ocultar botones,
  menú principal centralizado y en español (se quitaron links del starter kit).

## 2. Archivos

**Creados**
- `app/Models/Scopes/CompanyScope.php`: filtro por empresa.
- `app/Models/Concerns/BelongsToCompany.php`: activa el filtro + llena `id_company` + relación `company()`.
- `app/Models/Concerns/SyncsSoftDeletePivots.php`: `attachWithoutDuplicating()` y `syncPivot()`.
- `app/Models/Concerns/Searchable.php`: scope `search()`.
- `database/factories/TeamFactory.php`.
- `lang/es/*.php`, `lang/es.json` (paquete `laravel-lang/common`, dev).
- `resources/js/components/ui/{table,alert-dialog,pagination,command,popover}` (shadcn-vue).
- `resources/js/components/common/{DataTable,ConfirmDelete,FormSheet,MultiSelect}.vue`.
- `resources/js/composables/{usePermissions,useMainNavigation}.ts`.
- `resources/js/types/pagination.ts` (`Paginated<T>`, `SelectOption`).
- `tests/Feature/Models/{BelongsToCompanyTest,SyncsSoftDeletePivotsTest}.php`.

**Editados**
- `app/Models/Team.php`: usa `BelongsToCompany`, `HasFactory`, `Searchable`, `SyncsSoftDeletePivots`
  (se quitó su `company()` propio, ahora viene del trait).
- `app/Models/User.php`: `Searchable`, `SyncsSoftDeletePivots`.
- `app/Models/Company.php`: `Searchable`.
- `app/Providers/AppServiceProvider.php`: `configureMorphMap()` con `enforceMorphMap(['user' => User::class])`.
- `app/Http/Middleware/HandleInertiaRequests.php`: `auth.user` con `company:id,name` y `auth.permissions` (lazy).
- `config/arena.php`: permisos `projects.view-all`, `tasks.view-all`; `per_page`.
- `resources/js/types/{auth,index,navigation}.ts`: `permissions`, `company`, `id_company`, `NavItem.permission`.
- `resources/js/components/AppSidebar.vue`, `AppHeader.vue`: usan `useMainNavigation()`.
- `resources/js/components/NavMain.vue`, `UserMenuContent.vue`, `layouts/settings/Layout.vue`,
  `pages/Dashboard.vue`: textos en español.
- `composer.json/lock`, `package.json/lock`: `laravel-lang/common` (dev); shadcn subió `@lucide/vue` y `reka-ui`.

**Base de datos local** (no es código): fila de `model_has_roles` migrada de `App\Models\User` a `user`
por el morph map; seeder re-corrido para los 2 permisos nuevos.

## 3. Comportamiento relevante

- `CompanyScope::apply()`: sin usuario o con `companies.view-all` → sin filtro; si no →
  `where id_company = usuario.id_company`.
- `BelongsToCompany`: en `creating`, si `id_company` viene vacío usa el del usuario logueado. Si viene
  lleno lo respeta: **los Form Requests deben impedir** mandar otra empresa sin `companies.view-all`.
- `syncPivot($relation, $ids)`: soft delete de los que no vienen + `attachWithoutDuplicating`.
- `scopeSearch($term, $columns)`: OR dentro de `where(fn)` con `orWhereLike` enlazado.
- `DataTable.vue`: usa query string `search` y `page`; columnas por props; slots `cell-<key>`, `actions`, `toolbar`.
- `ConfirmDelete.vue`: recibe una ruta Wayfinder (`{url, method}`) y la ejecuta con `router.visit`.
- `MultiSelect.vue`: genera `name[]` ocultos para el componente `<Form>` de Inertia.

## 4. Verificaciones

- `php artisan test`: 46 pasan, 2 saltados (registro deshabilitado). Nuevos: 5 tests.
- `phpstan`: 0 errores. `pint`: OK. `vue-tsc`: OK. `npm run build`: OK. `vp lint resources/js`: OK.

## 5. Pendientes, riesgos y desde dónde seguir

- Las pantallas de login, recuperar contraseña, 2FA y configuración siguen con textos en inglés del
  starter kit (solo se tradujeron menús). Se puede hacer como cambio pequeño cuando se pida.
- `npm run check` sigue marcando formato en archivos fuera de código (`.agents`, `.plans`, `AGENTS.md`); no se tocaron.
- El CLI de shadcn-vue sobrescribió `button/` y `dialog/` y escribió `import { cn } from "cn"`; se
  restauraron los originales y se corrigieron los imports a `@/lib/utils`. Al agregar más componentes
  shadcn en otras fases, revisar lo mismo.
- **Continuar desde:** Fase 1 (empresas, roles, usuarios, teams), que es la prueba de estas piezas.

## 6. Sección técnica (para el siguiente agente)

- Scope genérico: `@template TModel of Model`, `@implements Scope<TModel>`, `@param Builder<covariant TModel>` (phpstan lo exige).
- `SyncsSoftDeletePivots::pivotQuery()` usa `newPivotStatement()` + `where(foreignPivotKey, parentKey)`
  → incluye filas borradas. No sirve para pivotes con `withPivotValue` (ej. `model_has_file`): ahí usar `attach` normal.
- `enforceMorphMap` está activo: **todo modelo usado en una relación polimórfica o con Spatie `HasRoles`
  debe tener alias** o lanza `ClassMorphViolationException`. Agregar `task`, `comment`, `group`, `response` en sus fases.
- `auth.permissions` es closure (lazy) → se evalúa por request; Spatie lo cachea.
- shadcn-vue: usar `yes n | npx shadcn-vue@latest add <comp>` NO evita sobrescribir; después hacer
  `git checkout -- resources/js/components/ui/button resources/js/components/ui/dialog` y
  `sed` de `from "cn"` → `from '@/lib/utils'`; quitar dependencia `cn` si aparece en package.json.
- Tests siguen convención existente: PHPUnit + `RefreshDatabase`.
