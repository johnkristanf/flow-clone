import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Briefcase,
    Building2,
    Calendar,
    Handshake,
    IdCard,
    Lightbulb,
    List,
    MoreHorizontal,
    Pencil,
    Plus,
    Search,
    Settings,
    SlidersHorizontal,
    Trash2,
    User,
    UserPlus,
    Users,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import EmployeeFormDialog from '@/components/employees/employee-form-dialog';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import {
    destroy as destroyEmployee,
    index as employeesPage,
} from '@/routes/employees';
import type {
    AttentionCounts,
    Employee,
    SupervisorOption,
    WorkforceCounts,
} from '@/types';

type AttentionFilter =
    | 'broken-reporting'
    | 'suspected-duplicates'
    | 'retirement'
    | 'regularize'
    | 'incomplete-data';

type ViewFilter = 'employees' | 'new-hires';

type SortColumn = 'name' | 'hire_date';

type SortDirection = 'asc' | 'desc';

type Filters = {
    search: string;
    department: string;
    status: string;
    includeInactive: boolean;
    attention: AttentionFilter | null;
    view: ViewFilter;
    sort: SortColumn;
    direction: SortDirection;
};

type Props = {
    employees: Employee[];
    departments: string[];
    employmentTypes: string[];
    engagementTypes: string[];
    statuses: string[];
    filters: Filters;
    attention: AttentionCounts;
    workforce: WorkforceCounts;
    supervisorOptions: SupervisorOption[];
};

const employmentTypeLabels: Record<string, string> = {
    'full-time': 'Regular',
    'part-time': 'Part-time',
    contract: 'Contractual',
    intern: 'Intern',
};

const engagementTypeLabels: Record<string, string> = {
    'direct-hire': 'Direct Hire',
    agency: 'Agency',
};

const statusLabels: Record<string, string> = {
    active: 'Active',
    on_leave: 'On Leave',
    inactive: 'Inactive',
};

type AttentionCard = {
    key: AttentionFilter;
    countKey: keyof Omit<AttentionCounts, 'total'>;
    title: string;
    description: string;
};

const attentionCards: AttentionCard[] = [
    {
        key: 'broken-reporting',
        countKey: 'brokenReporting',
        title: 'Broken reporting line',
        description: 'Supervisor missing, self, or inactive.',
    },
    {
        key: 'suspected-duplicates',
        countKey: 'suspectedDuplicates',
        title: 'Suspected duplicates',
        description: 'Same name and birth date, or shared phone.',
    },
    {
        key: 'retirement',
        countKey: 'retirement',
        title: 'Retirement',
        description: 'At or near age 60.',
    },
    {
        key: 'regularize',
        countKey: 'regularize',
        title: 'Regularize',
        description: 'Due within 30 days or overdue.',
    },
    {
        key: 'incomplete-data',
        countKey: 'incompleteData',
        title: 'Incomplete employment data',
        description: 'Missing department, title, or employment type.',
    },
];

function getInitials(name: string): string {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

function formatHireDate(date: string | null): string {
    if (!date) {
        return '—';
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(date);

    if (!match) {
        return date;
    }

    return `${match[2]}/${match[3]}/${match[1]}`;
}

function EngagementPill({ type }: { type: Employee['engagement_type'] }) {
    const isDirectHire = type === 'direct-hire';

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap',
                isDirectHire
                    ? 'bg-foreground text-background'
                    : 'border border-border bg-background text-foreground',
            )}
        >
            {isDirectHire ? (
                <User className="size-3" />
            ) : (
                <Building2 className="size-3" />
            )}
            {engagementTypeLabels[type] ?? type}
        </span>
    );
}

