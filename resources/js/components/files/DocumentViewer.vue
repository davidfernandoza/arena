<script setup lang="ts">
/**
 * Visor de archivos en línea (bloque W), en una ventana grande. El archivo siempre se
 * pide por la ruta protegida files.show (nunca URL pública).
 * - PDF e imágenes: el navegador.
 * - TXT, JSON (formateado) y CSV (tabla simple): texto plano.
 * - Markdown: markdown-it con html:false (no deja pasar HTML crudo ni enlaces javascript:).
 * - Word .docx: docx-preview. Excel .xlsx: SheetJS (CDN oficial), solo lectura.
 * Con tope de tamaño (fileRules.preview_max_kb): si es más grande, solo descargar.
 * Las librerías pesadas se descargan solo cuando se abre un archivo de ese tipo.
 */
import { usePage } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { FileRow } from '@/types';

type Kind =
    | 'image'
    | 'pdf'
    | 'text'
    | 'json'
    | 'csv'
    | 'markdown'
    | 'docx'
    | 'xlsx'
    | 'none';

const props = defineProps<{ file: FileRow | null }>();
const open = defineModel<boolean>('open', { required: true });

const page = usePage();
const maxBytes = computed(() => page.props.fileRules.preview_max_kb * 1024);
const maxRows = computed(() => page.props.fileRules.preview_max_rows);

const KINDS: Record<string, Kind> = {
    png: 'image',
    jpg: 'image',
    jpeg: 'image',
    gif: 'image',
    webp: 'image',
    pdf: 'pdf',
    txt: 'text',
    json: 'json',
    csv: 'csv',
    md: 'markdown',
    docx: 'docx',
    xlsx: 'xlsx',
};

const kind = computed<Kind>(
    () => KINDS[props.file?.extension.toLowerCase() ?? ''] ?? 'none',
);

const loading = ref(false);
const error = ref<string | null>(null);
const text = ref('');
const markdownHtml = ref('');
const rows = ref<string[][]>([]);
const sheets = ref<{ name: string; rows: string[][] }[]>([]);
const activeSheet = ref(0);
const docxContainer = useTemplateRef<HTMLDivElement>('docxContainer');
let loadId = 0;

function reset(): void {
    error.value = null;
    text.value = '';
    markdownHtml.value = '';
    rows.value = [];
    sheets.value = [];
    activeSheet.value = 0;
    docxContainer.value?.replaceChildren();
}

/** Lee el tamaño con HEAD (sin bajar el archivo) para respetar el tope. */
async function tooBig(url: string): Promise<boolean> {
    const head = await fetch(url, {
        method: 'HEAD',
        credentials: 'same-origin',
    });

    if (!head.ok) {
        throw new Error(String(head.status));
    }

    return Number(head.headers.get('content-length') ?? 0) > maxBytes.value;
}

/** CSV simple (comillas dobles y comas), sin librerías. */
function parseCsv(source: string, limit: number): string[][] {
    const result: string[][] = [];
    let row: string[] = [];
    let cell = '';
    let quoted = false;

    for (let i = 0; i < source.length && result.length < limit; i++) {
        const char = source[i];

        if (quoted) {
            if (char === '"' && source[i + 1] === '"') {
                cell += '"';
                i++;
            } else if (char === '"') {
                quoted = false;
            } else {
                cell += char;
            }
        } else if (char === '"') {
            quoted = true;
        } else if (char === ',' || char === ';') {
            row.push(cell);
            cell = '';
        } else if (char === '\n' || char === '\r') {
            if (char === '\r' && source[i + 1] === '\n') {
                i++;
            }

            row.push(cell);
            result.push(row);
            row = [];
            cell = '';
        } else {
            cell += char;
        }
    }

    if ((cell !== '' || row.length) && result.length < limit) {
        row.push(cell);
        result.push(row);
    }

    return result;
}

