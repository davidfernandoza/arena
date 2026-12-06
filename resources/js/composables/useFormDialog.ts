import { ref } from 'vue';

/**
 * Qué hace (simple):
 * - Maneja la ventana (FormDialog) de crear/editar de un CRUD: si está abierta y qué
 *   registro se está editando (null = crear uno nuevo).
 *
 * Retorna:
 * - open: si la ventana está abierta.
 * - editing: registro en edición o null.
 * - create(): abre la ventana vacía.
 * - edit(row): abre la ventana con el registro.
 * - close(): cierra la ventana (se usa al guardar con éxito).
 *
 * Quién lo usa:
 * - Páginas Index de cada CRUD (teams, usuarios, roles, empresas...).
 */
export function useFormDialog<T>() {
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
