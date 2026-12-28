import { useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store, update } from '@/routes/employees';
import type { Employee } from '@/types';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    employee: Employee | null;
    departments: string[];
    employmentTypes: string[];
    statuses: string[];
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

type EmployeeFormData = {
    name: string;
    email: string;
    phone: string;
    position: string;
    department: string;
    employment_type: string;
    status: string;
    hire_date: string;
};

export default function EmployeeFormDialog({
    open,
    onOpenChange,
    employee,
    departments,
    employmentTypes,
    statuses,
}: Props) {
    const form = useForm<EmployeeFormData>({
        name: employee?.name ?? '',
        email: employee?.email ?? '',
        phone: employee?.phone ?? '',
        position: employee?.position ?? '',
        department: employee?.department ?? '',
        employment_type: employee?.employment_type ?? 'full-time',
        status: employee?.status ?? 'active',
        hire_date: employee?.hire_date ?? '',
    });

    const isEditing = employee !== null;

    const handleOpenChange = (nextOpen: boolean) => {
        if (!nextOpen) {
            form.reset();
            form.clearErrors();
        }

        onOpenChange(nextOpen);
    };

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
            },
        };

        if (employee) {
            form.put(update(employee.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-[600px]">
                <DialogHeader>
                    <DialogTitle>
                        {isEditing ? 'Edit Employee' : 'Add Employee'}
                    </DialogTitle>
                    <DialogDescription>
                        {isEditing
                            ? 'Update the details for this team member.'
                            : 'Add a new team member to your organization.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="space-y-5">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="employee-name">Full name</Label>
                            <Input
                                id="employee-name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                placeholder="Jane Doe"
                                autoComplete="name"
                                required
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-email">
                                Email address
                            </Label>
                            <Input
                                id="employee-email"
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                                placeholder="jane@company.com"
                                autoComplete="email"
                                required
                            />
                            <InputError message={form.errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-phone">Phone</Label>
                            <Input
                                id="employee-phone"
                                value={form.data.phone}
                                onChange={(event) =>
                                    form.setData('phone', event.target.value)
                                }
                                placeholder="+1 (555) 000-0000"
                                autoComplete="tel"
                            />
                            <InputError message={form.errors.phone} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-position">Position</Label>
                            <Input
                                id="employee-position"
                                value={form.data.position}
                                onChange={(event) =>
                                    form.setData('position', event.target.value)
                                }
                                placeholder="Product Designer"
                                required
                            />
                            <InputError message={form.errors.position} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-department">
                                Department
                            </Label>
                            <Input
                                id="employee-department"
                                list="employee-department-options"
                                value={form.data.department}
                                onChange={(event) =>
                                    form.setData(
                                        'department',
                                        event.target.value,
                                    )
                                }
                                placeholder="Design"
                                required
                            />
                            <datalist id="employee-department-options">
                                {departments.map((department) => (
                                    <option
                                        key={department}
                                        value={department}
                                    />
                                ))}
                            </datalist>
                            <InputError message={form.errors.department} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-employment-type">
                                Employment type
                            </Label>
                            <Select
                                value={form.data.employment_type}
                                onValueChange={(value) =>
                                    form.setData('employment_type', value)
                                }
                            >
                                <SelectTrigger
                                    id="employee-employment-type"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {employmentTypes.map((type) => (
                                        <SelectItem key={type} value={type}>
                                            {employmentTypeLabels[type] ?? type}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.employment_type} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-status">Status</Label>
                            <Select
                                value={form.data.status}
                                onValueChange={(value) =>
                                    form.setData('status', value)
                                }
                            >
                                <SelectTrigger
                                    id="employee-status"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {statuses.map((status) => (
                                        <SelectItem key={status} value={status}>
                                            {statusLabels[status] ?? status}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.status} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="employee-hire-date">
                                Hire date
                            </Label>
                            <Input
                                id="employee-hire-date"
                                type="date"
                                value={form.data.hire_date}
                                onChange={(event) =>
                                    form.setData(
                                        'hire_date',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.hire_date} />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => handleOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {isEditing ? 'Save changes' : 'Add employee'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
