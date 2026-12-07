<script setup lang="ts">
/**
 * Campo de imagen con recorte (bloque V): foto de perfil o logo de empresa.
 * La persona elige una imagen, la recorta en un cuadrado (con zoom) y el navegador
 * manda solo el cuadrado ya achicado (imageRules.size px, PNG) dentro del <Form>
 * de Inertia, por el input oculto con "name". "Quitar" envía remove_{name}=1.
 * El servidor vuelve a validar todo (tipo real, extensión, tamaño, medidas).
 */
import { usePage } from '@inertiajs/vue3';
import {
    Building2,
    ImageUp,
    Trash2,
    UserRound,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import Cropper from 'cropperjs';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        /** Nombre del campo que recibe el servidor (avatar o logo). */
        name: string;
        /** Imagen actual (URL) o null. */
        current?: string | null;
        /** Nombre de la persona o empresa (texto accesible del avatar por defecto). */
        fallback?: string;
        /** Circular (foto de perfil) o cuadrada con bordes redondeados (logo). */
        shape?: 'circle' | 'square';
        /** Ícono por defecto sin imagen (si no se pasa: persona en círculo, empresa en cuadrado). */
        icon?: LucideIcon;
    }>(),
    { current: null, fallback: '', shape: 'circle', icon: undefined },
);

const size = usePage().props.imageRules?.size ?? 512;

const picker = ref<HTMLInputElement | null>(null);
const output = ref<HTMLInputElement | null>(null);
const preview = ref<string | null>(null);
const removed = ref(false);
const dialogOpen = ref(false);
const sourceUrl = ref<string | null>(null);
const working = ref(false);
let cropper: Cropper | null = null;

const shown = computed(() =>
    removed.value ? null : (preview.value ?? props.current),
);
const rounded = computed(() =>
    props.shape === 'circle' ? 'rounded-full' : 'rounded-lg',
);

// Plantilla de cropperjs: selección cuadrada fija (aspect-ratio 1) y la imagen se
// mueve y hace zoom (rueda del mouse, pellizco o botones).
const template =
    '<cropper-canvas background style="height: 20rem">' +
    '<cropper-image rotatable scalable translatable></cropper-image>' +
    '<cropper-shade hidden></cropper-shade>' +
    '<cropper-handle action="move" plain></cropper-handle>' +
    '<cropper-selection aspect-ratio="1" initial-coverage="0.8" movable resizable outlined>' +
    '<cropper-grid role="grid" bordered covered></cropper-grid>' +
    '<cropper-handle action="move" theme-color="rgba(255, 255, 255, 0.35)"></cropper-handle>' +
    '<cropper-handle action="ne-resize"></cropper-handle>' +
    '<cropper-handle action="nw-resize"></cropper-handle>' +
    '<cropper-handle action="se-resize"></cropper-handle>' +
    '<cropper-handle action="sw-resize"></cropper-handle>' +
    '</cropper-selection>' +
    '</cropper-canvas>';

/** Abre el recortador con la imagen elegida. */
function onPick(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file || !file.type.startsWith('image/')) {
        return;
    }

    revokeSource();
    sourceUrl.value = URL.createObjectURL(file);
    dialogOpen.value = true;
}

/** Monta cropperjs cuando el contenedor del diálogo aparece en pantalla. */
function mountCropper(element: unknown): void {
    if (!(element instanceof HTMLElement) || !sourceUrl.value || cropper) {
        return;
    }

    const image = new Image();
    image.src = sourceUrl.value;
    image.alt = 'Imagen a recortar';
    cropper = new Cropper(image, { container: element, template });
}

function zoom(step: number): void {
    cropper?.getCropperImage()?.$zoom(step);
}

/** Recorta, achica al tamaño final y pone el archivo en el input del formulario. */
async function confirm(): Promise<void> {
    const selection = cropper?.getCropperSelection();

    if (!selection || !output.value) {
        return;
    }

    working.value = true;

    try {
        const canvas = await selection.$toCanvas({ width: size, height: size });
        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/png'),
        );

        if (!blob) {
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(
            new File([blob], `${props.name}.png`, { type: 'image/png' }),
        );
        output.value.files = transfer.files;

        if (preview.value) {
            URL.revokeObjectURL(preview.value);
        }

        preview.value = URL.createObjectURL(blob);
        removed.value = false;
        dialogOpen.value = false;
    } finally {
        working.value = false;
    }
}

/** Quita la imagen: la nueva elegida y/o la actual (al guardar). */
function remove(): void {
    if (output.value) {
        output.value.value = '';
    }

    preview.value = null;
    removed.value = props.current !== null;
}

function onDialogChange(open: boolean): void {
    dialogOpen.value = open;

    if (!open) {
        cropper?.destroy();
        cropper = null;

        if (picker.value) {
            picker.value.value = '';
        }
    }
}

function revokeSource(): void {
    if (sourceUrl.value) {
        URL.revokeObjectURL(sourceUrl.value);
        sourceUrl.value = null;
    }
}

onBeforeUnmount(() => {
    cropper?.destroy();
    revokeSource();

    if (preview.value) {
        URL.revokeObjectURL(preview.value);
    }
});
</script>

<template>
    <div class="flex items-center gap-4">
        <div
            :class="[
                rounded,
                'flex size-16 shrink-0 items-center justify-center overflow-hidden border bg-secondary text-sm font-medium',
            ]"
        >
            <img
                v-if="shown"
                :src="shown"
                alt="Imagen actual"
                class="size-full object-cover"
            />
            <!-- Sin imagen: avatar por defecto (persona o empresa, según la forma). -->
            <component
                :is="icon ?? (shape === 'circle' ? UserRound : Building2)"
                v-else
                class="size-1/2 text-brand-500 dark:text-brand-300"
                :aria-label="fallback || 'Sin imagen'"
            />
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="picker?.click()"
            >
                <ImageUp /> {{ shown ? 'Cambiar' : 'Subir imagen' }}
            </Button>
            <Button
                v-if="shown"
                type="button"
                variant="ghost"
                size="sm"
                @click="remove"
            >
                <Trash2 /> Quitar
            </Button>
        </div>

        <input
            ref="picker"
            type="file"
            accept="image/png,image/jpeg,image/webp"
            class="hidden"
            @change="onPick"
        />
        <input ref="output" type="file" :name="name" class="hidden" />
        <input
            v-if="removed"
            type="hidden"
            :name="`remove_${name}`"
            value="1"
        />
    </div>

    <Dialog :open="dialogOpen" @update:open="onDialogChange">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Recortar imagen</DialogTitle>
                <DialogDescription>
                    Mueve el cuadro y usa el zoom para elegir qué parte se ve.
                </DialogDescription>
            </DialogHeader>

            <div :ref="mountCropper" class="overflow-hidden rounded-md" />

            <DialogFooter class="gap-2 sm:justify-between">
                <div class="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Alejar"
                        @click="zoom(-0.1)"
                    >
                        <ZoomOut />
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Acercar"
                        @click="zoom(0.1)"
                    >
                        <ZoomIn />
                    </Button>
                </div>
                <Button type="button" :disabled="working" @click="confirm">
                    Usar imagen
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
