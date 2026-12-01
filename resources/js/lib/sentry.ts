import { router } from '@inertiajs/vue3';
import * as Sentry from '@sentry/vue';
import type { App } from 'vue';

/**
 * Qué hace (simple):
 * - Activa el envío de errores del navegador a Sentry, solo si existe VITE_SENTRY_DSN.
 *   No envía datos personales: el usuario se identifica solo por su id.
 *
 * Paso a paso:
 * - Si no hay DSN, no hace nada (local y pruebas quedan limpios).
 * - Inicia Sentry con el ambiente, sin tracing ni grabación de sesión (decisión P17).
 * - En cada navegación de Inertia actualiza el id del usuario (o lo quita si no hay sesión).
 *
 * Parámetros:
 * - app: aplicación Vue.
 *
 * Retorna:
 * - void.
 *
 * Quién lo usa:
 * - resources/js/app.ts (withApp) al arrancar la app.
 */
export function initializeSentry(app: App): void {
    const dsn = import.meta.env.VITE_SENTRY_DSN;

    if (!dsn) {
        return;
    }

    Sentry.init({
        app,
        dsn: String(dsn),
        environment: String(
            import.meta.env.VITE_SENTRY_ENVIRONMENT || 'production',
        ),
        // Sentry JS v11 no envía datos personales por defecto (IP, cookies, cuerpo).
    });

    router.on('navigate', (event) => {
        const user = (
            event.detail.page.props.auth as
                | { user?: { id: number } }
                | undefined
        )?.user;
        Sentry.setUser(user ? { id: String(user.id) } : null);
    });
}
