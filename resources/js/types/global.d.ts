import type { Directive } from 'vue';
import type { Auth } from '@/types/auth';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        readonly VITE_SENTRY_DSN?: string;
        readonly VITE_SENTRY_ENVIRONMENT?: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            fileRules: {
                extensions: string[];
                max_kb: number;
                max_per_upload: number;
                /** Visores en línea (bloque W): tope para leer en el navegador. */
                preview_max_kb: number;
                preview_max_rows: number;
            };
            /** Foto de perfil y logo: lado del cuadrado recortado (px). */
            imageRules: { size: number };
            /** Submenú "Proyectos": proyectos que la persona puede ver. */
            navProjects: { id: number; name: string; avatar: string | null }[];
            /** Tipos de documento de identificación (enum DocumentType). */
            documentTypes: { value: string; label: string }[];
            /** Campanita (bloque A): avisos sin leer. */
            unreadNotifications: number;
            sidebarOpen: boolean;
            /** Modal de bienvenida pendiente (una sola vez por persona). */
            showWelcome: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
