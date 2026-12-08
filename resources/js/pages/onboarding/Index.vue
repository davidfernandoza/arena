<script setup lang="ts">
/**
 * Asistente de empresa nueva (solo para quien la registró). Pasos (los manda el backend):
 * profile (tus datos: nombre, documento y foto), company (nombre y logo), teams (nombre y
 * logo), users (invitar) y projects (nombre, logo y teams). Hace falta al menos un team, una
 * persona y un proyecto (requirements). Los logos son opcionales: sin logo salen las iniciales.
 * Página sin menú lateral: hasta terminar, el sistema siempre trae aquí.
 */
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Check,
    FolderKanban,
    LogOut,
    Pencil,
    Trash2,
    UsersRound,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import OnboardingController from '@/actions/App/Http/Controllers/OnboardingController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import EntityName from '@/components/common/EntityName.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AppWordmark from '@/components/AppWordmark.vue';
import DocumentFields from '@/components/common/DocumentFields.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import InvitationList from '@/components/invitations/InvitationList.vue';
import InviteForm from '@/components/invitations/InviteForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { logout } from '@/routes';
import type { AvatarRef, InvitationRow, SelectOption } from '@/types';

const props = defineProps<{
    company: {
        id: number;
        name: string;
        logo: string | null;
        reached_step: number;
    };
    profile: {
        full_name: string | null;
        document_type: string | null;
        document_number: string | null;
        avatar: string | null;
    };
    steps: { key: string; label: string }[];
    step: number;
    teams: OnboardingTeam[];
    invitations: InvitationRow[];
    /** Quien registra la empresa: primero en la lista del paso Usuarios (no se quita). */
    me: {
        id: number;
        full_name: string;
        email: string;
        avatar: string | null;
        role: string | null;
        teams: { id: number; name: string; avatar: string | null }[];
    };
    projects: OnboardingProject[];
    roleOptions: SelectOption[];
    teamOptions: SelectOption[];
    /** Mínimo de un registro por paso: false = todavía falta. */
    requirements: Record<RequiredStep, boolean>;
}>();

type RequiredStep = 'teams' | 'users' | 'projects';

/** Team del asistente: miembros y líder se reenvían al editar para no perderlos. */
type OnboardingTeam = AvatarRef & {
    users_count: number;
    users: number[];
    id_leader: number | null;
    /** Team por defecto ("Administrativo"): no se puede quitar. */
    is_default: boolean;
};
type OnboardingProject = AvatarRef & { teams: number[] };

const projectTeams = ref<number[]>([]);
// Registro que se está editando en el formulario de la izquierda (null = crear uno nuevo).
const editingTeam = ref<OnboardingTeam | null>(null);
const editingProject = ref<OnboardingProject | null>(null);

/** Carga el proyecto en el formulario (nombre, logo y teams) para editarlo. */
function editProject(project: OnboardingProject): void {
    editingProject.value = project;
    projectTeams.value = [...project.teams];
}

/** Vuelve el formulario de proyectos a "crear" (tras guardar o al cancelar). */
function stopEditingProject(): void {
    editingProject.value = null;
    projectTeams.value = [];
}

/** Si se quitó el team que se estaba editando, el formulario vuelve a "crear". */
function onTeamDeleted(id: number): void {
    if (editingTeam.value?.id === id) {
        editingTeam.value = null;
    }
}

function onProjectDeleted(id: number): void {
    if (editingProject.value?.id === id) {
        stopEditingProject();
    }
}
const isLast = (): boolean => props.step === props.steps.length;
// Nombre del paso actual: las plantillas se eligen por nombre, no por número.
const current = computed(() => props.steps[props.step - 1]?.key);
// "profile" y "company" se avanzan guardando su formulario (sin Atrás/Siguiente).
const hasNav = computed(
    () => !['profile', 'company'].includes(current.value ?? ''),
);

const page = usePage();

// --- Paso Usuarios: quien registra elige sus teams (fila "(Yo)") ---
const editingMyTeams = ref(false);
const myTeams = ref<number[]>([]);

