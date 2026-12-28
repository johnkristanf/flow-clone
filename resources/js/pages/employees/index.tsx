import { Head, router } from '@inertiajs/react';
import {
    Building2,
    CalendarClock,
    MoreHorizontal,
    Pencil,
    Plus,
    Search,
    Trash2,
    UserCheck,
    Users,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import EmployeeFormDialog from '@/components/employees/employee-form-dialog';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    destroy as destroyEmployee,
    index as employeesPage,
} from '@/routes/employees';
import type { Employee } from '@/types';

type Filters = {
    search: string;
    department: string;
    status: string;
};

type Stats = {
    total: number;
    active: number;
    onLeave: number;
    departments: number;
};

type Props = {
    employees: Employee[];
    departments: string[];
    employmentTypes: string[];
    statuses: string[];
    filters: Filters;
    stats: Stats;
};

const employmentTypeLabels: Record<string, string> = {
    'full-time': 'Full-time',
    'part-time': 'Part-time',
    contract: 'Contract',
    intern: 'Intern',
};

const statusLabels: Record<string, string> = {
    active: 'Active',
    on_leave: 'On Leave',
    inactive: 'Inactive',
};

const statusClasses: Record<string, string> = {
    active: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-300',
    on_leave:
        'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/60 dark:bg-amber-950/50 dark:text-amber-300',
    inactive:
        'border-neutral-200 bg-neutral-100 text-neutral-600 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400',
};

