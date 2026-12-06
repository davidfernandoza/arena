import { router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import FileController from '@/actions/App/Http/Controllers/FileController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import type { FileRow, TaskRow } from '@/types';

/**
 * Qué hace (simple):
 * - Guardar la tarea "en el lugar" (bloque 0.1): cada campo se guarda solo, enviando
 *   únicamente ese campo al update de la tarea (el servidor no toca lo demás).
 * - Subir archivos a la tarea (arrastrar y soltar) e imágenes para la descripción.
 *
 * Retorna:
 * - saving: si hay un guardado en curso.
 * - errors: errores del último guardado por campo.
 * - save(fields): guarda esos campos; devuelve true si salió bien.
 * - uploadFiles(files): sube archivos; devuelve los archivos nuevos.
 * - uploadImage(file): sube una imagen y devuelve "/files/{id}" (o null).
 *
 * Quién lo usa:
 * - TaskDetail.vue.
 */
export function useTaskInlineEdit(projectId: number, taskId: number) {
    const page = usePage();
    const saving = ref(false);
    const errors = ref<Record<string, string>>({});

    const currentFiles = (): FileRow[] =>
        (page.props.openTask as TaskRow | null)?.files ?? [];

    function save(fields: Record<string, unknown>): Promise<boolean> {
        saving.value = true;

        return new Promise((resolve) => {
            router.put(
                TaskController.update.url([projectId, taskId]),
                { ...fields, inline: 1 } as never,
                {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () => {
                        errors.value = {};
                        resolve(true);
                    },
                    onError: (bag) => {
                        errors.value = bag;
                        toast.error(
                            Object.values(bag)[0] ?? 'No se pudo guardar.',
                        );
                        resolve(false);
                    },
                    onFinish: () => {
                        saving.value = false;
                    },
                },
            );
        });
    }

    function uploadFiles(files: File[]): Promise<FileRow[]> {
        const before = new Set(currentFiles().map((file) => file.id));

        return new Promise((resolve) => {
            router.post(
                FileController.store.url(projectId),
                { owner_type: 'task', owner_id: taskId, files } as never,
                {
                    forceFormData: true,
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () =>
                        resolve(
                            currentFiles().filter(
                                (file) => !before.has(file.id),
                            ),
                        ),
                    onError: (bag) => {
                        toast.error(
                            Object.values(bag)[0] ??
                                'No se pudo subir el archivo.',
                        );
                        resolve([]);
                    },
                },
            );
        });
    }

    async function uploadImage(file: File): Promise<string | null> {
        const [uploaded] = await uploadFiles([file]);

        return uploaded?.is_image ? `/files/${uploaded.id}` : null;
    }

    return { saving, errors, save, uploadFiles, uploadImage };
}