export default function EmployeesIndex({
    employees,
    departments,
    employmentTypes,
    engagementTypes,
    statuses,
    filters,
    attention,
    workforce,
    supervisorOptions,
}: Props) {
    const initialSort = filters.sort ?? 'name';

    const [search, setSearch] = useState(filters.search ?? '');
    const [department, setDepartment] = useState(filters.department || 'all');
    const [status, setStatus] = useState(filters.status || 'all');
    const [includeInactive, setIncludeInactive] = useState(
        Boolean(filters.includeInactive),
    );
    const [activeAttention, setActiveAttention] =
        useState<AttentionFilter | null>(filters.attention ?? null);
    const [view, setView] = useState<ViewFilter>(filters.view ?? 'employees');
    const [sort, setSort] = useState<SortColumn>(initialSort);
    const [direction, setDirection] = useState<SortDirection>(
        filters.direction ?? (initialSort === 'hire_date' ? 'desc' : 'asc'),
    );
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [tipsOpen, setTipsOpen] = useState(false);
    const [formOpen, setFormOpen] = useState(false);
    const [editingEmployee, setEditingEmployee] = useState<Employee | null>(
        null,
    );
    const [deletingEmployee, setDeletingEmployee] = useState<Employee | null>(
        null,
    );
    const [deleting, setDeleting] = useState(false);
    const didMount = useRef(false);
    const searchInputRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                searchInputRef.current?.focus();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, []);

    useEffect(() => {
        if (!didMount.current) {
            didMount.current = true;

            return;
        }

        const timeout = setTimeout(() => {
            const trimmedSearch = search.trim();
            const isDefaultSort = sort === 'name' && direction === 'asc';

            router.get(
                employeesPage.url(),
                {
                    search: trimmedSearch !== '' ? trimmedSearch : undefined,
                    department: department === 'all' ? undefined : department,
                    status: status === 'all' ? undefined : status,
                    include_inactive: includeInactive ? 1 : undefined,
                    attention: activeAttention ?? undefined,
                    view: view === 'new-hires' ? 'new-hires' : undefined,
                    sort: isDefaultSort ? undefined : sort,
                    direction: isDefaultSort ? undefined : direction,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: [
                        'employees',
                        'filters',
                        'attention',
                        'workforce',
                        'supervisorOptions',
                    ],
                },
            );
        }, 250);

        return () => clearTimeout(timeout);
    }, [
        search,
        department,
        status,
        includeInactive,
        activeAttention,
        view,
        sort,
        direction,
    ]);

    const hasActiveFilters =
        search.trim() !== '' ||
        department !== 'all' ||
        status !== 'all' ||
        activeAttention !== null ||
        view === 'new-hires' ||
        includeInactive;

    const clearFilters = () => {
        setSearch('');
        setDepartment('all');
        setStatus('all');
        setIncludeInactive(false);
        setActiveAttention(null);
        setView('employees');
    };

    const toggleAttention = (key: AttentionFilter) => {
        setActiveAttention((current) => (current === key ? null : key));
    };

    const handleSort = (column: SortColumn) => {
        if (sort === column) {
            setDirection((current) => (current === 'asc' ? 'desc' : 'asc'));

            return;
        }

        setSort(column);
        setDirection(column === 'hire_date' ? 'desc' : 'asc');
    };

    const sortIcon = (column: SortColumn) => {
        if (sort !== column) {
            return <ArrowUpDown className="size-3" />;
        }

        return direction === 'asc' ? (
            <ArrowUp className="size-3" />
        ) : (
            <ArrowDown className="size-3" />
        );
    };

    const sortableHeaderClass =
        'inline-flex items-center gap-2 rounded-sm transition-colors hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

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

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto bg-muted/30 p-4 md:p-6">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Employees
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Look up one person and act, or work through whoever
                            needs attention.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div
                            role="group"
                            aria-label="Directory view"
                            className="inline-flex h-9 items-center gap-1 rounded-lg border bg-card p-1"
                        >
                            <button
                                type="button"
                                aria-pressed={view === 'employees'}
                                onClick={() => setView('employees')}
                                className={cn(
                                    'inline-flex h-7 items-center gap-1.5 rounded-md px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    view === 'employees'
                                        ? 'bg-muted text-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <List className="size-3.5" />
                                Employees
                            </button>
                            <button
                                type="button"
                                aria-pressed={view === 'new-hires'}
                                onClick={() => setView('new-hires')}
                                className={cn(
                                    'inline-flex h-7 items-center gap-1.5 rounded-md px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    view === 'new-hires'
                                        ? 'bg-muted text-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <UserPlus className="size-3.5" />
                                New hires
                            </button>
                        </div>

                        <Button onClick={openCreateDialog}>
                            <Plus />
                            Add employee
                        </Button>
                    </div>
                </div>

                <div className="mx-auto w-full max-w-[640px]">
                    <div className="relative">
                        <label htmlFor="employee-search" className="sr-only">
                            Search employees
                        </label>
                        <Search className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            ref={searchInputRef}
                            id="employee-search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Search a name... or type coe, hire, renew"
                            aria-label="Search employees"
                            className="h-[50px] rounded-[14px] bg-card pr-20 pl-12 text-base shadow-sm"
                        />
                        <kbd className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 rounded border bg-background px-1.5 py-0.5 font-mono text-[11px] leading-none text-muted-foreground shadow-xs">
                            Ctrl+K
                        </kbd>
                    </div>

                    <div className="mt-4 flex flex-wrap items-center gap-x-6 gap-y-2 px-1">
                        <button
                            type="button"
                            onClick={() => setFiltersOpen((open) => !open)}
                            aria-expanded={filtersOpen}
                            className="inline-flex items-center gap-1.5 rounded-md text-xs text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <SlidersHorizontal className="size-3.5" />
                            Filters
                            {(department !== 'all' || status !== 'all') && (
                                <span
                                    className="size-1.5 rounded-full bg-primary"
                                    aria-hidden="true"
                                />
                            )}
                        </button>

                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => setTipsOpen((open) => !open)}
                                aria-expanded={tipsOpen}
                                className="inline-flex items-center gap-1.5 rounded-md text-xs text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <Lightbulb className="size-3.5" />
                                Search tips
                            </button>

                            {tipsOpen && (
                                <div
                                    role="dialog"
                                    aria-label="Search tips"
                                    className="absolute top-full left-0 z-30 mt-2 w-80 rounded-lg border bg-popover p-3 text-xs text-popover-foreground shadow-md"
                                >
                                    <ul className="space-y-2">
                                        <li>Press Ctrl+K to jump to search.</li>
                                        <li>
                                            Search matches name, employee ID,
                                            email, phone, position, and
                                            department.
                                        </li>
                                        <li>
                                            Click a Needs Attention card to see
                                            only those employees.
                                        </li>
                                    </ul>
                                </div>
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <Switch
                                id="include-inactive"
                                checked={includeInactive}
                                onCheckedChange={setIncludeInactive}
                            />
                            <label
                                htmlFor="include-inactive"
                                className="cursor-pointer text-xs text-muted-foreground select-none"
                            >
                                Include inactive
                            </label>
                        </div>
                    </div>

                    {filtersOpen && (
                        <div className="mt-3 grid gap-3 rounded-lg border bg-card p-3 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="filter-department"
                                    className="text-xs text-muted-foreground"
                                >
                                    Department
                                </Label>
                                <Select
                                    value={department}
                                    onValueChange={setDepartment}
                                >
                                    <SelectTrigger
                                        id="filter-department"
                                        className="w-full"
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
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="filter-status"
                                    className="text-xs text-muted-foreground"
                                >
                                    Status
                                </Label>
                                <Select
                                    value={status}
                                    onValueChange={setStatus}
                                >
                                    <SelectTrigger
                                        id="filter-status"
                                        className="w-full"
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
                            </div>
                        </div>
                    )}
                </div>

                <div className="flex flex-col gap-3">
                    <div className="flex justify-end">
                        <Link
                            href={dashboard()}
                            className="text-xs text-muted-foreground underline underline-offset-4 transition-colors hover:text-foreground"
                        >
                            See dashboard
                        </Link>
                    </div>

                    <div className="flex items-center gap-2">
                        <span className="text-xs font-semibold tracking-wide text-muted-foreground">
                            NEEDS ATTENTION
                        </span>
                        <span className="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-muted px-1.5 text-[11px] font-medium text-muted-foreground">
                            {attention.total}
                        </span>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {attentionCards.map((card) => {
                            const isActive = activeAttention === card.key;

                            return (
                                <button
                                    key={card.key}
                                    type="button"
                                    aria-pressed={isActive}
                                    onClick={() => toggleAttention(card.key)}
                                    className={cn(
                                        'flex min-h-[92px] min-w-0 items-center gap-2 rounded-lg border bg-card p-3 text-left shadow-xs transition-colors hover:bg-muted/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                        isActive
                                            ? 'border-primary ring-2 ring-primary/20'
                                            : 'border-border',
                                    )}
                                >
                                    <span className="flex w-12 shrink-0 items-center justify-center text-2xl leading-none font-semibold tracking-tight">
                                        {attention[card.countKey]}
                                    </span>
                                    <span className="flex min-w-0 flex-col gap-1">
                                        <span className="truncate text-sm font-medium">
                                            {card.title}
                                        </span>
                                        <span className="truncate text-xs text-muted-foreground">
                                            {card.description}
                                        </span>
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                <div className="flex flex-col gap-3">
                    <p className="text-xs text-muted-foreground">
                        {includeInactive
                            ? `${employees.length} of ${workforce.total} employees`
                            : `${employees.length} of ${workforce.active} active workforce`}
                    </p>

                    <Card className="gap-0 overflow-hidden py-0">
                        {employees.length > 0 ? (
                            <Table className="min-w-[1100px]">
                                <TableHeader>
                                    <TableRow className="hover:bg-transparent">
                                        <TableHead
                                            aria-sort={
                                                sort === 'name'
                                                    ? direction === 'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                            className="h-11 px-4 text-sm font-medium text-muted-foreground"
                                        >
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleSort('name')
                                                }
                                                className={sortableHeaderClass}
                                            >
                                                <Users className="size-3" />
                                                Name
                                                {sortIcon('name')}
                                            </button>
                                        </TableHead>
                                        <TableHead className="h-11 px-4 text-sm font-medium text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <Building2 className="size-3" />
                                                Department
                                            </span>
                                        </TableHead>
                                        <TableHead className="h-11 px-4 text-sm font-medium text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <Briefcase className="size-3" />
                                                Position
                                            </span>
                                        </TableHead>
                                        <TableHead className="h-11 px-4 text-sm font-medium text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <Handshake className="size-3" />
                                                Engagement Type
                                            </span>
                                        </TableHead>
                                        <TableHead className="h-11 px-4 text-sm font-medium text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <IdCard className="size-3" />
                                                Employment Type
                                            </span>
                                        </TableHead>
                                        <TableHead className="h-11 px-4 text-sm font-medium text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <Users className="size-3" />
                                                Reports to
                                            </span>
                                        </TableHead>
                                        <TableHead
                                            aria-sort={
                                                sort === 'hire_date'
                                                    ? direction === 'asc'
                                                        ? 'ascending'
                                                        : 'descending'
                                                    : 'none'
                                            }
                                            className="h-11 px-4 text-sm font-medium text-muted-foreground"
                                        >
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleSort('hire_date')
                                                }
                                                className={sortableHeaderClass}
                                            >
                                                <Calendar className="size-3" />
                                                Date Hired
                                                {sortIcon('hire_date')}
                                            </button>
                                        </TableHead>
                                        <TableHead className="h-11 px-4 text-sm font-medium text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <Settings className="size-3" />
                                                Actions
                                            </span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {employees.map((employee) => (
                                        <TableRow key={employee.id}>
                                            <TableCell className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    <Avatar className="size-9 ring-2 ring-border ring-offset-2 ring-offset-background">
                                                        <AvatarFallback className="bg-muted text-xs font-medium text-foreground">
                                                            {getInitials(
                                                                employee.name,
                                                            )}
                                                        </AvatarFallback>
                                                    </Avatar>
                                                    <div className="min-w-0">
                                                        <p className="truncate text-sm font-medium">
                                                            {employee.name}
                                                        </p>
                                                        <p
                                                            className={cn(
                                                                'mt-0.5 flex items-center gap-1.5 truncate text-xs text-muted-foreground',
                                                                employee.employee_code &&
                                                                    'font-mono',
                                                            )}
                                                        >
                                                            <IdCard className="size-3 shrink-0" />
                                                            <span className="truncate">
                                                                {employee.employee_code ??
                                                                    employee.email}
                                                            </span>
                                                        </p>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="px-4 py-3 whitespace-normal">
                                                <span className="text-sm font-medium">
                                                    {employee.department}
                                                </span>
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-sm whitespace-normal text-muted-foreground">
                                                {employee.position}
                                            </TableCell>
                                            <TableCell className="px-4 py-3">
                                                <EngagementPill
                                                    type={
                                                        employee.engagement_type
                                                    }
                                                />
                                            </TableCell>
                                            <TableCell className="px-4 py-3">
                                                <span className="inline-flex items-center rounded-full border border-border bg-background px-2.5 py-1 text-xs font-medium whitespace-nowrap text-foreground">
                                                    {employmentTypeLabels[
                                                        employee.employment_type
                                                    ] ??
                                                        employee.employment_type}
                                                </span>
                                            </TableCell>
                                            <TableCell className="px-4 py-3 whitespace-normal">
                                                {employee.supervisor ? (
                                                    <div className="min-w-0">
                                                        <p className="text-sm font-medium">
                                                            {
                                                                employee
                                                                    .supervisor
                                                                    .name
                                                            }
                                                        </p>
                                                        <p className="mt-0.5 text-xs text-muted-foreground">
                                                            {
                                                                employee
                                                                    .supervisor
                                                                    .position
                                                            }
                                                            {employee.supervisor
                                                                .status ===
                                                            'inactive'
                                                                ? ' · inactive'
                                                                : ''}
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <span className="text-sm text-muted-foreground">
                                                        No supervisor
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="px-4 py-3">
                                                <span className="inline-flex items-center gap-1.5 text-sm whitespace-nowrap text-foreground">
                                                    <Calendar className="size-3 text-muted-foreground" />
                                                    {formatHireDate(
                                                        employee.hire_date,
                                                    )}
                                                </span>
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-right">
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger
                                                        asChild
                                                    >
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
                                {workforce.total === 0 || !hasActiveFilters ? (
                                    <>
                                        <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                                            Get started by adding your first
                                            employee.
                                        </p>
                                        <div className="mt-4">
                                            <Button onClick={openCreateDialog}>
                                                <Plus />
                                                Add Employee
                                            </Button>
                                        </div>
                                    </>
                                ) : (
                                    <>
                                        <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                                            No employees match the current
                                            filters.
                                        </p>
                                        <div className="mt-4">
                                            <Button
                                                variant="outline"
                                                onClick={clearFilters}
                                            >
                                                Clear filters
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </div>
                        )}
                    </Card>
                </div>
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
                    engagementTypes={engagementTypes}
                    statuses={statuses}
                    supervisorOptions={supervisorOptions}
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
            title: 'People',
            href: employeesPage(),
        },
        {
            title: 'Employees',
            href: employeesPage(),
        },
    ],
};
