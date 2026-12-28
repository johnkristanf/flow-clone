import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    BadgeCheck,
    Briefcase,
    Building2,
    CalendarDays,
    ChevronRight,
    ChevronsUpDown,
    Handshake,
    IdCard,
    Lightbulb,
    List,
    MoreHorizontal,
    Search,
    SlidersHorizontal,
    User,
    UserPlus,
    Users,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import employeeRoutes from '@/routes/employees';
import type {
    AttentionKey,
    EmployeeFilters,
    EmployeeRow,
    EmployeesPageProps,
    EmployeeStatus,
    EmploymentType,
    EngagementType,
    EmployeeSort,
} from '@/types';

type AttentionCard = {
    key: AttentionKey;
    label: string;
    description: string;
};

const attentionCards: AttentionCard[] = [
    {
        key: 'broken_reporting',
        label: 'Broken reporting line',
        description: 'Supervisor missing, self, or inactive.',
    },
    {
        key: 'duplicates',
        label: 'Suspected duplicates',
        description: 'Same name and birth date, or shared phone number.',
    },
    {
        key: 'retirement',
        label: 'Retirement',
        description: 'At or near age 60.',
    },
    {
        key: 'regularize',
        label: 'Regularize',
        description: 'Due within 30 days or overdue.',
    },
    {
        key: 'incomplete',
        label: 'Incomplete employment data',
        description: 'Missing department, position, or employment type.',
    },
];

const employmentTypeLabels: Record<EmploymentType, string> = {
    full_time: 'Regular',
    contract: 'Contractual',
    part_time: 'Part-time',
    intern: 'Intern',
};

const engagementTypeLabels: Record<EngagementType, string> = {
    direct_hire: 'Direct Hire',
    agency: 'Agency',
};

const avatarPalettes = [
    {
        background: 'bg-[#e0f2f1]',
        text: 'text-[#0f766e]',
        ring: 'ring-[#99f6e4]',
        dot: 'bg-[#14b8a6]',
    },
    {
        background: 'bg-[#ede9fe]',
        text: 'text-[#6d28d9]',
        ring: 'ring-[#ddd6fe]',
        dot: 'bg-[#8b5cf6]',
    },
    {
        background: 'bg-[#ffedd5]',
        text: 'text-[#c2410c]',
        ring: 'ring-[#fed7aa]',
        dot: 'bg-[#f97316]',
    },
    {
        background: 'bg-[#dbeafe]',
        text: 'text-[#1d4ed8]',
        ring: 'ring-[#bfdbfe]',
        dot: 'bg-[#3b82f6]',
    },
    {
        background: 'bg-[#fce7f3]',
        text: 'text-[#be185d]',
        ring: 'ring-[#fbcfe8]',
        dot: 'bg-[#ec4899]',
    },
];

const partialReloadProps = [
    'employees',
    'filters',
    'attentionCounts',
    'attentionTotal',
    'workforceCounts',
];

const focusRing =
    'outline-none focus-visible:ring-2 focus-visible:ring-[#71717a]/50 focus-visible:ring-offset-2 focus-visible:ring-offset-[#fafafa]';

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);

    if (!match) {
        return value;
    }

    return `${match[2]}/${match[3]}/${match[1]}`;
}

function buildQuery(filters: EmployeeFilters): Record<string, string> {
    const query: Record<string, string> = {};
    const search = filters.search.trim();

    if (search !== '') {
        query.search = search;
    }

    if (filters.department) {
        query.department = filters.department;
    }

    if (filters.status) {
        query.status = filters.status;
    }

    if (filters.include_inactive) {
        query.include_inactive = '1';
    }

    if (filters.attention) {
        query.attention = filters.attention;
    }

    if (filters.view === 'new-hires') {
        query.view = filters.view;
    }

    if (filters.sort !== 'name') {
        query.sort = filters.sort;
    }

    const defaultDirection = filters.sort === 'date_hired' ? 'desc' : 'asc';

    if (filters.direction !== defaultDirection) {
        query.direction = filters.direction;
    }

    return query;
}

