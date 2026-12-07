<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AppWordmark from '@/components/AppWordmark.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';
</script>

<template>
    <Head title="Bienvenido" />

    <div
        class="flex min-h-svh flex-col items-center justify-center bg-background p-6 text-foreground"
    >
        <main class="flex max-w-md flex-col items-center gap-6 text-center">
            <AppLogoMark class="size-14 rounded-xl" />

            <div class="space-y-2">
                <h1 class="text-5xl">
                    <AppWordmark />
                </h1>
                <p class="text-muted-foreground">
                    Gestiona proyectos, tareas y sprints de tu equipo.
                </p>
            </div>

            <Button as-child size="lg">
                <Link v-if="$page.props.auth.user" :href="dashboard()">
                    Ir al inicio
                </Link>
                <Link v-else :href="login()">Iniciar sesión</Link>
            </Button>
            <Link
                v-if="!$page.props.auth.user"
                :href="register()"
                class="text-sm text-muted-foreground underline-offset-4 hover:underline"
            >
                Registra tu empresa
            </Link>
        </main>
    </div>
</template>
