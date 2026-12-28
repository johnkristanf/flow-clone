import type { User } from './auth';

export type EmployeeStatus = 'active' | 'on_leave' | 'inactive';

export type EngagementType = 'direct_hire' | 'agency';

export type EmploymentType = 'full_time' | 'contract' | 'part_time' | 'intern';

export type AttentionKey =
    | 'broken_reporting'
    | 'duplicates'
    | 'retirement'
    | 'regularize'
    | 'incomplete';

export type EmployeeSupervisor = {
    id: number;
    name: string;
    position: string | null;
};

export type EmployeeRow = {
    id: number;
    name: string;
    employee_code: string | null;
    email: string | null;
    phone: string | null;
    department: string | null;
    position: string | null;
    engagement_type: EngagementType;
    employment_type: EmploymentType | null;
    hire_date: string | null;
    birth_date: string | null;
    status: EmployeeStatus;
    supervisor: EmployeeSupervisor | null;
};

export type EmployeeView = 'employees' | 'new-hires';

export type EmployeeSort = 'name' | 'date_hired';

export type SortDirection = 'asc' | 'desc';

export type EmployeeFilters = {
    search: string;
    department: string | null;
    status: EmployeeStatus | null;
    include_inactive: boolean;
    attention: AttentionKey | null;
    view: EmployeeView;
    sort: EmployeeSort;
    direction: SortDirection;
};

export type AttentionCounts = Record<AttentionKey, number>;

export type WorkforceCounts = {
    visible: number;
    active_workforce: number;
    total: number;
};

export type EmployeeFilterOptions = {
    departments: string[];
    statuses: Array<{
        value: EmployeeStatus;
        label: string;
    }>;
};

export type EmployeesPageProps = {
    employees: EmployeeRow[];
    filters: EmployeeFilters;
    attentionCounts: AttentionCounts;
    attentionTotal: number;
    workforceCounts: WorkforceCounts;
    filterOptions: EmployeeFilterOptions;
    auth: {
        user: User;
    };
};
