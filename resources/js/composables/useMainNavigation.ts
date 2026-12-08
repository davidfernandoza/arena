import {
    Building,
    Building2,
    History,
    ClipboardList,
    FileText,
    FolderKanban,
    LayoutGrid,
    ShieldCheck,
    Users,
    UsersRound,
} from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ActivityController from '@/actions/App/Http/Controllers/ActivityController';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import CompanyDocumentController from '@/actions/App/Http/Controllers/CompanyDocumentController';
import FormController from '@/actions/App/Http/Controllers/FormController';
import MyCompanyController from '@/actions/App/Http/Controllers/MyCompanyController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import UserController from '@/actions/App/Http/Controllers/UserController';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import type { NavItem, NavSubItem } from '@/types';

/**
 * Qué hace (simple):
 * - Define el menú principal de la app en un solo lugar y muestra solo los items
 *   que el usuario tiene permiso de ver.
 *
 * Paso a paso:
 * - Declara todos los items (título, ruta, ícono, permiso).
 * - Filtra con usePermissions().can() los que tienen permiso requerido.
 * - Agrega a "Proyectos" el submenú con los proyectos visibles + "Ver todos".
 *
 * Retorna:
 * - computed con la lista de items visibles.
 *
 * Quién lo usa:
 * - AppSidebar (layout con menú lateral) y AppHeader (layout con menú superior).
 *   Cada fase agrega aquí sus módulos. "Mi empresa" (companyOnly) solo para roles de
 *   compañía. Empresas exige companies.view-all porque es
 *   administración de plataforma. Roles usa roles.view: desde el bloque K una empresa
 *   administra sus propios roles.
 */
export function useMainNavigation() {
    const { can } = usePermissions();
    const page = usePage();

    // Submenú "Proyectos": los que la persona puede ver (prop compartida navProjects)
    // y al final "Ver todos" (listado completo con buscador).
    const projectChildren = (): NavSubItem[] => [
        ...(page.props.navProjects ?? []).map((project) => ({
            title: project.name,
            // El proyecto del submenú siempre lleva a sus tareas.
            href: TaskController.index(project.id),
            icon: FolderKanban,
            avatar: project.avatar,
        })),
        { title: 'Ver todos', href: ProjectController.index() },
    ];

    // Se arma dentro del computed: así el submenú se actualiza con las props de cada página.
    const buildItems = (): NavItem[] => [
        { title: 'Inicio', href: dashboard(), icon: LayoutGrid },
        {
            title: 'Proyectos',
            href: ProjectController.index(),
            icon: FolderKanban,
            permission: 'projects.view',
            children: projectChildren(),
        },
        {
            // Bloque W: documentos de proyectos + áreas de documentos de la empresa.
            title: 'Documentos',
            href: CompanyDocumentController.index(),
            icon: FileText,
            permission: 'files.view',
        },
        {
            title: 'Formularios',
            href: FormController.index(),
            icon: ClipboardList,
            permission: 'forms.view',
        },
        {
            // Empresa propia (nombre y logo): solo roles de compañía; la edita el administrador.
            title: 'Mi empresa',
            href: MyCompanyController.show(),
            icon: Building,
            permission: 'companies.view',
            companyOnly: true,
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
            permission: 'roles.view',
        },
        {
            title: 'Empresas',
            href: CompanyController.index(),
            icon: Building2,
            permission: 'companies.view-all',
        },
    ];

    // Usuario de plataforma = tiene companies.view-all (administra todas las empresas).
    const isPlatform = (): boolean => can('companies.view-all');

    return computed(() =>
        buildItems().filter(
            (item) =>
                (!item.permission || can(item.permission)) &&
                (!item.companyOnly || !isPlatform()),
        ),
    );
}
