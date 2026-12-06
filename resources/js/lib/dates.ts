/**
 * Fechas "para humanos" en español (bloque 0.4): rangos de sprints y días restantes.
 * Las fechas llegan como "YYYY-MM-DD" (sin hora) y se leen en hora local.
 */

const day = new Intl.DateTimeFormat('es', { day: 'numeric' });
const dayMonth = new Intl.DateTimeFormat('es', {
    day: 'numeric',
    month: 'short',
});
const full = new Intl.DateTimeFormat('es', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/** Convierte "2026-12-01" en fecha local (sin correrse un día por zona horaria). */
export function parseDate(value: string | null | undefined): Date | null {
    if (!value) {
        return null;
    }

    const [year, month, date] = value.slice(0, 10).split('-').map(Number);

    return year && month && date ? new Date(year, month - 1, date) : null;
}

const clean = (text: string): string => text.replace(/\./g, '');

/** "1 dic 2026". */
export function formatDate(value: string | null | undefined): string {
    const date = parseDate(value);

    return date ? clean(full.format(date)) : '';
}

/**
 * Rango corto: "1 – 15 dic 2026", "28 nov – 12 dic 2026" o
 * "28 dic 2026 – 11 ene 2027". Si falta una punta, muestra la otra.
 */
export function formatRange(
    start: string | null | undefined,
    end: string | null | undefined,
): string {
    const from = parseDate(start);
    const to = parseDate(end);

    if (!from || !to) {
        return formatDate(start ?? end);
    }

    if (from.getFullYear() !== to.getFullYear()) {
        return `${clean(full.format(from))} – ${clean(full.format(to))}`;
    }

    const head =
        from.getMonth() === to.getMonth()
            ? day.format(from)
            : clean(dayMonth.format(from));

    return `${head} – ${clean(full.format(to))}`;
}

/** Días que faltan hasta la fecha (0 si ya pasó). */
export function daysLeft(end: string | null | undefined): number {
    const to = parseDate(end);

    if (!to) {
        return 0;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return Math.max(0, Math.round((to.getTime() - today.getTime()) / 86400000));
}
