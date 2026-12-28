import { Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeftRight,
    BarChart3,
    BookOpen,
    Building2,
    CalendarClock,
    CalendarDays,
    CalendarX,
    ChevronDown,
    ChevronRight,
    Clock,
    FileSignature,
    FileText,
    GraduationCap,
    Handshake,
    Menu as MenuIcon,
    Package,
    PanelLeftClose,
    PanelLeftOpen,
    Settings,
    Settings2,
    Timer,
    UserMinus,
    Users,
    Wallet,
    WalletCards,
    type LucideIcon,
} from 'lucide-react';
import { useState } from 'react';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import employeeRoutes from '@/routes/employees';

type SidebarLink = {
    title: string;
    icon: LucideIcon;
    href?: string;
};

type SidebarGroup = {
    title: string;
    icon: LucideIcon;
    items: SidebarLink[];
};

const sidebarGroups: SidebarGroup[] = [
    {
        title: 'People',
        icon: Users,
        items: [
            { title: 'Company & Organization', icon: Building2 },
            {
                title: 'Employees',
                icon: Users,
                href: employeeRoutes.index.url(),
            },
            { title: 'Agencies', icon: Handshake },
            { title: 'Medical Records', icon: FileText },
            { title: 'Movements', icon: ArrowLeftRight },
            { title: 'Contracts & Renewals', icon: FileSignature },
            { title: 'Training & Development', icon: GraduationCap },
            { title: 'Offboarding', icon: UserMinus },
            { title: 'Asset Accountability', icon: Package },
            { title: 'Reports', icon: BarChart3 },
            { title: 'Set-up', icon: Settings2 },
        ],
    },
    {
        title: 'Time & Attendance',
        icon: Clock,
        items: [
            { title: 'Daily Time Record', icon: Clock },
            { title: 'Shifts & Schedule', icon: CalendarClock },
            { title: 'Overtime Request', icon: Timer },
            { title: 'Attendance Exceptions', icon: CalendarX },
        ],
    },
    {
        title: 'Leave',
        icon: CalendarDays,
        items: [
            { title: 'Leave Requests', icon: CalendarDays },
            { title: 'Accrual Policies', icon: BookOpen },
            { title: 'Cash Conversion', icon: Wallet },
            { title: 'Leave Set-up', icon: Settings },
        ],
    },
    {
        title: 'Payroll',
        icon: WalletCards,
        items: [],
    },
];

