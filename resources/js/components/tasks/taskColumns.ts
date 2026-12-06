import type { TaskColumn } from '@/types';

/** Nombre visible de cada columna de la lista de tareas (bloque 0.3). */
export const taskColumnLabels: Record<TaskColumn, string> = {
    name: 'Título',
    status: 'Estado',
    priority: 'Prioridad',
    responsible: 'Responsable',
    watchers: 'Vinculados',
    start_date: 'Inicio',
    end_date: 'Entrega',
    hours: 'Horas',
    groups: 'Grupos',
    teams: 'Teams',
    dependencies: 'Depende de',
    creator: 'Creador',
};
