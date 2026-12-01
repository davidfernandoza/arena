import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Qué hace (simple):
 * - Permite preguntar en Vue si el usuario logueado tiene un permiso, para mostrar u
 *   ocultar botones y menús. La seguridad real está en el backend (Policies).
 *
 * Paso a paso:
 * - Lee auth.permissions de las props compartidas de Inertia.
 * - can(permiso) responde si está en la lista.
 *
 * Retorna:
 * - can(permission): true si el usuario tiene ese permiso.
 *
 * Quién lo usa:
 * - AppSidebar (items del menú) y las páginas CRUD (botones crear/editar/borrar).
 */
export function usePermissions() {
    const page = usePage();
    const permissions = computed(
        () => new Set(page.props.auth.permissions ?? []),
    );

    const can = (permission: string): boolean =>
        permissions.value.has(permission);

    return { can };
}
