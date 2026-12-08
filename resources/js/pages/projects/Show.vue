<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Crown, FolderKanban, ListTodo, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import EntityName from '@/components/common/EntityName.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import EntityAvatar from '@/components/common/EntityAvatar.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import AreasPanel from '@/components/projects/AreasPanel.vue';
import NotificationRulesPanel from '@/components/projects/NotificationRulesPanel.vue';
import ProjectTabs from '@/components/projects/ProjectTabs.vue';
import StatusesPanel from '@/components/projects/StatusesPanel.vue';
import TeamLeaders from '@/components/teams/TeamLeaders.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { usePermissions } from '@/composables/usePermissions';
import type {
    AreaRow,
    AreaType,
    ProjectRow,
    SelectOption,
    StatusRow,
} from '@/types';

const props = defineProps<{
    project: ProjectRow;
    statuses: StatusRow[];
    areas: AreaRow[];
    teamOptions: SelectOption[];
    areaTypes: { value: AreaType; label: string }[];
    /** Avisos del proyecto (bloque A). */
    notificationRules: Record<string, string[]>;
    notificationDefaults: boolean;
    notificationEvents: { value: string; label: string }[];
    notificationRecipients: { value: string; label: string }[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Proyectos', href: ProjectController.index() },
        {
            title: props.project.name,
            href: ProjectController.show(props.project.id),
        },
    ],
});

const { can } = usePermissions();

const editOpen = ref(false);
const teams = ref<number[]>([]);

watch(editOpen, (isOpen) => {
    if (isOpen) {
        teams.value = props.project.teams.map((team) => team.id);
    }
});

const teamChoices = computed(() =>
    props.teamOptions.filter(
        (team) => team.company_id === props.project.id_company,
    ),
);
</script>

<template>
    <Head :title="project.name" />

    <div class="flex flex-col gap-6 p-4">
        <ProjectTabs :project-id="project.id" current="settings" />
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-3">
                    <EntityAvatar
                        :src="project.avatar"
                        :name="project.name"
                        size="size-12"
                    />
                    <Heading
                        :title="project.name"
                        description="Configuración del proyecto"
                        class="mb-0!"
                    />
                </div>
                <div class="flex flex-wrap gap-1">
                    <Badge
                        v-for="team in project.teams"
                        :key="team.id"
                        variant="secondary"
                        :title="
                            team.leader
                                ? `Líder: ${team.leader}`
                                : 'Team sin líder'
                        "
                    >
                        <EntityName
                            kind="team"
                            :name="team.name"
                            :avatar="team.avatar"
                            size="size-4"
                        />
                        <template v-if="team.leader">
                            · <Crown class="size-3" /> {{ team.leader }}
                        </template>
                    </Badge>
                    <span
                        v-if="!project.teams.length"
                        class="text-sm text-muted-foreground"
                    >
                        Sin teams: solo lo ve quien puede ver todos los
                        proyectos.
                    </span>
                </div>
            </div>
            <div class="flex gap-2">
                <Button as-child>
                    <Link :href="TaskController.index(project.id)"
                        ><ListTodo /> Ver tareas</Link
                    >
                </Button>
                <Button
                    v-if="can('projects.update')"
                    variant="outline"
                    @click="editOpen = true"
                >
                    <Pencil /> Editar
                </Button>
                <ConfirmDelete
                    v-if="can('projects.delete')"
                    :action="ProjectController.destroy(project.id)"
                    title="¿Eliminar este proyecto?"
                    description="Sus tareas, áreas y estados dejarán de mostrarse."
                >
                    <Button variant="outline"
                        ><Trash2 class="text-destructive" /> Eliminar</Button
                    >
                </ConfirmDelete>
            </div>
        </div>

        <Tabs default-value="statuses">
            <TabsList>
                <TabsTrigger value="statuses">Estados</TabsTrigger>
                <TabsTrigger value="areas">Áreas y grupos</TabsTrigger>
                <TabsTrigger value="notifications">Avisos</TabsTrigger>
            </TabsList>
            <TabsContent value="statuses" class="pt-4">
                <StatusesPanel :project-id="project.id" :statuses="statuses" />
            </TabsContent>
            <TabsContent value="areas" class="pt-4">
                <AreasPanel
                    :project-id="project.id"
                    :areas="areas"
                    :area-types="areaTypes"
                />
            </TabsContent>
            <TabsContent value="notifications" class="pt-4">
                <NotificationRulesPanel
                    :project-id="project.id"
                    :rules="notificationRules"
                    :uses-defaults="notificationDefaults"
                    :events="notificationEvents"
                    :recipients="notificationRecipients"
                    :can-edit="can('projects.update')"
                />
            </TabsContent>
        </Tabs>
    </div>

    <FormDialog v-model:open="editOpen" title="Editar proyecto">
        <Form
            v-bind="ProjectController.update.form(project.id)"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="editOpen = false"
        >
            <div class="grid gap-2">
                <Label>Imagen del proyecto (opcional)</Label>
                <ImageCropField
                    :key="project.avatar ?? 'sin-imagen'"
                    name="avatar"
                    :icon="FolderKanban"
                    shape="square"
                    :current="project.avatar"
                    :fallback="project.name"
                />
                <InputError :message="errors.avatar" />
            </div>

            <div class="grid gap-2">
                <Label for="project-name">Nombre</Label>
                <Input
                    id="project-name"
                    name="name"
                    :default-value="project.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label>Teams</Label>
                <p class="text-xs text-muted-foreground">
                    Elige los equipos que trabajarán en este proyecto.
                </p>
                <MultiSelect
                    v-model="teams"
                    name="teams"
                    :options="teamChoices"
                    avatar-kind="team"
                    placeholder="Elegir teams"
                />
                <TeamLeaders :selected="teams" :options="teamChoices" />
                <InputError :message="errors.teams ?? errors['teams.0']" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