function editMyTeams(): void {
    myTeams.value = props.me.teams.map((team) => team.id);
    editingMyTeams.value = true;
    // Abre el selector enseguida.
    void nextTick(() =>
        document
            .querySelector<HTMLButtonElement>('[data-my-teams] button')
            ?.click(),
    );
}

function saveMyTeams(): void {
    editingMyTeams.value = false;
    const current = props.me.teams.map((team) => team.id);
    const same =
        current.length === myTeams.value.length &&
        current.every((id) => myTeams.value.includes(id));

    if (!same) {
        router.put(
            OnboardingController.updateMyTeams.url(),
            { teams: myTeams.value },
            { preserveScroll: true },
        );
    }
}

// Mensajes cuando falta el mínimo (mismos textos que lang/es/onboarding.php).
const requiredMessages: Record<RequiredStep, string> = {
    teams: 'Crea al menos un team para continuar.',
    users: 'Invita al menos a una persona para continuar.',
    projects: 'Crea al menos un proyecto para terminar.',
};

/** Qué falta para avanzar: en el último paso revisa todos; si no, solo el actual. */
const missing = computed<string | null>(() => {
    const keys = (
        isLast() ? Object.keys(requiredMessages) : [current.value ?? '']
    ).filter((key): key is RequiredStep => key in requiredMessages);
    const pending = keys.find((key) => !props.requirements[key]);

    return pending ? requiredMessages[pending] : null;
});
</script>

