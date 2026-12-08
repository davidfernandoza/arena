import type { Company } from './auth';
import type { SelectOption } from './pagination';

export type CompanyRow = Company & {
    is_active: boolean;
    onboarded: boolean;
    users_count?: number;
    teams_count?: number;
};

/** Proyecto o team con su miniatura (EntityName). */
export type AvatarRef = { id: number; name: string; avatar: string | null };

export type TeamRow = {
    id: number;
    name: string;
    /** URL del avatar del team o null. */
    avatar: string | null;
    /** Team por defecto de la empresa ("Administrativo"): no se puede borrar. */
    is_default: boolean;
    id_company: number;
    company?: Company;
    users: { id: number; full_name: string }[];
    id_leader: number | null;
};

export type UserRow = {
    id: number;
    full_name: string;
    email: string;
    document_type: string | null;
    document_number: string | null;
    avatar: string | null;
    id_company: number;
    company?: Company;
    roles: { id: number; name: string }[];
    teams: AvatarRef[];
    deleted_at: string | null;
};

export type RoleRow = {
    id: number;
    name: string;
    type: 'company' | 'platform';
    type_label: string;
    is_system: boolean;
    /** Bloque K: null = rol global (plantilla o plataforma). */
    id_company: number | null;
    company_name?: string | null;
    is_global: boolean;
    can_update: boolean;
    can_delete: boolean;
    permissions: string[];
    users_count: number;
};

export type ProjectRow = {
    id: number;
    name: string;
    /** URL del avatar del proyecto o null. */
    avatar: string | null;
    id_company: number;
    company?: Company;
    /** leader: nombre del líder del team (solo en la configuración del proyecto). */
    teams: (AvatarRef & { leader: string | null })[];
    tasks_count?: number;
};

export type StatusRow = {
    id: number;
    name: string;
    color: string;
    is_closed: boolean;
    position: number;
    description: string | null;
    tasks_count?: number;
};

export type AreaType = 'general' | 'sprint' | 'document';

export type GroupRow = {
    id: number;
    id_area: number;
    name: string;
    description: string | null;
    start_date: string | null;
    end_date: string | null;
    sprint_number: number | null;
    out_groups: number[];
    /** Tareas sin cerrar (solo en la pantalla de tareas; bombita de sprints cerrados). */
    open_tasks_count?: number;
};

export type AreaRow = {
    id: number;
    name: string;
    description: string | null;
    type: AreaType;
    sprint_days: number | null;
    /** Grupo de copia por defecto de los sprints nuevos (áreas de sprints). */
    id_copy_group?: number | null;
    groups: GroupRow[];
    /** Áreas de documentos de la empresa (bloque W). */
    id_company?: number | null;
    is_company_wide?: boolean;
    teams?: number[];
    users?: number[];
};

export type TaskPriority = 'urgente' | 'alta' | 'normal' | 'baja' | 'borrar';

/** avatar: URL de la foto de perfil (bloque V); puede faltar en menciones y vistos. */
export type UserRef = { id: number; full_name: string; avatar?: string | null };

/** Tarea padre y subtareas directas (detalle de la tarea, prop taskFamily). */
export type TaskFamily = {
    /** Solo si la tarea abierta es subtarea. */
    parent: { id: number; name: string } | null;
    subtasks: {
        id: number;
        name: string;
        status: { name: string; color: string } | null;
        is_closed: boolean;
        subtasks_count: number;
    }[];
};

export type TaskRow = {
    id: number;
    name: string;
    description: string | null;
    priority: TaskPriority;
    id_status: number;
    /** Tarea padre (subtarea) o null. */
    id_parent: number | null;
    start_date: string | null;
    end_date: string | null;
    hours: number | null;
    groups: number[];
    teams: number[];
    dependencies: number[];
    /** Un solo responsable (bloque 0.2). */
    responsible: UserRef | null;
    watchers: UserRef[];
    creator: UserRef | null;
    files?: FileRow[];
    responses?: ResponseRow[];
};

