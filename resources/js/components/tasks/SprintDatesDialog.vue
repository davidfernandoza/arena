<script setup lang="ts">
/**
 * Modal "la fecha de cierre pasa el fin del sprint": al asignar un sprint a una tarea que
 * ya tiene fecha de cierre posterior, ofrece reacomodar la fecha o quitar las fechas.
 *
 * Lo monta pages/tasks/Index.vue; lo abre useSprintDatesPrompt().ask().
 */
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useSprintDatesPrompt } from '@/composables/useSprintDatesPrompt';

const { pending } = useSprintDatesPrompt();

const open = computed({
    get: () => pending.value !== null,
    set: (value: boolean) => {
        if (!value) {
            pending.value?.answer(null);
        }
    },
});
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>La fecha no cabe en el sprint</DialogTitle>
                <DialogDescription>
                    {{ pending?.message }} En un sprint la fecha de cierre no
                    puede pasar su fin. ¿Qué hacemos?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 sm:justify-between">
                <Button variant="ghost" @click="pending?.answer(null)">
                    Cancelar
                </Button>
                <div class="flex gap-2">
                    <Button variant="outline" @click="pending?.answer('clear')">
                        Quitar fechas
                    </Button>
                    <Button @click="pending?.answer('adjust')">
                        Reacomodar la fecha
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