/** Quita de lo que dibuja docx-preview los enlaces que no sean http(s) o mailto. */
function removeUnsafeLinks(container: HTMLElement): void {
    container.querySelectorAll('a[href]').forEach((link) => {
        const href = link.getAttribute('href') ?? '';

        if (!/^(https?:|mailto:|#)/i.test(href)) {
            link.removeAttribute('href');
        } else if (!href.startsWith('#')) {
            link.setAttribute('target', '_blank');
            link.setAttribute('rel', 'noopener noreferrer nofollow');
        }
    });
}

async function load(): Promise<void> {
    const file = props.file;
    const id = ++loadId;
    reset();

    if (!open.value || !file || ['image', 'pdf', 'none'].includes(kind.value)) {
        return;
    }

    loading.value = true;

    try {
        if (await tooBig(file.url)) {
            error.value =
                'El archivo es muy grande para verlo aquí. Descárgalo para abrirlo.';

            return;
        }

        const response = await fetch(file.url, { credentials: 'same-origin' });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        const blob = await response.blob();

        if (id !== loadId) {
            return;
        }

        if (blob.size > maxBytes.value) {
            error.value =
                'El archivo es muy grande para verlo aquí. Descárgalo para abrirlo.';

            return;
        }

        if (kind.value === 'text') {
            text.value = await blob.text();
        } else if (kind.value === 'json') {
            const raw = await blob.text();

            try {
                text.value = JSON.stringify(JSON.parse(raw), null, 2);
            } catch {
                text.value = raw;
            }
        } else if (kind.value === 'csv') {
            rows.value = parseCsv(await blob.text(), maxRows.value);
        } else if (kind.value === 'markdown') {
            const { default: MarkdownIt } = await import('markdown-it');
            markdownHtml.value = new MarkdownIt({
                html: false,
                linkify: true,
            }).render(await blob.text());
        } else if (kind.value === 'docx') {
            const { renderAsync } = await import('docx-preview');
            await nextTick();

            if (id === loadId && docxContainer.value) {
                await renderAsync(blob, docxContainer.value, undefined, {
                    inWrapper: true,
                    ignoreLastRenderedPageBreak: true,
                });
                removeUnsafeLinks(docxContainer.value);
            }
        } else if (kind.value === 'xlsx') {
            const XLSX = await import('xlsx');
            const workbook = XLSX.read(await blob.arrayBuffer(), {
                type: 'array',
                sheetRows: maxRows.value,
                cellFormula: false,
                cellHTML: false,
            });

            sheets.value = workbook.SheetNames.map((name) => ({
                name,
                rows: XLSX.utils.sheet_to_json<string[]>(
                    workbook.Sheets[name]!,
                    { header: 1, raw: false, defval: '' },
                ),
            }));
        }
    } catch {
        if (id === loadId) {
            error.value =
                'No se pudo mostrar el archivo. Puedes descargarlo para abrirlo.';
        }
    } finally {
        if (id === loadId) {
            loading.value = false;
        }
    }
}

watch(
    () => [open.value, props.file?.id],
    () => void load(),
    { immediate: true },
);

const currentRows = computed(() =>
    kind.value === 'xlsx'
        ? (sheets.value[activeSheet.value]?.rows ?? [])
        : rows.value,
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex h-[90svh] flex-col gap-3 overflow-hidden sm:max-w-5xl"
        >
            <DialogHeader class="pr-8">
                <DialogTitle class="truncate">{{ file?.name }}</DialogTitle>
                <DialogDescription class="flex items-center gap-3">
                    <span class="uppercase">{{ file?.extension }}</span>
                    <a
                        v-if="file"
                        :href="file.url"
                        :download="file.name"
                        class="inline-flex items-center gap-1 text-foreground hover:underline"
                    >
                        <Download class="size-3.5" /> Descargar
                    </a>
                </DialogDescription>
            </DialogHeader>

            <div
                class="min-h-0 flex-1 overflow-auto rounded-md border bg-muted/30"
            >
                <p
                    v-if="loading"
                    class="p-6 text-center text-sm text-muted-foreground"
                >
                    Cargando vista previa...
                </p>
                <div
                    v-else-if="error"
                    class="flex flex-col items-center gap-3 p-10 text-center text-sm text-muted-foreground"
                >
                    {{ error }}
                </div>

                <template v-if="file && !error">
                    <img
                        v-if="kind === 'image'"
                        :src="file.url"
                        :alt="file.name"
                        class="mx-auto max-h-full object-contain"
                    />
                    <iframe
                        v-else-if="kind === 'pdf'"
                        :src="file.url"
                        :title="file.name"
                        class="size-full bg-white"
                    />
                    <pre
                        v-else-if="kind === 'text' || kind === 'json'"
                        class="p-4 font-mono text-xs whitespace-pre-wrap"
                        >{{ text }}</pre>
                    <!-- eslint-disable-next-line vue/no-v-html -- markdown-it con html:false escapa el HTML y bloquea javascript:. -->
                    <div
                        v-else-if="kind === 'markdown'"
                        class="rich-text bg-background p-6"
                        v-html="markdownHtml"
                    />
                    <div
                        v-show="kind === 'docx'"
                        ref="docxContainer"
                        class="bg-white text-black"
                    />
                    <div
                        v-if="(kind === 'csv' || kind === 'xlsx') && !loading"
                        class="flex flex-col"
                    >
                        <nav
                            v-if="sheets.length > 1"
                            class="flex gap-1 border-b bg-background p-1"
                            aria-label="Hojas"
                        >
                            <Button
                                v-for="(sheet, index) in sheets"
                                :key="sheet.name"
                                size="sm"
                                :variant="
                                    index === activeSheet
                                        ? 'secondary'
                                        : 'ghost'
                                "
                                @click="activeSheet = index"
                                >{{ sheet.name }}</Button
                            >
                        </nav>
                        <table class="w-max min-w-full bg-background text-xs">
                            <tbody class="divide-y">
                                <tr
                                    v-for="(row, rowIndex) in currentRows"
                                    :key="rowIndex"
                                >
                                    <td
                                        v-for="(cell, cellIndex) in row"
                                        :key="cellIndex"
                                        class="border-r px-2 py-1 whitespace-nowrap"
                                    >
                                        {{ cell }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p
                            v-if="currentRows.length >= maxRows"
                            class="p-2 text-xs text-muted-foreground"
                        >
                            Se muestran las primeras {{ maxRows }} filas.
                            Descarga el archivo para verlo completo.
                        </p>
                    </div>
                    <p
                        v-if="kind === 'none'"
                        class="p-10 text-center text-sm text-muted-foreground"
                    >
                        Este tipo de archivo no tiene vista previa. Descárgalo
                        para abrirlo.
                    </p>
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>