function getInitials(name: string): string {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

function formatDate(date: string | null): string {
    if (!date) {
        return '—';
    }

    const parsed = new Date(`${date}T00:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return date;
    }

    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(parsed);
}

export default function EmployeesIndex({
    employees,
    departments,
    employmentTypes,
    statuses,
    filters,
    stats,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [department, setDepartment] = useState(filters.department || 'all');
    const [status, setStatus] = useState(filters.status || 'all');
    const [formOpen, setFormOpen] = useState(false);
    const [editingEmployee, setEditingEmployee] = useState<Employee | null>(
        null,
    );
    const [deletingEmployee, setDeletingEmployee] = useState<Employee | null>(
        null,
    );
    const [deleting, setDeleting] = useState(false);
    const didMount = useRef(false);

    useEffect(() => {
        if (!didMount.current) {
            didMount.current = true;

            return;
        }

        const timeout = setTimeout(() => {
            router.get(
                employeesPage.url(),
                {
                    search: search || undefined,
                    department: department === 'all' ? undefined : department,
                    status: status === 'all' ? undefined : status,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['employees', 'filters', 'stats'],
                },
            );
        }, 250);

        return () => clearTimeout(timeout);
    }, [search, department, status]);

    const hasActiveFilters =
        search.trim() !== '' || department !== 'all' || status !== 'all';

    const clearFilters = () => {
        setSearch('');
        setDepartment('all');
        setStatus('all');
    };

    const openCreateDialog = () => {
        setEditingEmployee(null);
        setFormOpen(true);
    };

    const openEditDialog = (employee: Employee) => {
        setEditingEmployee(employee);
        setFormOpen(true);
    };

    const confirmDelete = () => {
        if (!deletingEmployee) {
            return;
        }

        setDeleting(true);

        router.delete(destroyEmployee(deletingEmployee.id).url, {
            preserveScroll: true,
            onFinish: () => {
                setDeleting(false);
                setDeletingEmployee(null);
            },
        });
    };

    return (
        <>
            <Head title="Employees" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Employees
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Manage your team members and their information.
                        </p>
                    </div>

                    <Button onClick={openCreateDialog}>
                        <Plus />
                        Add Employee
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Card className="py-4">
                        <CardContent className="flex items-center gap-4 px-4">
                            <div className="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-300">
                                <Users className="size-5" />
                            </div>
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Total Employees
                                </p>
                                <p className="text-2xl font-semibold">
                                    {stats.total}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="py-4">
                        <CardContent className="flex items-center gap-4 px-4">
                            <div className="flex size-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <UserCheck className="size-5" />
                            </div>
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Active
                                </p>
                                <p className="text-2xl font-semibold">
                                    {stats.active}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="py-4">
                        <CardContent className="flex items-center gap-4 px-4">
                            <div className="flex size-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-300">
                                <CalendarClock className="size-5" />
                            </div>
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    On Leave
                                </p>
                                <p className="text-2xl font-semibold">
                                    {stats.onLeave}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="py-4">
                        <CardContent className="flex items-center gap-4 px-4">
                            <div className="flex size-10 items-center justify-center rounded-lg bg-violet-50 text-violet-600 dark:bg-violet-950/50 dark:text-violet-300">
                                <Building2 className="size-5" />
                            </div>
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    Departments
                                </p>
                                <p className="text-2xl font-semibold">
                                    {stats.departments}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <Card className="gap-0 overflow-hidden py-0">
                    <div className="flex flex-col gap-3 border-b p-4 lg:flex-row lg:items-center">
                        <div className="relative w-full lg:max-w-sm">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Search employees..."
                                aria-label="Search employees"
                                className="pl-9"
                            />
                        </div>

                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center lg:ml-auto">
                            <Select
                                value={department}
                                onValueChange={setDepartment}
                            >
                                <SelectTrigger
                                    className="w-full sm:w-[180px]"
                                    aria-label="Filter by department"
                                >
                                    <SelectValue placeholder="Department" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All departments
                                    </SelectItem>
                                    {departments.map((item) => (
                                        <SelectItem key={item} value={item}>
                                            {item}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Select value={status} onValueChange={setStatus}>
                                <SelectTrigger
                                    className="w-full sm:w-[150px]"
                                    aria-label="Filter by status"
                                >
                                    <SelectValue placeholder="Status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All statuses
                                    </SelectItem>
                                    {statuses.map((item) => (
                                        <SelectItem key={item} value={item}>
                                            {statusLabels[item] ?? item}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            {hasActiveFilters && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={clearFilters}
                                >
                                    <X />
                                    Clear
                                </Button>
                            )}
                        </div>
                    </div>

                    {employees.length > 0 ? (
                        <Table>
                            <TableHeader>
                                <TableRow className="bg-muted/40 hover:bg-muted/40">
                                    <TableHead className="px-4">
                                        Employee
                                    </TableHead>
                                    <TableHead>Position</TableHead>
                                    <TableHead>Department</TableHead>
                                    <TableHead>Type</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Hire Date</TableHead>
                                    <TableHead className="w-12 px-4 text-right">
                                        <span className="sr-only">Actions</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {employees.map((employee) => (
                                    <TableRow key={employee.id}>
                                        <TableCell className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                <Avatar className="size-9">
                                                    <AvatarFallback className="bg-neutral-100 text-xs font-medium text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">
                                                        {getInitials(
                                                            employee.name,
                                                        )}
                                                    </AvatarFallback>
                                                </Avatar>
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium">
                                                        {employee.name}
                                                    </p>
                                                    <p className="truncate text-xs text-muted-foreground">
                                                        {employee.email}
                                                    </p>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {employee.position}
                                        </TableCell>
                                        <TableCell>
                                            {employee.department}
                                        </TableCell>
                                        <TableCell>
                                            <span className="text-muted-foreground">
                                                {employmentTypeLabels[
                                                    employee.employment_type
                                                ] ?? employee.employment_type}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant="outline"
                                                className={
                                                    statusClasses[
                                                        employee.status
                                                    ] ?? 'text-muted-foreground'
                                                }
                                            >
                                                {statusLabels[
                                                    employee.status
                                                ] ?? employee.status}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <span className="text-muted-foreground">
                                                {formatDate(employee.hire_date)}
                                            </span>
                                        </TableCell>
                                        <TableCell className="px-4 text-right">
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-8"
                                                    >
                                                        <MoreHorizontal />
                                                        <span className="sr-only">
                                                            Open actions for{' '}
                                                            {employee.name}
                                                        </span>
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuLabel>
                                                        Actions
                                                    </DropdownMenuLabel>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            openEditDialog(
                                                                employee,
                                                            )
                                                        }
                                                    >
                                                        <Pencil />
                                                        Edit
                                                    </DropdownMenuItem>
                                                    <DropdownMenuSeparator />
                                                    <DropdownMenuItem
                                                        variant="destructive"
                                                        onSelect={() =>
                                                            setDeletingEmployee(
                                                                employee,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 />
                                                        Delete
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    ) : (
                        <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
                            <div className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <Users className="size-6" />
                            </div>
                            <h3 className="mt-4 font-semibold">
                                No employees found
                            </h3>
                            <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                                {hasActiveFilters
                                    ? 'Try adjusting your search or filters to find the team member you are looking for.'
                                    : 'Get started by adding your first employee.'}
                            </p>
                            <div className="mt-4">
                                {hasActiveFilters ? (
                                    <Button
                                        variant="outline"
                                        onClick={clearFilters}
                                    >
                                        Clear filters
                                    </Button>
                                ) : (
                                    <Button onClick={openCreateDialog}>
                                        <Plus />
                                        Add Employee
                                    </Button>
                                )}
                            </div>
                        </div>
                    )}

                    <div className="flex items-center justify-between border-t px-4 py-3 text-sm text-muted-foreground">
                        <span>
                            Showing {employees.length} of {stats.total}{' '}
                            {stats.total === 1 ? 'employee' : 'employees'}
                        </span>
                    </div>
                </Card>
            </div>

            {formOpen && (
                <EmployeeFormDialog
                    key={editingEmployee?.id ?? 'new'}
                    open={formOpen}
                    onOpenChange={(open) => {
                        setFormOpen(open);

                        if (!open) {
                            setEditingEmployee(null);
                        }
                    }}
                    employee={editingEmployee}
                    departments={departments}
                    employmentTypes={employmentTypes}
                    statuses={statuses}
                />
            )}

            <Dialog
                open={deletingEmployee !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeletingEmployee(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-[425px]">
                    <DialogHeader>
                        <DialogTitle>Delete employee</DialogTitle>
                        <DialogDescription>
                            Are you sure you want to delete{' '}
                            <span className="font-medium text-foreground">
                                {deletingEmployee?.name}
                            </span>
                            ? This action cannot be undone.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setDeletingEmployee(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deleting}
                            onClick={confirmDelete}
                        >
                            {deleting ? 'Deleting...' : 'Delete'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

EmployeesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Employees',
            href: employeesPage(),
        },
    ],
};
