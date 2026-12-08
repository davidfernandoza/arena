<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Compass, LogOut, Settings } from '@lucide/vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { useTour } from '@/composables/useTour';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();

const tour = useTour();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center gap-2"
                :href="edit()"
                prefetch
            >
                <Settings class="size-4" />
                Configuración
            </Link>
        </DropdownMenuItem>
        <!-- Repite el tutorial de recorrido del sistema. -->
        <DropdownMenuItem class="cursor-pointer" @select="tour.start()">
            <Compass class="size-4" />
            Ver recorrido
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="flex w-full cursor-pointer items-center gap-2"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="size-4" />
            Cerrar sesión
        </Link>
    </DropdownMenuItem>
</template>
