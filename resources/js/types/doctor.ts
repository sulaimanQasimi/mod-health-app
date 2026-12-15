export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface DoctorListItem {
    id: number;
    name: string;
    qualification: string | null;
    contact_number: string | null;
    department_name: string | null;
    branch_name: string | null;
    specialization: string | null;
    gender: string | null;
    opd_fee: number | string | null;
    active_status: boolean;
    is_dentist: boolean;
    is_nephrologist: boolean;
    is_eye_doctor: boolean;
}

export interface PaginatedDoctors {
    data: DoctorListItem[];
    links: PaginationLink[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
}

export interface DoctorIndexStats {
    active: number;
    inactive: number;
    total: number;
    dentists: number;
    eye_doctors: number;
}

export interface DoctorIndexFilters {
    search: string;
    department_id: string;
    branch_id: string;
    gender: string;
    active_status: string;
    join_date_from: string;
    join_date_to: string;
    per_page: string;
}

export interface DoctorIndexFilterOptions {
    departments: Array<{ id: number; name: string }>;
    branches: Array<{ id: number; name: string }>;
}

export interface DoctorIndexPermissions {
    create: boolean;
    edit: boolean;
    delete: boolean;
    toggleStatus: boolean;
}

export interface DoctorIndexUrls {
    index: string;
    create: string;
    show: string;
    edit: string;
    destroy: string;
    updateStatus: string;
}

export interface DoctorUserOption {
    id: number;
    name: string;
    last_name: string | null;
    email: string;
}

export interface DoctorOperationFeeLine {
    operation_type_id: string;
    fee: string;
}

export interface DoctorFormData {
    departments: Array<{ id: number; name: string }>;
    doctorUsers: DoctorUserOption[];
    genders: Array<{ value: string; label_key: string }>;
    operationTypes: Array<{ id: number; name: string; department_id?: number | null }>;
}

export interface DoctorFormValues {
    id: number;
    name: string;
    father_name: string;
    gender: string;
    contact_number: string;
    address: string;
    specialization: string;
    qualification: string;
    room_no: string;
    opd_fee: string;
    operation_fees?: DoctorOperationFeeLine[];
    join_date: string;
    department_id: string;
    user_id: string;
    active_status: boolean;
    is_dentist: boolean;
    is_nephrologist: boolean;
    is_eye_doctor: boolean;
}

export interface DoctorFormUrls {
    index: string;
    store: string;
    update: string;
    back: string;
}

export interface DoctorLinkedUser {
    id: number;
    name: string;
    email: string;
    roles: Array<{ id: number; name: string }>;
    permissions: Array<{ id: number; name: string }>;
}

export interface DoctorFeeRow {
    operation_type: string;
    operation_type_name: string;
    fee: number | string;
}

export interface DoctorDetail {
    id: number;
    name: string;
    father_name: string | null;
    gender: string | null;
    contact_number: string | null;
    address: string | null;
    specialization: string | null;
    qualification: string | null;
    room_no: string | null;
    opd_fee: number | string | null;
    fees: DoctorFeeRow[];
    join_date: string | null;
    active_status: boolean;
    is_dentist: boolean;
    is_nephrologist: boolean;
    is_eye_doctor: boolean;
    department_name: string | null;
    branch_name: string | null;
    linked_user: DoctorLinkedUser | null;
}

export interface DoctorShowPermissions {
    edit: boolean;
    delete: boolean;
}

export interface DoctorShowUrls {
    index: string;
    edit: string;
    destroy: string;
}