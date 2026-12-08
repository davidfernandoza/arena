import { usePage } from '@inertiajs/vue3';

export type UseMeReturn = {
    /** true si el id es el del usuario con sesión. */
    isMe: (id?: number | null) => boolean;
    /** Nombre con " (Yo)" al lado si es el usuario con sesión. */
    withMe: (name: string, id?: number | null) => string;
};

/**
 * Qué hace (simple):
 * - Marca al usuario con sesión en los listados de personas: "Ana Pérez (Yo)".
 *   Solo para listados (tablas, tareas, comentarios); no en el menú de usuario.
 *
 * Paso a paso:
 * - Lee el id del usuario con sesión de las props compartidas (auth.user.id).
 * - isMe() compara un id con ese; withMe() agrega " (Yo)" al nombre si coincide.
 *
 * Retorna:
 * - { isMe, withMe }.
 *
 * Quién lo usa:
 * - users/Index, teams/Index, TaskCard, TaskList, TaskDetail y CommentItem.
 */
export function useMe(): UseMeReturn {
    const page = usePage();

    const isMe = (id?: number | null): boolean =>
        id != null && id === page.props.auth.user?.id;

    const withMe = (name: string, id?: number | null): string =>
        isMe(id) ? `${name} (Yo)` : name;

    return { isMe, withMe };
}
