<script setup lang="ts">
/**
 * Asistente de empresa nueva (solo para quien la registró):
 * 1) nombre de la empresa, 2) teams, 3) invitar usuarios, 4) proyectos.
 * Los pasos 2 a 4 se pueden dejar vacíos y hacer después desde el menú.
 * Página sin menú lateral: hasta terminar, el sistema siempre trae aquí.
 */
import { Form, Head, Link } from '@inertiajs/vue3';
import { Check, LogOut } from '@lucide/vue';
import { ref } from 'vue';
import OnboardingController from '@/actions/App/Http/Controllers/OnboardingController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import InvitationList from '@/components/invitations/InvitationList.vue';
import InviteForm from '@/components/invitations/InviteForm.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { logout } from '@/routes';
import type { InvitationRow, SelectOption } from '@/types';

const props = defineProps<{
    company: {
        id: number;
        name: string;
        logo: string | null;
        reached_step: number;
    };
    steps: { key: string; label: string }[];
    step: number;
    teams: { id: number; name: string; users_count: number }[];
    invitations: InvitationRow[];
    projects: { id: number; name: string }[];
    roleOptions: SelectOption[];
    teamOptions: SelectOption[];
}>();

const projectTeams = ref<number[]>([]);
const isLast = (): boolean => props.step === props.steps.length;
</script>

<template>
    <Head title="Configura tu empresa" />

    <div class="min-h-svh bg-muted/40">
        <header
            class="flex items-center justify-between border-b bg-background px-4 py-3"
        >
            <div class="flex items-center gap-2 font-medium">
                <AppLogoIcon class="size-6 fill-current" />
                Arena
            </div>
            <Button variant="ghost" size="sm" as-child>
                <Link :href="logout()" as="button">
                    <LogOut /> Cerrar sesión
                </Link>
            </Button>
        </header>

        <main class="mx-auto flex max-w-2xl flex-col gap-6 px-4 py-8">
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
                <!-- Paso 1: empresa -->
                <template v-if="step === 1">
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
                        <Button type="submit" :disabled="processing"
                            >Guardar y seguir</Button
                        >
                    </Form>
                </template>

                <!-- Paso 2: teams -->
                <template v-else-if="step === 2">
                    <div>
                        <h2 class="font-medium">Crea tus teams</h2>
                        <p class="text-sm text-muted-foreground">
                            Grupos de personas que trabajan juntas (ej.
                            Desarrollo, Diseño, Soporte).
                        </p>
                    </div>
                    <Form
                        v-bind="TeamController.store.form()"
                        class="flex items-start gap-2"
                        reset-on-success
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid flex-1 gap-2">
                            <Input
                                name="name"
                                placeholder="Nombre del team"
                                aria-label="Nombre del team"
                                required
                            />
                            <InputError :message="errors.name" />
                        </div>
                        <Button type="submit" :disabled="processing"
                            >Agregar</Button
                        >
                    </Form>
                    <ul v-if="teams.length" class="divide-y rounded-lg border">
                        <li
                            v-for="team in teams"
                            :key="team.id"
                            class="flex justify-between p-3 text-sm"
                        >
                            {{ team.name }}
                            <span class="text-muted-foreground"
                                >{{ team.users_count }} miembros</span
                            >
                        </li>
                    </ul>
                </template>

                <!-- Paso 3: usuarios -->
                <template v-else-if="step === 3">
                    <div>
                        <h2 class="font-medium">Invita a tu equipo</h2>
                        <p class="text-sm text-muted-foreground">
                            A cada persona le llega un correo para crear su
                            contraseña.
                        </p>
                    </div>
                    <InviteForm
                        :role-options="roleOptions"
                        :team-options="teamOptions"
                    />
                    <InvitationList :invitations="invitations" />
                </template>

                <!-- Paso 4: proyectos -->
                <template v-else>
                    <div>
                        <h2 class="font-medium">Crea tus proyectos</h2>
                        <p class="text-sm text-muted-foreground">
                            Cada proyecto tiene sus tareas. Asígnale los teams
                            que trabajarán en él.
                        </p>
                    </div>
                    <Form
                        v-bind="ProjectController.store.form()"
                        class="flex flex-col gap-4"
                        reset-on-success
                        v-slot="{ errors, processing }"
                        @success="projectTeams = []"
                    >
                        <div class="grid gap-2">
                            <Label for="project_name"
                                >Nombre del proyecto</Label
                            >
                            <Input id="project_name" name="name" required />
                            <InputError :message="errors.name" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Teams</Label>
                            <MultiSelect
                                v-model="projectTeams"
                                name="teams"
                                :options="teamOptions"
                                placeholder="Elegir teams"
                            />
                            <InputError
                                :message="errors.teams ?? errors['teams.0']"
                            />
                        </div>
                        <Button type="submit" :disabled="processing"
                            >Crear proyecto</Button
                        >
                    </Form>
                    <ul
                        v-if="projects.length"
                        class="divide-y rounded-lg border"
                    >
                        <li
                            v-for="project in projects"
                            :key="project.id"
                            class="p-3 text-sm"
                        >
                            {{ project.name }}
                        </li>
                    </ul>
                </template>
            </section>

            <div v-if="step > 1" class="flex justify-between">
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
                    <Button type="submit" :disabled="processing"
                        >Terminar</Button
                    >
                </Form>
                <Form
                    v-else
                    v-bind="OnboardingController.next.form()"
                    v-slot="{ processing }"
                >
                    <input type="hidden" name="step" :value="step" />
                    <Button type="submit" :disabled="processing"
                        >Siguiente</Button
                    >
                </Form>
            </div>
        </main>
    </div>
</template>
