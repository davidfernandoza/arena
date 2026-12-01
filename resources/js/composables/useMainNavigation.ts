import {
    Building2,
    History,
    ClipboardList,
    FolderKanban,
    LayoutGrid,
    ShieldCheck,
    Users,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import ActivityController from '@/actions/App/Http/Controllers/ActivityController';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import FormController from '@/actions/App/Http/Controllers/FormController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import UserController from '@/actions/App/Http/Controllers/UserController';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

/**
 * Qué hace (simple):
 * - Define el menú principal de la app en un solo lugar y muestra solo los items
 *   que el usuario tiene permiso de ver.
 *
 * Paso a paso:
 * - Declara todos los items (título, ruta, ícono, permiso).
 * - Filtra con usePermissions().can() los que tienen permiso requerido.
 *
 * Retorna:
 * - computed con la lista de items visibles.
 *
 * Quién lo usa:
 * - AppSidebar (layout con menú lateral) y AppHeader (layout con menú superior).
 *   Cada fase agrega aquí sus módulos. Empresas y Roles exigen companies.view-all
 *   porque son administración de plataforma.
 */
export function useMainNavigation() {
    const { can } = usePermissions();

    const items: NavItem[] = [
        { title: 'Inicio', href: dashboard(), icon: LayoutGrid },
        {
            title: 'Proyectos',
            href: ProjectController.index(),
            icon: FolderKanban,
            permission: 'projects.view',
        },
        {
            title: 'Formularios',
            href: FormController.index(),
            icon: ClipboardList,
            permission: 'forms.view',
        },
        {
            title: 'Teams',
            href: TeamController.index(),
            icon: UsersRound,
            permission: 'teams.view',
        },
        {
            title: 'Usuarios',
            href: UserController.index(),
            icon: Users,
            permission: 'users.view',
        },
        {
            title: 'Actividad',
            href: ActivityController.index(),
            icon: History,
            permission: 'activity.view',
        },
        {
            title: 'Roles',
            href: RoleController.index(),
            icon: ShieldCheck,
            permission: 'companies.view-all',
        },
        {
            title: 'Empresas',
            href: CompanyController.index(),
            icon: Building2,
            permission: 'companies.view-all',
        },
    ];

    return computed(() =>
        items.filter((item) => !item.permission || can(item.permission)),
    );
}
