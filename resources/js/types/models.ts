import type { Company } from './auth';

export type CompanyRow = Company & {
    users_count?: number;
    teams_count?: number;
};

export type TeamRow = {
    id: number;
    name: string;
    id_company: number;
    company?: Company;
    users: { id: number; full_name: string }[];
};

export type UserRow = {
    id: number;
    full_name: string;
    email: string;
    id_company: number;
    company?: Company;
    roles: { id: number; name: string }[];
    teams: { id: number; name: string }[];
    deleted_at: string | null;
};

export type RoleRow = {
    id: number;
    name: string;
    is_system: boolean;
    permissions: string[];
    users_count: number;
};

export type ProjectRow = {
    id: number;
    name: string;
    id_company: number;
    company?: Company;
    teams: { id: number; name: string }[];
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
};

export type AreaRow = {
    id: number;
    name: string;
    description: string | null;
    type: AreaType;
    sprint_days: number | null;
    groups: GroupRow[];
};

export type TaskPriority = 'urgente' | 'alta' | 'normal' | 'baja' | 'borrar';

export type UserRef = { id: number; full_name: string };

export type TaskRow = {
    id: number;
    name: string;
    description: string | null;
    priority: TaskPriority;
    id_status: number;
    start_date: string | null;
    end_date: string | null;
    hours: number | null;
    groups: number[];
    teams: number[];
    dependencies: number[];
    responsibles: UserRef[];
    watchers: UserRef[];
    creator: UserRef | null;
    files?: FileRow[];
    responses?: ResponseRow[];
};

export type TaskFilters = {
    group?: string;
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
    users?: number[];
    fields?: FormFieldRow[];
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
