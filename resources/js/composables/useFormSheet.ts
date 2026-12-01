import { ref } from 'vue';

/**
 * Qué hace (simple):
 * - Maneja el panel lateral de crear/editar de un CRUD: si está abierto y qué
 *   registro se está editando (null = crear uno nuevo).
 *
 * Retorna:
 * - open: si el panel está abierto.
 * - editing: registro en edición o null.
 * - create(): abre el panel vacío.
 * - edit(row): abre el panel con el registro.
 * - close(): cierra el panel (se usa al guardar con éxito).
 *
 * Quién lo usa:
 * - Páginas Index de cada CRUD (teams, usuarios, roles, empresas...).
 */
export function useFormSheet<T>() {
    const open = ref(false);
    const editing = ref<T | null>(null);

    const create = (): void => {
        editing.value = null;
        open.value = true;
    };

    const edit = (row: T): void => {
        editing.value = row;
        open.value = true;
    };

    const close = (): void => {
        open.value = false;
    };

    return { open, editing, create, edit, close };
}
