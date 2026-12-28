export type EmployeeStatus = 'active' | 'on_leave' | 'inactive';

export type EmploymentType = 'full-time' | 'part-time' | 'contract' | 'intern';

export type EngagementType = 'direct-hire' | 'agency';

export type EmployeeSupervisor = {
    id: number;
    name: string;
    position: string;
    status: EmployeeStatus;
};

export type Employee = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    position: string;
    department: string;
    employment_type: EmploymentType;
    engagement_type: EngagementType;
    status: EmployeeStatus;
    employee_code: string | null;
    birth_date: string | null;
    supervisor_id: number | null;
    supervisor: EmployeeSupervisor | null;
    hire_date: string | null;
    created_at: string | null;
};

export type AttentionCounts = {
    total: number;
    brokenReporting: number;
    suspectedDuplicates: number;
    retirement: number;
    regularize: number;
    incompleteData: number;
};

export type WorkforceCounts = {
    active: number;
    total: number;
};

export type SupervisorOption = {
    id: number;
    name: string;
};
