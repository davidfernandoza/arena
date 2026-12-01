import { router } from '@inertiajs/vue3';

type QueryValue = string | number | null | undefined;

/**
 * Qué hace (simple):
 * - Lee y cambia los filtros que viven en la URL (?search=...&page=2) sin perder los
 *   demás, recargando solo los datos de la página actual.
 *
 * Retorna:
 * - current(): filtros actuales de la URL.
 * - visit(changes): aplica cambios (null/undefined/'' borra el filtro) y recarga.
 *
 * Quién lo usa:
 * - DataTable (buscador y paginación) y la pantalla de tareas (filtros y vista).
 */
export function useUrlQuery() {
    const current = (): Record<string, string> =>
        Object.fromEntries(new URLSearchParams(window.location.search));

    const visit = (changes: Record<string, QueryValue>): void => {
        const query: Record<string, string | number> = {};

        for (const [key, value] of Object.entries({
            ...current(),
            ...changes,
        })) {
            if (value !== null && value !== undefined && value !== '') {
                query[key] = value;
            }
        }

        router.get(window.location.pathname, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return { current, visit };
}
