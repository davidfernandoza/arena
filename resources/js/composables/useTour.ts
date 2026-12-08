import { ref } from 'vue';

/**
 * Recorrido guiado del sistema (tutorial paso a paso).
 *
 * Estado compartido entre el modal de bienvenida (lo inicia), el menú de la persona
 * ("Ver recorrido") y AppTour.vue (lo muestra). Los pasos apuntan a elementos con
 * data-tour="<id>"; si un elemento no existe (sin permiso para ese módulo) el paso se salta.
 */
export type TourStep = {
    /** data-tour del elemento a resaltar; sin target = tarjeta centrada. */
    target?: string;
    title: string;
    text: string;
};

export const tourSteps: TourStep[] = [
    {
        title: 'Recorrido por Arena',
        text: 'Te mostramos en pocos pasos dónde está cada cosa. Puedes salir cuando quieras con "Saltar" o la tecla Esc.',
    },
    {
        target: 'Inicio',
        title: 'Inicio',
        text: 'Tu resumen del día: tareas abiertas, vencidas, próximas a vencer y sin fecha de cierre.',
    },
    {
        target: 'Proyectos',
        title: 'Proyectos',
        text: 'Aquí están tus proyectos. Dentro de cada uno manejas las tareas en lista o tablero, con subtareas, comentarios y archivos. La flecha muestra los proyectos más trabajados.',
    },
    {
        target: 'Documentos',
        title: 'Documentos',
        text: 'Los archivos de la empresa organizados en carpetas y subcarpetas.',
    },
    {
        target: 'Formularios',
        title: 'Formularios',
        text: 'Crea formularios y compártelos con un enlace para recoger información.',
    },
    {
        target: 'Mi empresa',
        title: 'Mi empresa',
        text: 'Datos y logo de tu empresa.',
    },
    {
        target: 'Teams',
        title: 'Teams',
        text: 'Agrupa a las personas por equipos para darles acceso a los proyectos.',
    },
    {
        target: 'Usuarios',
        title: 'Usuarios',
        text: 'Invita personas, cambia su rol y sus teams.',
    },
    {
        target: 'Actividad',
        title: 'Actividad',
        text: 'Quién cambió qué y cuándo.',
    },
    {
        target: 'Roles',
        title: 'Roles',
        text: 'Qué puede hacer cada rol en el sistema.',
    },
    {
        target: 'Empresas',
        title: 'Empresas',
        text: 'Las empresas que usan la plataforma.',
    },
    {
        target: 'Notificaciones',
        title: 'Notificaciones',
        text: 'Avisos de tareas asignadas, menciones y comentarios. El número indica los que no has leído.',
    },
    {
        target: 'Perfil',
        title: 'Tu cuenta',
        text: 'Tu perfil, contraseña y apariencia. Desde aquí también puedes repetir este recorrido con "Ver recorrido".',
    },
    {
        title: '¡Listo!',
        text: 'Ya conoces lo principal. Empieza por un proyecto y crea tu primera tarea.',
    },
];

const active = ref(false);

export function useTour() {
    return {
        active,
        start: (): void => {
            active.value = true;
        },
        stop: (): void => {
            active.value = false;
        },
    };
}
