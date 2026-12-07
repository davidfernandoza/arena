export type Company = {
    id: number;
    name: string;
    /** URL del logo (bloque V) o null. */
    logo?: string | null;
};

export type User = {
    id: number;
    id_company: number;
    full_name: string;
    email: string;
    avatar?: string | null;
    email_verified_at: string | null;
    document_type?: string | null;
    document_number?: string | null;
    /** true = contraseña igual al documento: se abre el modal obligatorio. */
    must_change_password?: boolean;
    two_factor_enabled?: boolean;
    /** Nombres de sus roles (ej. administrador). */
    roles?: string[];
    company?: Company;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    permissions: string[];
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