<template>
    <Head title="Configura tu empresa" />

    <div class="min-h-svh bg-muted/40">
        <header
            class="flex items-center justify-between border-b bg-background px-4 py-3"
        >
            <div class="flex items-center gap-2 font-medium">
                <AppLogoMark class="size-7" />
                <AppWordmark class="text-lg" />
            </div>
            <Button variant="ghost" size="sm" as-child>
                <Link :href="logout()" as="button">
                    <LogOut /> Cerrar sesión
                </Link>
            </Button>
        </header>

        <!-- Más ancho en teams, usuarios y proyectos: formulario y lista lado a lado. -->
        <main
            class="mx-auto flex flex-col gap-6 px-4 py-8"
            :class="hasNav ? 'max-w-5xl' : 'max-w-2xl'"
        >
            <div>
                <h1 class="text-2xl font-semibold">Configura tu empresa</h1>
                <p class="text-sm text-muted-foreground">
                    Unos pasos rápidos para empezar. Lo que no hagas ahora lo
                    puedes hacer después desde el menú.
                </p>
            </div>

            <ol class="flex flex-wrap gap-2">
                <li v-for="(item, index) in steps" :key="item.key">
                    <component
                        :is="index + 1 <= company.reached_step ? Link : 'span'"
                        :href="
                            OnboardingController.show({
                                query: { step: index + 1 },
                            }).url
                        "
                        class="flex items-center gap-2 rounded-full border px-3 py-1 text-sm"
                        :class="
                            index + 1 === step
                                ? 'border-primary bg-primary text-primary-foreground'
                                : index + 1 < company.reached_step
                                  ? 'bg-background'
                                  : 'text-muted-foreground'
                        "
                    >
                        <Check
                            v-if="index + 1 < company.reached_step"
                            class="size-3"
                        />
                        <span v-else>{{ index + 1 }}.</span>
                        {{ item.label }}
                    </component>
                </li>
            </ol>

            <section
                class="flex flex-col gap-4 rounded-xl border bg-background p-6"
            >
                <!-- Paso: tus datos (nombre, documento y foto) -->
                <template v-if="current === 'profile'">
                    <div>
                        <h2 class="font-medium">Cuéntanos de ti</h2>
                        <p class="text-sm text-muted-foreground">
                            Así te verá tu equipo en Arena.
                        </p>
                    </div>
                    <Form
                        v-bind="OnboardingController.updateProfile.form()"
                        class="flex flex-col gap-4"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid gap-2">
                            <Label>Foto de perfil (opcional)</Label>
                            <ImageCropField
                                :key="profile.avatar ?? 'sin-foto'"
                                name="avatar"
                                :current="profile.avatar"
                                :fallback="profile.full_name ?? ''"
                            />
                            <InputError :message="errors.avatar" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="full_name">Nombre completo</Label>
                            <Input
                                id="full_name"
                                name="full_name"
                                :default-value="profile.full_name ?? undefined"
                                required
                                v-focus
                                autocomplete="name"
                                placeholder="Tu nombre"
                            />
                            <InputError :message="errors.full_name" />
                        </div>
                        <DocumentFields
                            :errors="errors"
                            :default-type="profile.document_type"
                            :default-number="profile.document_number"
                        />
                        <Button type="submit" :disabled="processing"
                            >Guardar y seguir</Button
                        >
                    </Form>
                </template>

                <!-- Paso: empresa -->
                <template v-else-if="current === 'company'">
                    <div>
                        <h2 class="font-medium">¿Cómo se llama tu empresa?</h2>
                        <p class="text-sm text-muted-foreground">
                            Así la verán las personas que invites.
                        </p>
                    </div>
                    <Form
                        v-bind="OnboardingController.updateCompany.form()"
                        class="flex flex-col gap-4"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid gap-2">
                            <Label>Logo (opcional)</Label>
                            <ImageCropField
                                :key="company.logo ?? 'sin-logo'"
                                name="logo"
                                shape="square"
                                :current="company.logo"
                                :fallback="company.name"
                            />
                            <InputError :message="errors.logo" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="name">Nombre de la empresa</Label>
                            <Input
                                id="name"
                                name="name"
                                :default-value="company.name"
                                required
                                v-focus
                            />
                            <InputError :message="errors.name" />
                        </div>
                        <Button type="submit" :disabled="processing"
                            >Guardar y seguir</Button
                        >
                    </Form>
                </template>

                <!-- Paso: teams (formulario | línea | lista con scroll; editar y quitar) -->
                <template v-else-if="current === 'teams'">
                    <div>
                        <h2 class="font-medium">Crea tus teams</h2>
                        <p class="text-sm text-muted-foreground">
                            Grupos de personas que trabajan juntas (ej.
                            Desarrollo, Diseño, Soporte).
                        </p>
                    </div>
                    <div
                        class="grid items-start gap-6 md:grid-cols-2 md:items-stretch"
                    >
                        <!-- key: al cambiar entre crear y editar se recargan los campos. -->
                        <Form
                            :key="editingTeam?.id ?? 'nuevo'"
                            v-bind="
                                editingTeam
                                    ? TeamController.update.form(editingTeam.id)
                                    : TeamController.store.form()
                            "
                            class="flex flex-col gap-4"
                            reset-on-success
                            v-slot="{ errors, processing }"
                            @success="editingTeam = null"
                        >
                            <div class="grid gap-2">
                                <Label>Logo del team (opcional)</Label>
                                <!-- key: el recorte se vacía al agregar o editar cada team. -->
                                <ImageCropField
                                    :key="`team-${editingTeam?.id ?? 'nuevo'}-${teams.length}`"
                                    name="avatar"
                                    shape="square"
                                    :icon="UsersRound"
                                    :current="editingTeam?.avatar ?? null"
                                    :fallback="editingTeam?.name ?? ''"
                                />
                                <InputError :message="errors.avatar" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="team_name">Nombre del team</Label>
                                <Input
                                    id="team_name"
                                    name="name"
                                    :default-value="editingTeam?.name"
                                    placeholder="Ej. Desarrollo"
                                    required
                                />
                                <InputError :message="errors.name" />
                            </div>
                            <!-- Al editar se mandan los miembros y el líder actuales para no perderlos. -->
                            <template v-if="editingTeam">
                                <input
                                    v-for="userId in editingTeam.users"
                                    :key="userId"
                                    type="hidden"
                                    name="users[]"
                                    :value="userId"
                                />
                                <input
                                    v-if="editingTeam.id_leader"
                                    type="hidden"
                                    name="id_leader"
                                    :value="editingTeam.id_leader"
                                />
                            </template>
                            <div class="flex gap-2">
                                <Button
                                    type="submit"
                                    class="flex-1"
                                    :disabled="processing"
                                    >{{
                                        editingTeam
                                            ? 'Guardar cambios'
                                            : 'Agregar team'
                                    }}</Button
                                >
                                <Button
                                    v-if="editingTeam"
                                    type="button"
                                    variant="outline"
                                    @click="editingTeam = null"
                                    >Cancelar</Button
                                >
                            </div>
                        </Form>
                        <div
                            class="relative grid content-start gap-2 border-t pt-6 md:border-t-0 md:border-l md:pt-0 md:pl-6"
                        >
                            <h3 class="truncate text-sm font-medium">
                                Teams creados ({{ teams.length }})
                            </h3>
                            <!-- Alto fijo: si la lista se pasa, scroll dentro del cuadro. -->
                            <div
                                class="h-48 overflow-y-auto md:absolute md:top-7 md:right-0 md:bottom-0 md:left-6 md:h-auto"
                            >
                                <ul v-if="teams.length" class="divide-y">
                                    <li
                                        v-for="team in teams"
                                        :key="team.id"
                                        class="flex items-center gap-2 py-3 text-sm"
                                        :class="{
                                            'bg-muted/50':
                                                editingTeam?.id === team.id,
                                        }"
                                    >
                                        <EntityName
                                            kind="team"
                                            :name="team.name"
                                            :avatar="team.avatar"
                                            class="flex-1"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="`Editar ${team.name}`"
                                            @click="editingTeam = team"
                                        >
                                            <Pencil />
                                        </Button>
                                        <!-- El team por defecto ("Administrativo") no se puede quitar. -->
                                        <ConfirmDelete
                                            v-if="!team.is_default"
                                            :action="
                                                TeamController.destroy(team.id)
                                            "
                                            title="¿Quitar este team?"
                                            confirm-text="Quitar"
                                            @deleted="onTeamDeleted(team.id)"
                                        >
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Quitar"
                                            >
                                                <Trash2 />
                                            </Button>
                                        </ConfirmDelete>
                                    </li>
                                </ul>
                                <p v-else class="text-sm text-muted-foreground">
                                    Aún no hay teams.
                                </p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Paso: usuarios (formulario | línea | lista con scroll) -->
                <template v-else-if="current === 'users'">
                    <div>
                        <h2 class="font-medium">Invita a tu equipo</h2>
                        <p class="text-sm text-muted-foreground">
                            A cada persona le llega un correo para crear su
                            contraseña.
                        </p>
                    </div>
                    <div
                        class="grid items-start gap-6 md:grid-cols-2 md:items-stretch"
                    >
                        <InviteForm
                            :role-options="roleOptions"
                            :team-options="teamOptions"
                        />
                        <div
                            class="relative grid content-start gap-2 border-t pt-6 md:border-t-0 md:border-l md:pt-0 md:pl-6"
                        >
                            <h3 class="truncate text-sm font-medium">
                                Personas ({{ invitations.length + 1 }})
                            </h3>
                            <div
                                class="h-48 overflow-y-auto md:absolute md:top-7 md:right-0 md:bottom-0 md:left-6 md:h-auto [&_li]:px-0 [&>ul]:rounded-none [&>ul]:border-0"
                            >
                                <!-- Quien registra: siempre primero, sin quitar ni reenviar. -->
                                <div
                                    class="flex flex-wrap items-start gap-x-3 gap-y-1 border-b py-3"
                                >
                                    <UserAvatar :user="me" size="size-8" />
                                    <div class="grid min-w-0 flex-1 gap-0.5">
                                        <p class="truncate text-sm font-medium">
                                            {{ me.full_name }} (Yo)
                                        </p>
                                        <p
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ me.email }}
                                        </p>
                                    </div>
                                    <Badge variant="secondary">Tú</Badge>
                                    <!-- "Rol:" y "Teams:" en una línea que ocupa toda la fila. -->
                                    <div
                                        class="flex w-full min-w-0 basis-full items-center gap-x-3 text-xs whitespace-nowrap text-muted-foreground"
                                    >
                                        <span v-if="me.role" class="shrink-0"
                                            ><span class="font-medium"
                                                >Rol:</span
                                            >
                                            {{ me.role }}</span
                                        >
                                        <span
                                            class="flex min-w-0 items-center gap-x-1.5 overflow-hidden"
                                        >
                                            <span class="shrink-0 font-medium"
                                                >Teams:</span
                                            >
                                            <EntityName
                                                v-for="team in (
                                                    me.teams ?? []
                                                ).slice(0, 1)"
                                                :key="team.id"
                                                kind="team"
                                                :name="team.name"
                                                :avatar="team.avatar"
                                                size="size-4"
                                            />
                                            <!-- Solo 1 team; el resto en el title de los tres puntos. -->
                                            <span
                                                v-if="
                                                    (me.teams ?? []).length > 1
                                                "
                                                class="shrink-0 cursor-help"
                                                :title="
                                                    (me.teams ?? [])
                                                        .slice(1)
                                                        .map(
                                                            (team) => team.name,
                                                        )
                                                        .join(', ')
                                                "
                                                >…</span
                                            >
                                            <span v-if="!me.teams.length"
                                                >Ninguno</span
                                            >
                                            <!-- Quien registra sí puede cambiar sus teams. -->
                                            <button
                                                type="button"
                                                class="shrink-0 rounded p-0.5 hover:bg-muted hover:text-foreground"
                                                aria-label="Cambiar mis teams"
                                                title="Cambiar mis teams"
                                                @click="editMyTeams"
                                            >
                                                <Pencil class="size-3" />
                                            </button>
                                        </span>
                                    </div>
                                    <MultiSelect
                                        v-if="editingMyTeams"
                                        v-model="myTeams"
                                        :options="teamOptions"
                                        avatar-kind="team"
                                        placeholder="Elegir mis teams"
                                        class="w-full basis-full"
                                        data-my-teams
                                        @close="saveMyTeams"
                                    />
                                </div>
                                <InvitationList
                                    v-if="invitations.length"
                                    :invitations="invitations"
                                    :role-options="roleOptions"
                                    :team-options="teamOptions"
                                />
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Paso: proyectos (formulario | línea | lista con scroll; editar y quitar) -->
                <template v-else>
                    <div>
                        <h2 class="font-medium">Crea tus proyectos</h2>
                        <p class="text-sm text-muted-foreground">
                            Cada proyecto tiene sus tareas. Asígnale los teams
                            que trabajarán en él.
                        </p>
                    </div>
                    <div
                        class="grid items-start gap-6 md:grid-cols-2 md:items-stretch"
                    >
                        <Form
                            :key="editingProject?.id ?? 'nuevo'"
                            v-bind="
                                editingProject
                                    ? ProjectController.update.form(
                                          editingProject.id,
                                      )
                                    : ProjectController.store.form()
                            "
                            class="flex flex-col gap-4"
                            reset-on-success
                            v-slot="{ errors, processing }"
                            @success="stopEditingProject"
                        >
                            <div class="grid gap-2">
                                <Label>Logo del proyecto (opcional)</Label>
                                <ImageCropField
                                    :key="`project-${editingProject?.id ?? 'nuevo'}-${projects.length}`"
                                    name="avatar"
                                    shape="square"
                                    :icon="FolderKanban"
                                    :current="editingProject?.avatar ?? null"
                                    :fallback="editingProject?.name ?? ''"
                                />
                                <InputError :message="errors.avatar" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="project_name"
                                    >Nombre del proyecto</Label
                                >
                                <Input
                                    id="project_name"
                                    name="name"
                                    :default-value="editingProject?.name"
                                    required
                                />
                                <InputError :message="errors.name" />
                            </div>
                            <div class="grid gap-2">
                                <Label>Teams</Label>
                                <p class="text-xs text-muted-foreground">
                                    Elige los equipos que trabajarán en este
                                    proyecto.
                                </p>
                                <MultiSelect
                                    v-model="projectTeams"
                                    name="teams"
                                    :options="teamOptions"
                                    avatar-kind="team"
                                    placeholder="Elegir teams"
                                />
                                <InputError
                                    :message="errors.teams ?? errors['teams.0']"
                                />
                            </div>
                            <div class="flex gap-2">
                                <Button
                                    type="submit"
                                    class="flex-1"
                                    :disabled="processing"
                                    >{{
                                        editingProject
                                            ? 'Guardar cambios'
                                            : 'Crear proyecto'
                                    }}</Button
                                >
                                <Button
                                    v-if="editingProject"
                                    type="button"
                                    variant="outline"
                                    @click="stopEditingProject"
                                    >Cancelar</Button
                                >
                            </div>
                        </Form>
                        <div
                            class="relative grid content-start gap-2 border-t pt-6 md:border-t-0 md:border-l md:pt-0 md:pl-6"
                        >
                            <h3 class="truncate text-sm font-medium">
                                Proyectos creados ({{ projects.length }})
                            </h3>
                            <!-- Alto fijo: si la lista se pasa, scroll dentro del cuadro. -->
                            <div
                                class="h-48 overflow-y-auto md:absolute md:top-7 md:right-0 md:bottom-0 md:left-6 md:h-auto"
                            >
                                <ul v-if="projects.length" class="divide-y">
                                    <li
                                        v-for="project in projects"
                                        :key="project.id"
                                        class="flex items-center gap-2 py-3 text-sm"
                                        :class="{
                                            'bg-muted/50':
                                                editingProject?.id ===
                                                project.id,
                                        }"
                                    >
                                        <EntityName
                                            kind="project"
                                            :name="project.name"
                                            :avatar="project.avatar"
                                            class="flex-1"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="`Editar ${project.name}`"
                                            @click="editProject(project)"
                                        >
                                            <Pencil />
                                        </Button>
                                        <ConfirmDelete
                                            :action="
                                                ProjectController.destroy(
                                                    project.id,
                                                )
                                            "
                                            title="¿Quitar este proyecto?"
                                            confirm-text="Quitar"
                                            @deleted="
                                                onProjectDeleted(project.id)
                                            "
                                        >
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Quitar"
                                            >
                                                <Trash2 />
                                            </Button>
                                        </ConfirmDelete>
                                    </li>
                                </ul>
                                <p v-else class="text-sm text-muted-foreground">
                                    Aún no hay proyectos.
                                </p>
                            </div>
                        </div>
                    </div>
                </template>
            </section>

            <!-- Falta el mínimo del paso (o, al terminar, de cualquier paso): aviso y botón apagado. -->
            <p
                v-if="hasNav && missing"
                class="text-right text-sm text-muted-foreground"
            >
                {{ missing }}
            </p>
            <InputError
                v-if="hasNav"
                class="text-right"
                :message="page.props.errors.step"
            />
            <div v-if="hasNav" class="flex justify-between">
                <Button variant="outline" as-child>
                    <Link
                        :href="
                            OnboardingController.show({
                                query: { step: step - 1 },
                            })
                        "
                        >Atrás</Link
                    >
                </Button>
                <Form
                    v-if="isLast()"
                    v-bind="OnboardingController.finish.form()"
                    v-slot="{ processing }"
                >
                    <Button type="submit" :disabled="processing || !!missing"
                        >Terminar</Button
                    >
                </Form>
                <Form
                    v-else
                    v-bind="OnboardingController.next.form()"
                    v-slot="{ processing }"
                >
                    <input type="hidden" name="step" :value="step" />
                    <Button type="submit" :disabled="processing || !!missing"
                        >Siguiente</Button
                    >
                </Form>
            </div>
        </main>
    </div>
</template>
