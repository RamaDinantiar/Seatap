import * as React from 'react';

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';

function Input({ className, type, ...props }: React.ComponentProps<'input'>) {
    return (
        <input
            type={type}
            data-slot="input"
            className={cn(
                'flex h-11 w-full min-w-0 rounded-[10px] border border-line bg-surface px-3.5 text-[15px] text-ink transition-colors outline-none placeholder:text-ink-3 hover:border-line-strong focus-visible:border-charcoal focus-visible:outline-none disabled:cursor-not-allowed disabled:bg-surface-muted disabled:opacity-70',
                'aria-invalid:border-danger',
                className,
            )}
            {...props}
        />
    );
}

function Textarea({ className, ...props }: React.ComponentProps<'textarea'>) {
    return (
        <textarea
            className={cn(
                'flex min-h-28 w-full rounded-[10px] border border-line bg-surface px-3.5 py-3 text-[15px] text-ink transition-colors outline-none placeholder:text-ink-3 hover:border-line-strong focus-visible:border-charcoal aria-invalid:border-danger',
                className,
            )}
            {...props}
        />
    );
}

// Radix Select tidak menerima value kosong, jadi opsi "" dipetakan ke penanda ini.
const EMPTY = '__kosong__';

type OptionData = { value: string; label: React.ReactNode; disabled?: boolean };

function collectOptions(children: React.ReactNode): OptionData[] {
    const options: OptionData[] = [];

    React.Children.forEach(children, (child) => {
        if (!React.isValidElement<React.ComponentProps<'option'> | { children?: React.ReactNode }>(child)) return;

        if (child.type === 'option') {
            const props = child.props as React.ComponentProps<'option'>;
            options.push({ value: String(props.value ?? props.children ?? ''), label: props.children, disabled: props.disabled });
        } else if (child.type === React.Fragment) {
            options.push(...collectOptions(child.props.children));
        }
    });

    return options;
}

/**
 * Dropdown bertema Seatap dengan API seperti `<select>`: tetap menerima `<option>`
 * sebagai anak dan memanggil `onChange(e)` dengan `e.target.value`, tetapi daftar
 * pilihannya dirender sendiri (bukan menu bawaan OS).
 */
function NativeSelect({
    className,
    children,
    value,
    defaultValue,
    onChange,
    disabled,
    name,
    id,
    required,
    ...props
}: React.ComponentProps<'select'>) {
    const options = collectOptions(children);
    const toKey = (v: unknown) => (v === undefined ? undefined : String(v) === '' ? EMPTY : String(v));

    const handleChange = (key: string) => {
        const next = key === EMPTY ? '' : key;
        const target = { value: next, name: name ?? '' };
        onChange?.({ target, currentTarget: target } as unknown as React.ChangeEvent<HTMLSelectElement>);
    };

    return (
        <Select value={toKey(value)} defaultValue={toKey(defaultValue)} onValueChange={handleChange} disabled={disabled} name={name} required={required}>
            <SelectTrigger
                id={id}
                className={cn('w-full', className)}
                aria-label={props['aria-label']}
                aria-invalid={props['aria-invalid']}
                aria-describedby={props['aria-describedby']}
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent position="popper" align="start">
                {options.map((o) => (
                    <SelectItem key={o.value} value={o.value === '' ? EMPTY : o.value} disabled={o.disabled}>
                        {o.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

export { Input, NativeSelect, Textarea };
