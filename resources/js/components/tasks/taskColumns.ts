import type { TaskColumn } from '@/types';

/** Nombre visible de cada columna de la lista de tareas (bloque 0.3). */
export const taskColumnLabels: Record<TaskColumn, string> = {
    name: 'Título',
    status: 'Estado',
    priority: 'Prioridad',
    // Responsable primero y después los vinculados (solo avatares).
    responsible: 'Personas',
    start_date: 'Inicio',
    end_date: 'Entrega',
    sprint: 'Sprint',
    hours: 'Tiempo (horas)',
    teams: 'Teams',
    dependencies: 'Depende de',
    creator: 'Creador',
};
