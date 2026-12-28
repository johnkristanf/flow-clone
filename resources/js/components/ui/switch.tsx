import * as React from 'react';

import { cn } from '@/lib/utils';

type SwitchProps = Omit<React.ComponentProps<'button'>, 'onChange'> & {
    checked?: boolean;
    onCheckedChange?: (checked: boolean) => void;
};

function Switch({
    className,
    checked = false,
    onCheckedChange,
    onClick,
    ...props
}: SwitchProps) {
    return (
        <button
            type="button"
            role="switch"
            data-slot="switch"
            data-state={checked ? 'checked' : 'unchecked'}
            aria-checked={checked}
            className={cn(
                'peer inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full border border-input bg-muted shadow-xs transition-colors outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:border-primary data-[state=checked]:bg-primary',
                className,
            )}
            onClick={(event) => {
                onClick?.(event);
                onCheckedChange?.(!checked);
            }}
            {...props}
        >
            <span
                data-slot="switch-thumb"
                className="pointer-events-none block size-4 translate-x-0.5 rounded-full bg-background shadow-sm transition-transform data-[state=checked]:translate-x-4"
                data-state={checked ? 'checked' : 'unchecked'}
            />
        </button>
    );
}

export { Switch };
