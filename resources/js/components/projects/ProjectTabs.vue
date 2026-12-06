<script setup lang="ts">
/**
 * Pestañas de un proyecto: Tareas, Documentos, Formularios y Configuración (según permisos).
 * Se usa arriba de cada página del proyecto.
 */
import { Link } from '@inertiajs/vue3';
import { ClipboardList, FileText, ListTodo, Settings } from '@lucide/vue';
import DocumentController from '@/actions/App/Http/Controllers/DocumentController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import ProjectFormController from '@/actions/App/Http/Controllers/ProjectFormController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import { usePermissions } from '@/composables/usePermissions';

defineProps<{
    projectId: number;
    current: 'tasks' | 'documents' | 'forms' | 'settings';
}>();

const { can } = usePermissions();

const linkClass =
    'inline-flex items-center gap-1.5 border-b-2 px-1 pb-2 text-sm';
const active = 'border-primary font-medium text-foreground';
const inactive =
    'border-transparent text-muted-foreground hover:text-foreground';
</script>

<template>
    <nav class="flex gap-4 border-b" aria-label="Secciones del proyecto">
        <Link
            :href="TaskController.index(projectId)"
            :class="[linkClass, current === 'tasks' ? active : inactive]"
        >
            <ListTodo class="size-4" /> Tareas
        </Link>
        <Link
            v-if="can('files.view')"
            :href="DocumentController.index(projectId)"
            :class="[linkClass, current === 'documents' ? active : inactive]"
        >
            <FileText class="size-4" /> Documentos
        </Link>
        <Link
            v-if="can('forms.view')"
            :href="ProjectFormController.index(projectId)"
            :class="[linkClass, current === 'forms' ? active : inactive]"
        >
            <ClipboardList class="size-4" /> Formularios
        </Link>
        <Link
            v-if="can('projects.update')"
            :href="ProjectController.show(projectId)"
            :class="[linkClass, current === 'settings' ? active : inactive]"
        >
            <Settings class="size-4" /> Configuración
        </Link>
    </nav>
</template>
