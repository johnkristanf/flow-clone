export type EmployeeStatus = 'active' | 'on_leave' | 'inactive';

export type EmploymentType = 'full-time' | 'part-time' | 'contract' | 'intern';

export type Employee = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    position: string;
    department: string;
    employment_type: EmploymentType;
    status: EmployeeStatus;
    hire_date: string | null;
    created_at: string | null;
};
