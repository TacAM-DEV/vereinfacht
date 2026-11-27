import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';

import { cn } from '@/utils/shadcn';

const badgeVariants = cva(
    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-slate-950 focus:ring-offset-2',
    {
        variants: {
            variant: {
                default: 'bg-slate-900 text-slate-50 hover:bg-slate-900/80',
                primary: ' bg-blue-500 text-white-solid hover:bg-blue-500/80',
                secondary: 'bg-slate-100 text-slate-900 hover:bg-slate-100/80',
                destructive: 'bg-red-500 text-slate-50 hover:bg-red-500/80',
                success: 'bg-bgSuccessSoft text-textPrimary',
                warning: 'bg-bgWarningSoft text-textPrimary',
                danger: 'bg-bgErrorSoft text-textPrimary',
                muted: 'bg-bgSurfaceSolidMuted text-textPrimary',
            },
            size: {
                sm: 'text-xs leading-4',
                md: 'text-sm leading-5',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'md',
        },
    },
);

export interface BadgeProps
    extends
        React.HTMLAttributes<HTMLDivElement>,
        VariantProps<typeof badgeVariants> {
    icon?: React.ReactNode;
}

function Badge({
    className,
    variant,
    size,
    icon,
    children,
    ...props
}: BadgeProps) {
    return (
        <div
            className={cn(badgeVariants({ variant, size }), className)}
            {...props}
        >
            {icon && <span className="shrink-0">{icon}</span>}
            {children}
        </div>
    );
}

export { Badge, badgeVariants };
