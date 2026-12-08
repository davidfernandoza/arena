import { ref } from 'vue';

export type SprintDatesChoice = 'adjust' | 'clear';

type Pending = {
    message: string;
    answer: (choice: SprintDatesChoice | null) => void;
};

/** Estado compartido: una sola pregunta abierta a la vez para toda la página. */
const pending = ref<Pending | null>(null);

/**
 * Qué hace (simple):
 * - Pregunta qué hacer cuando la fecha de cierre de una tarea pasa el fin del sprint que se
 *   le asigna: reacomodar la fecha (al fin del sprint) o quitar las fechas.
 *
 * Retorna:
 * - pending: la pregunta abierta (o null); la muestra SprintDatesDialog.
 * - ask(message): abre la pregunta y resuelve con la opción elegida (null = cancelar).
 *
 * Quién lo usa:
 * - useTaskInlineEdit (al recibir el error "sprint_dates") y SprintDatesDialog.vue.
 */
export function useSprintDatesPrompt() {
    function ask(message: string): Promise<SprintDatesChoice | null> {
        pending.value?.answer(null);

        return new Promise((resolve) => {
            pending.value = {
                message,
                answer: (choice) => {
                    pending.value = null;
                    resolve(choice);
                },
            };
        });
    }

    return { pending, ask };
}
