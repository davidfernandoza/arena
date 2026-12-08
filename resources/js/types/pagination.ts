/**
 * Forma JSON de una colección paginada de API Resources de Laravel
 * (Resource::collection($query->paginate())).
 */
export type Paginated<T> = {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
};

/**
 * Opción genérica para selects y multiselects.
 * company_id permite filtrar opciones por empresa (usuarios de plataforma).
 */
export type SelectOption = {
    value: number;
    label: string;
    company_id?: number | null;
    /** Solo en opciones de teams: nombre del líder del team (o null). */
    leader?: string | null;
    /** Opciones de personas, proyectos o teams: URL de la imagen (o null). */
    avatar?: string | null;
    /** Solo en opciones de teams: nombres completos de los miembros (MemberCount). */
    members?: string[];
};

/**
 * Opción de select con valor texto (ej. enums: tipo de rol, prioridad).
 */
export type StringOption = {
    value: string;
    label: string;
};