function EmployeeAvatar({
    name,
    id,
    getInitials,
}: {
    name: string;
    id: number;
    getInitials: (fullName: string) => string;
}) {
    const palette = avatarPalettes[id % avatarPalettes.length];

    return (
        <span
            className="relative flex size-10 shrink-0 items-center justify-center"
            aria-hidden="true"
        >
            <span
                className={cn(
                    'flex size-8 items-center justify-center rounded-full text-[11px] font-semibold ring-2 ring-offset-1 ring-offset-white',
                    palette.background,
                    palette.text,
                    palette.ring,
                )}
            >
                {getInitials(name)}
            </span>
            <span
                className={cn(
                    'absolute right-1 bottom-1 size-2 rounded-full ring-2 ring-white',
                    palette.dot,
                )}
            />
        </span>
    );
}

function EngagementPill({ type }: { type: EngagementType }) {
    const label = engagementTypeLabels[type] ?? 'Direct Hire';

    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#18181b] px-2.5 py-1 text-xs font-medium whitespace-nowrap text-white">
            {type === 'agency' ? (
                <Building2 className="size-3" aria-hidden="true" />
            ) : (
                <Handshake className="size-3" aria-hidden="true" />
            )}
            {label}
        </span>
    );
}

function EmploymentPill({ type }: { type: EmploymentType | null }) {
    if (!type) {
        return (
            <span className="text-xs text-[#a1a1aa]" aria-label="Not specified">
                —
            </span>
        );
    }

    return (
        <span className="inline-flex rounded-full border border-[#d4d4d8] bg-white px-2.5 py-1 text-xs font-medium whitespace-nowrap text-[#3f3f46]">
            {employmentTypeLabels[type] ?? type}
        </span>
    );
}

function SortIcon({
    column,
    sort,
    direction,
}: {
    column: EmployeeSort;
    sort: EmployeeSort;
    direction: 'asc' | 'desc';
}) {
    if (sort !== column) {
        return (
            <ChevronsUpDown
                className="size-3.5 text-[#a1a1aa]"
                aria-hidden="true"
            />
        );
    }

    return direction === 'asc' ? (
        <ArrowUp className="size-3.5 text-[#09090b]" aria-hidden="true" />
    ) : (
        <ArrowDown className="size-3.5 text-[#09090b]" aria-hidden="true" />
    );
}