function SidebarNavigation({
    collapsed = false,
    onNavigate,
}: {
    collapsed?: boolean;
    onNavigate?: () => void;
}) {
    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>(() =>
        Object.fromEntries(sidebarGroups.map((group) => [group.title, true])),
    );

    const toggleGroup = (title: string) => {
        setOpenGroups((current) => ({
            ...current,
            [title]: !current[title],
        }));
    };

    return (
        <nav
            aria-label="Primary navigation"
            className="flex flex-1 flex-col gap-3 overflow-y-auto py-2"
        >
            {sidebarGroups.map((group) => {
                const isOpen = openGroups[group.title] ?? true;
                const GroupIcon = group.icon;

                return (
                    <div key={group.title} className="px-0">
                        {!collapsed && (
                            <button
                                type="button"
                                onClick={() => toggleGroup(group.title)}
                                aria-expanded={isOpen}
                                className="group flex w-full items-center gap-4 px-5 py-2 text-left text-sm font-medium text-[#09090b] transition-colors outline-none hover:text-[#3f3f46] focus-visible:ring-2 focus-visible:ring-[#71717a]/40"
                            >
                                <GroupIcon
                                    className="size-4 shrink-0 text-[#71717a]"
                                    aria-hidden="true"
                                />
                                <span className="flex-1 truncate">
                                    {group.title}
                                </span>
                                {group.items.length > 0 &&
                                    (isOpen ? (
                                        <ChevronDown
                                            className="size-3.5 text-[#a1a1aa]"
                                            aria-hidden="true"
                                        />
                                    ) : (
                                        <ChevronRight
                                            className="size-3.5 text-[#a1a1aa]"
                                            aria-hidden="true"
                                        />
                                    ))}
                            </button>
                        )}

                        {collapsed && group.items.length === 0 && (
                            <div className="flex justify-center py-2">
                                <GroupIcon
                                    className="size-4 text-[#71717a]"
                                    aria-hidden="true"
                                />
                            </div>
                        )}

                        {group.items.length > 0 && (collapsed || isOpen) && (
                            <div
                                className={cn(
                                    'relative flex flex-col gap-1',
                                    !collapsed && 'pr-3 pl-8',
                                )}
                            >
                                {!collapsed && (
                                    <div
                                        className="pointer-events-none absolute top-1 bottom-1 left-5 w-px bg-[#eeeeef]"
                                        aria-hidden="true"
                                    />
                                )}
                                {group.items.map((item) => {
                                    const isActive =
                                        item.href ===
                                        employeeRoutes.index.url();
                                    const ItemIcon = item.icon;

                                    if (isActive) {
                                        return (
                                            <Link
                                                key={item.title}
                                                href={employeeRoutes.index()}
                                                onClick={onNavigate}
                                                aria-current="page"
                                                title={
                                                    collapsed
                                                        ? item.title
                                                        : undefined
                                                }
                                                className={cn(
                                                    'relative flex h-8 items-center gap-4 rounded-lg bg-[#f4f4f5] text-sm font-medium text-[#09090b] transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#71717a]/40',
                                                    collapsed
                                                        ? 'mx-auto w-10 justify-center'
                                                        : 'w-[188px] pl-[13px]',
                                                )}
                                            >
                                                {!collapsed && (
                                                    <span
                                                        aria-hidden="true"
                                                        className="absolute top-0 -left-[11px] h-8 w-0.5 rounded-full bg-gradient-to-b from-[#389183] to-[#d6e358]"
                                                    />
                                                )}
                                                <ItemIcon
                                                    className="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                {!collapsed && (
                                                    <span className="truncate">
                                                        {item.title}
                                                    </span>
                                                )}
                                            </Link>
                                        );
                                    }

                                    return (
                                        <span
                                            key={item.title}
                                            aria-disabled="true"
                                            title={
                                                collapsed
                                                    ? item.title
                                                    : 'Coming soon'
                                            }
                                            className={cn(
                                                'flex h-8 cursor-default items-center gap-4 rounded-lg text-sm text-[#71717a]',
                                                collapsed
                                                    ? 'mx-auto w-10 justify-center'
                                                    : 'w-[188px] pl-[13px]',
                                            )}
                                        >
                                            <ItemIcon
                                                className="size-4 shrink-0"
                                                aria-hidden="true"
                                            />
                                            {!collapsed && (
                                                <span className="truncate">
                                                    {item.title}
                                                </span>
                                            )}
                                        </span>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                );
            })}
        </nav>
    );
}

function SidebarBrand({ collapsed = false }: { collapsed?: boolean }) {
    return (
        <div
            className={cn(
                'flex items-center',
                collapsed ? 'justify-center' : 'pl-3',
            )}
        >
            <Link
                href={employeeRoutes.index()}
                className="flex items-center gap-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#71717a]/40"
                aria-label="BridgePPL Employees home"
            >
                <span
                    className="flex size-7 items-center justify-center rounded-lg bg-gradient-to-br from-[#389183] to-[#d6e358] text-xs font-bold text-white"
                    aria-hidden="true"
                >
                    B
                </span>
                {!collapsed && (
                    <span className="text-base font-semibold text-[#18181b]">
                        BridgePPL
                    </span>
                )}
            </Link>
        </div>
    );
}

function CompanyChip() {
    return (
        <div
            className="flex h-10 items-center gap-2 rounded-full border border-[#ebebed] bg-white px-2.5"
            role="group"
            aria-label="Current company: HMC"
            title="Current company"
        >
            <span
                className="flex size-6 items-center justify-center rounded-xl bg-[#d8e3d8] text-[9px] font-medium text-[#3f3f46]"
                aria-hidden="true"
            >
                HM
            </span>
            <span className="text-sm font-semibold text-[#09090b]">HMC</span>
            <ChevronDown
                className="size-3.5 text-[#a1a1aa]"
                aria-hidden="true"
            />
        </div>
    );
}

function AccountChip() {
    const { auth } = usePage().props;
    const user = auth.user;
    const getInitials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="flex h-10 max-w-[220px] items-center gap-2 rounded-full border border-[#ebebed] bg-white px-1.5 pr-3 transition-colors outline-none hover:bg-[#fafafa] focus-visible:ring-2 focus-visible:ring-[#71717a]/40"
                    aria-label={`Account menu for ${user.name}`}
                >
                    <Avatar className="size-8 shrink-0 overflow-hidden rounded-full">
                        <AvatarFallback className="bg-[#1f2937] text-xs font-semibold text-white">
                            {getInitials(user.name)}
                        </AvatarFallback>
                    </Avatar>
                    <span className="hidden truncate text-sm font-semibold text-[#09090b] sm:inline">
                        {user.name}
                    </span>
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64">
                <UserMenuContent user={user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export default function BridgePplLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const [collapsed, setCollapsed] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);

    return (
        <div className="flex h-screen flex-col overflow-hidden bg-[#fafafa] font-sans text-[#09090b]">
            <div
                className="flex min-h-5 shrink-0 items-center justify-center bg-[#ca3500] px-4 py-1 text-center text-[11px] font-bold tracking-[0.3px] text-white sm:tracking-[0.45px]"
                role="note"
                aria-label="Testing environment notice"
            >
                <AlertTriangle
                    className="mr-1.5 size-3 shrink-0"
                    aria-hidden="true"
                />
                <span className="leading-tight">
                    NOTICE! THIS IS A TESTING ENVIRONMENT ANY DATA HERE IS FAKE
                    AND IS USED FOR TESTING PURPOSES
                </span>
            </div>

            <div className="flex min-h-0 flex-1">
                <aside
                    className={cn(
                        'hidden h-full shrink-0 flex-col border-r border-[#eeeeef] bg-white transition-[width] duration-200 lg:flex',
                        collapsed ? 'w-[80px]' : 'w-[232px]',
                    )}
                >
                    <div className="flex h-14 items-center gap-1 px-2">
                        <div className="min-w-0 flex-1">
                            <SidebarBrand collapsed={collapsed} />
                        </div>
                        <button
                            type="button"
                            onClick={() => setCollapsed((value) => !value)}
                            className="flex size-8 shrink-0 items-center justify-center rounded-md text-[#71717a] transition-colors outline-none hover:bg-[#f4f4f5] hover:text-[#09090b] focus-visible:ring-2 focus-visible:ring-[#71717a]/40"
                            aria-label={
                                collapsed
                                    ? 'Expand sidebar'
                                    : 'Collapse sidebar'
                            }
                            aria-expanded={!collapsed}
                        >
                            {collapsed ? (
                                <PanelLeftOpen
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            ) : (
                                <PanelLeftClose
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            )}
                        </button>
                    </div>
                    <SidebarNavigation collapsed={collapsed} />
                </aside>

                <div className="flex min-h-0 min-w-0 flex-1 flex-col">
                    <header className="flex h-16 shrink-0 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                        <div className="flex min-w-0 items-center gap-2">
                            <Sheet
                                open={mobileOpen}
                                onOpenChange={setMobileOpen}
                            >
                                <SheetTrigger asChild>
                                    <button
                                        type="button"
                                        className="flex size-9 items-center justify-center rounded-md border border-[#e4e4e7] bg-white text-[#09090b] outline-none focus-visible:ring-2 focus-visible:ring-[#71717a]/40 lg:hidden"
                                        aria-label="Open navigation menu"
                                    >
                                        <MenuIcon
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </SheetTrigger>
                                <SheetContent
                                    side="left"
                                    className="w-[280px] gap-0 bg-white p-0 sm:max-w-[280px]"
                                >
                                    <SheetHeader className="sr-only">
                                        <SheetTitle>Navigation menu</SheetTitle>
                                        <SheetDescription>
                                            BridgePPL application navigation
                                        </SheetDescription>
                                    </SheetHeader>
                                    <SidebarBrand />
                                    <SidebarNavigation
                                        onNavigate={() => setMobileOpen(false)}
                                    />
                                </SheetContent>
                            </Sheet>
                            <h1 className="truncate text-2xl font-semibold text-[#09090b]">
                                Employees
                            </h1>
                        </div>
                        <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                            <CompanyChip />
                            <AccountChip />
                        </div>
                    </header>

                    <main className="min-h-0 flex-1 overflow-y-auto">
                        {children}
                    </main>
                </div>
            </div>
        </div>
    );
}
