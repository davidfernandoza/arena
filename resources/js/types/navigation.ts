import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Permiso requerido para mostrar el item (ej. "teams.view"). */
    permission?: string;
    /** Solo para roles de compañía (cliente): se oculta a usuarios de plataforma. */
    companyOnly?: boolean;
    /** Submenú desplegable (ej. los proyectos de la persona). */
    children?: NavSubItem[];
};

export type NavSubItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Si viene, se muestra una miniatura (imagen o este ícono por defecto). */
    icon?: LucideIcon;
    /** URL de la imagen de la miniatura (ej. avatar del proyecto). */
    avatar?: string | null;
};