function EmployeeActions({ employee }: { employee: EmployeeRow }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className={cn(
                        'flex size-8 items-center justify-center rounded-md text-[#71717a] transition-colors hover:bg-[#f4f4f5] hover:text-[#09090b]',
                        focusRing,
                    )}
                    aria-label={`Actions for ${employee.name}`}
                >
                    <MoreHorizontal className="size-4" aria-hidden="true" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-48">
                <DropdownMenuLabel className="text-xs font-normal text-[#71717a]">
                    Employee actions
                </DropdownMenuLabel>
                <DropdownMenuItem disabled>View profile</DropdownMenuItem>
                <DropdownMenuItem disabled>Edit employee</DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem disabled>Delete employee</DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function EmployeeTableRow({
    employee,
    getInitials,
}: {
    employee: EmployeeRow;
    getInitials: (fullName: string) => string;
}) {
    return (
        <tr className="h-[57px] border-b border-[#e4e4e7] text-sm text-[#09090b] transition-colors last:border-b-0 hover:bg-[#fafafa]">
            <td className="w-[260px] py-2 pr-3 pl-7 align-middle">
                <div className="flex min-w-0 items-center gap-3">
                    <EmployeeAvatar
                        name={employee.name}
                        id={employee.id}
                        getInitials={getInitials}
                    />
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-[#09090b]">
                            {employee.name}
                        </p>
                        <p className="mt-0.5 flex items-center gap-1 truncate font-mono text-[11px] text-[#71717a]">
                            <IdCard
                                className="size-3 shrink-0"
                                aria-hidden="true"
                            />
                            <span className="truncate">
                                {employee.employee_code ?? 'No employee ID'}
                            </span>
                        </p>
                    </div>
                </div>
            </td>
            <td className="w-[162px] py-2 pr-3 align-middle">
                <span className="line-clamp-2 text-sm font-semibold text-[#09090b]">
                    {employee.department ?? '—'}
                </span>
            </td>
            <td className="w-[229px] py-2 pr-3 align-middle">
                <span className="line-clamp-2 text-sm text-[#71717a]">
                    {employee.position ?? '—'}
                </span>
            </td>
            <td className="w-[155px] py-2 pr-3 align-middle">
                <EngagementPill type={employee.engagement_type} />
            </td>
            <td className="w-[155px] py-2 pr-3 align-middle">
                <EmploymentPill type={employee.employment_type} />
            </td>
            <td className="w-[157px] py-2 pr-3 align-middle">
                {employee.supervisor ? (
                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium text-[#09090b]">
                            {employee.supervisor.name}
                        </p>
                        {employee.supervisor.position && (
                            <p className="mt-0.5 truncate text-xs text-[#71717a]">
                                {employee.supervisor.position}
                            </p>
                        )}
                    </div>
                ) : (
                    <span className="text-sm text-[#71717a]">
                        No supervisor
                    </span>
                )}
            </td>
            <td className="w-[132px] py-2 pr-3 align-middle">
                <span className="text-sm whitespace-nowrap text-[#3f3f46]">
                    {formatDate(employee.hire_date)}
                </span>
            </td>
            <td className="w-[86px] py-2 pr-3 align-middle">
                <EmployeeActions employee={employee} />
            </td>
        </tr>
    );
}

export default function EmployeesIndex() {
    const {
        employees,
        filters,
        attentionCounts,
        attentionTotal,
        workforceCounts,
        filterOptions,
    } = usePage<EmployeesPageProps>().props;
    const getInitials = useInitials();
    const searchInputRef = useRef<HTMLInputElement>(null);
    const [searchInput, setSearchInput] = useState(filters.search);
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [tipsOpen, setTipsOpen] = useState(false);

    useEffect(() => {
        setSearchInput(filters.search);
    }, [filters.search]);

    const applyFilters = (
        overrides: Partial<EmployeeFilters>,
        options: { replace?: boolean; preserveScroll?: boolean } = {},
    ) => {
        const nextFilters: EmployeeFilters = { ...filters, ...overrides };
        const query = buildQuery(nextFilters);

        router.get(
            employeeRoutes.index.url({ query }),
            {},
            {
                only: partialReloadProps,
                preserveState: true,
                preserveScroll: options.preserveScroll ?? true,
                replace: options.replace ?? false,
            },
        );
    };

    useEffect(() => {
        const timeout = window.setTimeout(() => {
            const trimmedSearch = searchInput.trim();

            if (trimmedSearch !== filters.search) {
                applyFilters({ search: trimmedSearch }, { replace: true });
            }
        }, 350);

        return () => window.clearTimeout(timeout);
        // The latest filters are captured when the debounce fires.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [searchInput, filters]);

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                searchInputRef.current?.focus();
                searchInputRef.current?.select();
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    const toggleSort = (column: EmployeeSort) => {
        if (filters.sort === column) {
            applyFilters({
                direction: filters.direction === 'asc' ? 'desc' : 'asc',
            });

            return;
        }

        applyFilters({
            sort: column,
            direction: column === 'date_hired' ? 'desc' : 'asc',
        });
    };

    const toggleAttention = (key: AttentionKey) => {
        applyFilters({
            attention: filters.attention === key ? null : key,
        });
    };

    const clearFilters = () => {
        setSearchInput('');
        setFiltersOpen(false);
        applyFilters(
            {
                search: '',
                department: null,
                status: null,
                attention: null,
                view: 'employees',
                include_inactive: false,
            },
            { replace: true },
        );
    };

    const activeFilterCount =
        (filters.department ? 1 : 0) + (filters.status ? 1 : 0);
    const hasActiveFilters =
        filters.search.trim() !== '' ||
        filters.department !== null ||
        filters.status !== null ||
        filters.attention !== null ||
        filters.view !== 'employees' ||
        filters.include_inactive;

    const ariaSort = (
        column: EmployeeSort,
    ): 'ascending' | 'descending' | 'none' => {
        if (filters.sort !== column) {
            return 'none';
        }

        return filters.direction === 'asc' ? 'ascending' : 'descending';
    };

    return (
        <>
            <Head title="Employees" />
            <div className="mx-auto w-full max-w-[1400px] px-4 pt-8 pb-12 sm:px-6 lg:px-8">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div>
                        <nav aria-label="Breadcrumb">
                            <ol className="flex items-center gap-2 text-sm text-[#71717a]">
                                <li>People</li>
                                <li aria-hidden="true">
                                    <ChevronRight className="size-3.5" />
                                </li>
                                <li
                                    aria-current="page"
                                    className="text-[#71717a]"
                                >
                                    Employees
                                </li>
                            </ol>
                        </nav>
                        <h2 className="mt-3 text-2xl font-semibold tracking-tight text-[#09090b]">
                            Employees
                        </h2>
                        <p className="mt-1.5 text-sm text-[#71717a]">
                            Look up one person and act, or work through whoever
                            needs attention.
                        </p>
                    </div>

                    <div
                        className="flex h-9 w-fit items-center gap-1 rounded-lg border border-[#e4e4e7] bg-white p-1"
                        role="group"
                        aria-label="Directory view"
                    >
                        <button
                            type="button"
                            aria-pressed={filters.view === 'employees'}
                            onClick={() => applyFilters({ view: 'employees' })}
                            className={cn(
                                'flex h-7 items-center justify-center gap-1.5 rounded-md px-3 text-sm font-medium transition-colors',
                                filters.view === 'employees'
                                    ? 'bg-[#f4f4f5] text-[#09090b]'
                                    : 'text-[#71717a] hover:bg-[#f4f4f5]/60 hover:text-[#09090b]',
                                focusRing,
                            )}
                        >
                            <List className="size-3.5" aria-hidden="true" />
                            Employees
                        </button>
                        <button
                            type="button"
                            aria-pressed={filters.view === 'new-hires'}
                            onClick={() => applyFilters({ view: 'new-hires' })}
                            className={cn(
                                'flex h-7 items-center justify-center gap-1.5 rounded-md px-3 text-sm font-medium transition-colors',
                                filters.view === 'new-hires'
                                    ? 'bg-[#f4f4f5] text-[#09090b]'
                                    : 'text-[#71717a] hover:bg-[#f4f4f5]/60 hover:text-[#09090b]',
                                focusRing,
                            )}
                        >
                            <UserPlus className="size-3.5" aria-hidden="true" />
                            New hires
                        </button>
                    </div>
                </div>

                <div className="mx-auto mt-10 w-full max-w-[640px]">
                    <div className="relative">
                        <label htmlFor="employee-search" className="sr-only">
                            Search employees
                        </label>
                        <Search
                            className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-[#71717a]"
                            aria-hidden="true"
                        />
                        <input
                            ref={searchInputRef}
                            id="employee-search"
                            type="search"
                            value={searchInput}
                            onChange={(event) =>
                                setSearchInput(event.target.value)
                            }
                            placeholder="Search a name... or type coe, hire, renew"
                            className={cn(
                                'h-[50px] w-full rounded-[14px] border border-[#e4e4e7] bg-white pr-20 pl-12 text-base text-[#09090b] shadow-[0_1px_1.5px_#0000001c] transition-colors placeholder:text-[#71717a] focus-visible:border-[#a1a1aa] focus-visible:ring-2 focus-visible:ring-[#71717a]/20',
                                focusRing,
                            )}
                        />
                        <kbd
                            className="pointer-events-none absolute top-1/2 right-3 flex h-[22px] w-[54px] -translate-y-1/2 items-center justify-center rounded-[5px] border border-[#e4e4e7] bg-white font-mono text-[11px] text-[#71717a] shadow-[0_1px_3px_0_#0000001a]"
                            aria-hidden="true"
                        >
                            Ctrl+K
                        </kbd>
                    </div>

                    <div className="mt-4 flex flex-wrap items-center gap-x-7 gap-y-2 text-xs text-[#71717a]">
                        <button
                            type="button"
                            onClick={() => setFiltersOpen((open) => !open)}
                            aria-expanded={filtersOpen}
                            aria-controls="employee-filters-panel"
                            className={cn(
                                'flex items-center gap-1.5 rounded-md text-xs text-[#71717a] transition-colors hover:text-[#09090b]',
                                activeFilterCount > 0 &&
                                    'font-medium text-[#09090b]',
                                focusRing,
                            )}
                        >
                            <SlidersHorizontal
                                className="size-3.5"
                                aria-hidden="true"
                            />
                            Filters
                            {activeFilterCount > 0 && (
                                <>
                                    <span
                                        className="size-1.5 rounded-full bg-[#389183]"
                                        aria-hidden="true"
                                    />
                                    <span className="sr-only">
                                        {activeFilterCount} active filter
                                        {activeFilterCount === 1 ? '' : 's'}
                                    </span>
                                </>
                            )}
                        </button>

                        <button
                            type="button"
                            onClick={() => setTipsOpen((open) => !open)}
                            aria-expanded={tipsOpen}
                            aria-controls="employee-search-tips"
                            className={cn(
                                'flex items-center gap-1.5 rounded-md text-xs text-[#71717a] transition-colors hover:text-[#09090b]',
                                focusRing,
                            )}
                        >
                            <Lightbulb
                                className="size-3.5"
                                aria-hidden="true"
                            />
                            Search tips
                        </button>

                        <button
                            type="button"
                            role="switch"
                            aria-checked={filters.include_inactive}
                            onClick={() =>
                                applyFilters({
                                    include_inactive: !filters.include_inactive,
                                })
                            }
                            className={cn(
                                'flex items-center gap-1.5 rounded-md text-xs text-[#71717a] transition-colors hover:text-[#09090b]',
                                focusRing,
                            )}
                        >
                            <span
                                className={cn(
                                    'relative inline-flex h-5 w-9 items-center rounded-full border transition-colors',
                                    filters.include_inactive
                                        ? 'border-[#18181b] bg-[#18181b]'
                                        : 'border-[#e8e8eb] bg-[#f4f4f5]',
                                )}
                                aria-hidden="true"
                            >
                                <span
                                    className={cn(
                                        'absolute top-0.5 size-3.5 rounded-full bg-white shadow-sm transition-transform',
                                        filters.include_inactive
                                            ? 'translate-x-[18px]'
                                            : 'translate-x-[2px]',
                                    )}
                                />
                            </span>
                            Include inactive
                        </button>
                    </div>

                    {filtersOpen && (
                        <div
                            id="employee-filters-panel"
                            className="mt-3 grid gap-3 rounded-lg border border-[#e4e4e7] bg-white p-4 shadow-sm sm:grid-cols-2"
                        >
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="department-filter"
                                    className="text-xs font-medium text-[#3f3f46]"
                                >
                                    Department
                                </Label>
                                <Select
                                    value={filters.department ?? 'all'}
                                    onValueChange={(value) =>
                                        applyFilters({
                                            department:
                                                value === 'all' ? null : value,
                                        })
                                    }
                                >
                                    <SelectTrigger
                                        id="department-filter"
                                        className="h-9 w-full border-[#e4e4e7] bg-white text-sm"
                                    >
                                        <SelectValue placeholder="All departments" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            All departments
                                        </SelectItem>
                                        {filterOptions.departments.map(
                                            (department) => (
                                                <SelectItem
                                                    key={department}
                                                    value={department}
                                                >
                                                    {department}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="status-filter"
                                    className="text-xs font-medium text-[#3f3f46]"
                                >
                                    Status
                                </Label>
                                <Select
                                    value={filters.status ?? 'all'}
                                    onValueChange={(value) =>
                                        applyFilters({
                                            status:
                                                value === 'all'
                                                    ? null
                                                    : (value as EmployeeStatus),
                                        })
                                    }
                                >
                                    <SelectTrigger
                                        id="status-filter"
                                        className="h-9 w-full border-[#e4e4e7] bg-white text-sm"
                                    >
                                        <SelectValue placeholder="All statuses" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            All statuses
                                        </SelectItem>
                                        {filterOptions.statuses.map(
                                            (status) => (
                                                <SelectItem
                                                    key={status.value}
                                                    value={status.value}
                                                >
                                                    {status.label}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    )}

                    {tipsOpen && (
                        <div
                            id="employee-search-tips"
                            className="mt-3 rounded-lg border border-[#e4e4e7] bg-white p-4 text-xs leading-relaxed text-[#71717a] shadow-sm"
                        >
                            <p className="font-medium text-[#09090b]">
                                Search tips
                            </p>
                            <p className="mt-1">
                                Search matches name, employee code, email,
                                phone, position, and department. Use Ctrl+K (or
                                Cmd+K on a Mac) to focus the search field. Terms
                                like &ldquo;coe&rdquo;, &ldquo;hire&rdquo;, and
                                &ldquo;renew&rdquo; are treated as plain text.
                            </p>
                        </div>
                    )}
                </div>

                <section
                    className="mt-4"
                    aria-labelledby="needs-attention-heading"
                >
                    <div className="flex justify-end">
                        <Link
                            href={dashboard()}
                            className={cn(
                                'rounded-md text-xs text-[#71717a] underline underline-offset-2 transition-colors hover:text-[#09090b]',
                                focusRing,
                            )}
                        >
                            See dashboard
                        </Link>
                    </div>
                    <div className="mt-1 flex items-center gap-2">
                        <h2
                            id="needs-attention-heading"
                            className="text-xs font-semibold tracking-wide text-[#71717a]"
                        >
                            NEEDS ATTENTION
                        </h2>
                        <span
                            className="flex h-[17px] min-w-[23px] items-center justify-center rounded-full bg-[#f4f4f5] px-1.5 text-[11px] font-medium text-[#71717a]"
                            aria-label={`${attentionTotal} total attention items`}
                        >
                            {attentionTotal}
                        </span>
                    </div>

                    <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {attentionCards.map((card) => {
                            const isActive = filters.attention === card.key;
                            const count = attentionCounts[card.key];

                            return (
                                <button
                                    key={card.key}
                                    type="button"
                                    aria-pressed={isActive}
                                    onClick={() => toggleAttention(card.key)}
                                    className={cn(
                                        'flex min-h-[92px] w-full items-center gap-1.5 rounded-lg border bg-white py-3 pr-3 pl-2.5 text-left transition-colors',
                                        isActive
                                            ? 'border-[#18181b] ring-1 ring-[#18181b]'
                                            : 'border-[#e4e4e7] hover:border-[#a1a1aa]',
                                        focusRing,
                                    )}
                                >
                                    <span className="flex h-9 w-[53px] shrink-0 items-center justify-center text-2xl font-semibold text-[#09090b]">
                                        {count}
                                    </span>
                                    <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                                        <span className="truncate text-sm font-medium text-[#09090b]">
                                            {card.label}
                                        </span>
                                        <span
                                            className="block truncate text-xs text-[#71717a]"
                                            title={card.description}
                                        >
                                            {card.description}
                                        </span>
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </section>

                <section className="mt-6" aria-labelledby="workforce-heading">
                    <p
                        id="workforce-heading"
                        className="text-xs text-[#71717a]"
                    >
                        {workforceCounts.visible} of{' '}
                        {workforceCounts.active_workforce} active workforce
                    </p>

                    <div className="mt-2 overflow-x-auto rounded-lg border border-[#e4e4e7] bg-white">
                        <table className="w-full min-w-[1336px] table-fixed border-collapse text-left">
                            <caption className="sr-only">
                                Employee directory
                            </caption>
                            <colgroup>
                                <col className="w-[260px]" />
                                <col className="w-[162px]" />
                                <col className="w-[229px]" />
                                <col className="w-[155px]" />
                                <col className="w-[155px]" />
                                <col className="w-[157px]" />
                                <col className="w-[132px]" />
                                <col className="w-[86px]" />
                            </colgroup>
                            <thead>
                                <tr className="h-[41px] border-b border-[#e4e4e7] text-sm font-medium text-[#71717a]">
                                    <th
                                        scope="col"
                                        aria-sort={ariaSort('name')}
                                        className="w-[260px] pr-3 pl-7 font-medium"
                                    >
                                        <button
                                            type="button"
                                            onClick={() => toggleSort('name')}
                                            className={cn(
                                                'inline-flex items-center gap-2 rounded-md text-sm font-medium text-[#71717a] transition-colors hover:text-[#09090b]',
                                                focusRing,
                                            )}
                                        >
                                            <User
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Name
                                            <SortIcon
                                                column="name"
                                                sort={filters.sort}
                                                direction={filters.direction}
                                            />
                                        </button>
                                    </th>
                                    <th
                                        scope="col"
                                        className="pr-3 font-medium"
                                    >
                                        <span className="inline-flex items-center gap-2">
                                            <Building2
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Department
                                        </span>
                                    </th>
                                    <th
                                        scope="col"
                                        className="pr-3 font-medium"
                                    >
                                        <span className="inline-flex items-center gap-2">
                                            <Briefcase
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Position
                                        </span>
                                    </th>
                                    <th
                                        scope="col"
                                        className="pr-3 font-medium"
                                    >
                                        <span className="inline-flex items-center gap-2">
                                            <Handshake
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Engagement Type
                                        </span>
                                    </th>
                                    <th
                                        scope="col"
                                        className="pr-3 font-medium"
                                    >
                                        <span className="inline-flex items-center gap-2">
                                            <BadgeCheck
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Employment Type
                                        </span>
                                    </th>
                                    <th
                                        scope="col"
                                        className="pr-3 font-medium"
                                    >
                                        <span className="inline-flex items-center gap-2">
                                            <Users
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Reports to
                                        </span>
                                    </th>
                                    <th
                                        scope="col"
                                        aria-sort={ariaSort('date_hired')}
                                        className="pr-3 font-medium"
                                    >
                                        <button
                                            type="button"
                                            onClick={() =>
                                                toggleSort('date_hired')
                                            }
                                            className={cn(
                                                'inline-flex items-center gap-2 rounded-md text-sm font-medium text-[#71717a] transition-colors hover:text-[#09090b]',
                                                focusRing,
                                            )}
                                        >
                                            <CalendarDays
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Date Hired
                                            <SortIcon
                                                column="date_hired"
                                                sort={filters.sort}
                                                direction={filters.direction}
                                            />
                                        </button>
                                    </th>
                                    <th
                                        scope="col"
                                        className="pr-3 font-medium"
                                    >
                                        <span className="inline-flex items-center gap-2">
                                            <SlidersHorizontal
                                                className="size-3"
                                                aria-hidden="true"
                                            />
                                            Actions
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {employees.length > 0 ? (
                                    employees.map((employee) => (
                                        <EmployeeTableRow
                                            key={employee.id}
                                            employee={employee}
                                            getInitials={getInitials}
                                        />
                                    ))
                                ) : (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-6 py-14 text-center"
                                        >
                                            <div className="mx-auto flex max-w-md flex-col items-center">
                                                <span className="mb-3 flex size-11 items-center justify-center rounded-full bg-[#f4f4f5] text-[#71717a]">
                                                    <Users
                                                        className="size-5"
                                                        aria-hidden="true"
                                                    />
                                                </span>
                                                {workforceCounts.total === 0 ? (
                                                    <>
                                                        <h3 className="text-base font-semibold text-[#09090b]">
                                                            No employees yet
                                                        </h3>
                                                        <p className="mt-1 text-sm text-[#71717a]">
                                                            When employees are
                                                            added to the
                                                            directory, they will
                                                            appear here.
                                                        </p>
                                                    </>
                                                ) : hasActiveFilters ? (
                                                    <>
                                                        <h3 className="text-base font-semibold text-[#09090b]">
                                                            No employees match
                                                            your filters
                                                        </h3>
                                                        <p className="mt-1 text-sm text-[#71717a]">
                                                            Try changing your
                                                            search or clearing
                                                            the current filters.
                                                        </p>
                                                        <button
                                                            type="button"
                                                            onClick={
                                                                clearFilters
                                                            }
                                                            className={cn(
                                                                'mt-4 inline-flex h-9 items-center justify-center rounded-md border border-[#e4e4e7] bg-white px-3 text-sm font-medium text-[#09090b] transition-colors hover:bg-[#f4f4f5]',
                                                                focusRing,
                                                            )}
                                                        >
                                                            Clear filters
                                                        </button>
                                                    </>
                                                ) : (
                                                    <>
                                                        <h3 className="text-base font-semibold text-[#09090b]">
                                                            No active employees
                                                        </h3>
                                                        <p className="mt-1 text-sm text-[#71717a]">
                                                            Inactive employees
                                                            are hidden by
                                                            default. Turn on
                                                            Include inactive to
                                                            see them.
                                                        </p>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                applyFilters({
                                                                    include_inactive: true,
                                                                })
                                                            }
                                                            className={cn(
                                                                'mt-4 inline-flex h-9 items-center justify-center rounded-md border border-[#e4e4e7] bg-white px-3 text-sm font-medium text-[#09090b] transition-colors hover:bg-[#f4f4f5]',
                                                                focusRing,
                                                            )}
                                                        >
                                                            Include inactive
                                                        </button>
                                                    </>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </>
    );
}