/** Columnas de la lista de tareas (config arena.task_columns). */
export type TaskColumn =
    | 'name'
    | 'status'
    | 'priority'
    | 'responsible'
    | 'start_date'
    | 'end_date'
    | 'sprint'
    | 'hours'
    | 'teams'
    | 'dependencies'
    | 'creator';

/** Preferencias de la pantalla de tareas (users.preferences). */
export type TaskPreferences = {
    columns: TaskColumn[];
    /** null = por defecto (estados cerrados plegados). */
    collapsed_statuses: number[] | null;
};

export type TaskFilters = {
    group?: string;
    sprint?: string;
    status?: string;
    closed?: 'open' | 'closed';
    priority?: TaskPriority;
    responsible?: string;
    search?: string;
    view?: 'list' | 'board' | 'old';
};

export type FormFieldType =
    | 'boolean'
    | 'text'
    | 'long_text'
    | 'number'
    | 'options'
    | 'date'
    | 'bin'
    | 'model_attribute'
    | 'task_name';

export type FormFieldRow = {
    id: number;
    name: string;
    description: string | null;
    type: FormFieldType;
    type_label: string;
    is_required: boolean;
    position: number;
    id_model_attribute: number | null;
    options: { id: number; name: string }[];
};

export type FormRow = {
    id: number;
    name: string;
    description: string | null;
    type: 'public' | 'closed';
    type_label: string;
    uuid: string;
    public_url: string;
    id_company: number;
    company?: Company;
    id_group: number;
    id_status: number;
    task_name_base: string;
    task_counter: number;
    is_accepting_responses: boolean;
    users?: number[];
    fields?: FormFieldRow[];
};

/** Campo tal como lo ve quien llena el formulario (página pública y vista previa). */
export type FillField = {
    id: number;
    name: string;
    description: string | null;
    type: Exclude<FormFieldType, 'task_name'>;
    is_required: boolean;
    options: SelectOption[];
};

export type ActivityRow = {
    id: number;
    event: 'created' | 'updated' | 'deleted' | 'restored' | 'relation';
    who: string;
    action: string;
    subject: string;
    module: string;
    changes: { field: string; old: unknown; new: unknown }[];
    relation: { name: string; attached: number; detached: number } | null;
    created_at: string | null;
    created_at_diff: string | null;
};

export type ResponseRow = {
    id: number;
    field: string | null;
    value: string;
    files: FileRow[];
};

export type FileRow = {
    id: number;
    name: string;
    extension: string;
    is_image: boolean;
    url: string;
    created_at: string | null;
};

export type DocumentRow = {
    id: number;
    file: FileRow;
    origin: 'task' | 'comment' | 'group';
    origin_label: string;
    task_id: number | null;
    /** null = documento de un área de la empresa (bloque W). */
    project_id: number | null;
    folder_id: number | null;
    created_at: string | null;
};

export type CommentRow = {
    id: number;
    comment: string;
    author: UserRef | null;
    created_at: string;
    created_at_diff: string;
    edited: boolean;
    mentions: UserRef[];
    seen_by: UserRef[];
    can_update: boolean;
    can_delete: boolean;
    files: FileRow[];
    replies?: CommentRow[];
};

export type PermissionGroup = {
    key: string;
    label: string;
    permissions: { name: string; label: string }[];
};

export type InvitationRow = {
    id: number;
    full_name: string;
    email: string;
    id_role?: number;
    id_company?: number;
    role?: string;
    teams?: AvatarRef[];
    company?: string;
    is_expired: boolean;
    expires_at: string;
    expires_at_diff: string;
};

/** Aviso de la campanita / módulo Notificaciones (bloque A). */
export type NotificationRow = {
    id: string;
    event: string | null;
    event_label: string;
    message: string;
    project_id: number | null;
    project_name: string | null;
    task_id: number | null;
    is_read: boolean;
    created_at: string | null;
    created_at_diff: string | null;
};
