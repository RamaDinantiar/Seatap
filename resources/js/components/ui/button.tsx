import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { Loader2 } from 'lucide-react';
import * as React from 'react';

import { cn } from '@/lib/utils';

// Tombol: Utama, Sekunder, Tersier, Bahaya (UI/UX Brief 4).
const buttonVariants = cva(
    "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-[10px] text-[15px] font-semibold transition-[background-color,color,transform,opacity] duration-150 ease-[cubic-bezier(0.2,0,0,1)] active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 [&_svg]:shrink-0 outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-charcoal",
    {
        variants: {
            variant: {
                default: 'bg-charcoal text-smoke hover:bg-[#3a3a3a]',
                destructive: 'bg-danger text-white hover:bg-[#9a1d14]',
                outline: 'border border-line bg-surface text-ink hover:bg-ice',
                secondary: 'bg-ice text-ink hover:bg-[#e3e6e8]',
                ghost: 'text-ink hover:bg-ice',
                link: 'text-ink underline underline-offset-4 hover:text-ink-2',
                light: 'bg-smoke text-ink hover:bg-white',
            },
            size: {
                default: 'h-10 px-4',
                sm: 'h-8 rounded-lg px-3 text-sm',
                lg: 'h-12 px-6 text-base',
                icon: 'size-10',
                'icon-sm': 'size-8 rounded-lg',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

function Button({
    className,
    variant,
    size,
    asChild = false,
    loading = false,
    children,
    disabled,
    ...props
}: React.ComponentProps<'button'> &
    VariantProps<typeof buttonVariants> & {
        asChild?: boolean;
        loading?: boolean;
    }) {
    const Comp = asChild ? Slot : 'button';

    return (
        <Comp
            data-slot="button"
            className={cn(buttonVariants({ variant, size, className }))}
            disabled={disabled || loading}
            {...props}
        >
            {asChild ? (
                children
            ) : (
                <>
                    {loading && <Loader2 className="animate-spin" />}
                    {children}
                </>
            )}
        </Comp>
    );
}

export { Button, buttonVariants };
