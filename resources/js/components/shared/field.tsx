import { CircleAlert } from 'lucide-react';
import { cloneElement, isValidElement, type ReactElement, type ReactNode, useId } from 'react';
import { cn } from '@/lib/utils';
import { parseMoney } from '@/lib/format';
import { Input } from '@/components/ui/input';

/** Label di atas, bantuan di bawah, galat merah dengan ikon (UI/UX Brief 4). */
export function Field({
    label,
    hint,
    error,
    children,
    className,
    htmlFor,
    aside,
}: {
    label?: ReactNode;
    hint?: ReactNode;
    error?: string;
    children: ReactNode;
    className?: string;
    htmlFor?: string;
    aside?: ReactNode;
}) {
    // Sambungkan label, bantuan, dan galat ke kolom isian (WCAG 1.3.1 / 4.1.2) tanpa harus menulis id di setiap form:
    // bila anak tunggalnya komponen isian (bukan elemen HTML pembungkus seperti <div>), beri id otomatis.
    const autoId = useId();
    const messageId = `${autoId}-pesan`;
    const control = isValidElement(children) && typeof children.type !== 'string' ? (children as ReactElement<Record<string, unknown>>) : null;
    const controlId = htmlFor ?? (control ? ((control.props.id as string | undefined) ?? autoId) : undefined);
    const content = control
        ? cloneElement(control, {
              id: controlId,
              'aria-describedby': (error || hint) && !control.props['aria-describedby'] ? messageId : control.props['aria-describedby'],
              'aria-invalid': control.props['aria-invalid'] ?? (error ? true : undefined),
          })
        : children;

    return (
        <div className={cn('grid content-start gap-1.5', className)}>
            {(label || aside) && (
                <div className="flex items-center justify-between gap-2">
                    {label && (
                        <label htmlFor={controlId} className="text-[13px] font-semibold text-ink">
                            {label}
                        </label>
                    )}
                    {aside}
                </div>
            )}
            {content}
            {error ? (
                <p id={messageId} className="flex items-start gap-1.5 text-[13px] text-danger" role="alert" aria-live="polite">
                    <CircleAlert className="mt-px size-3.5 shrink-0" />
                    {error}
                </p>
            ) : (
                hint && (
                    <p id={messageId} className="text-[13px] text-ink-2">
                        {hint}
                    </p>
                )
            )}
        </div>
    );
}

/** Input uang: prefiks Rp, format ribuan otomatis, keyboard angka di HP. */
export function MoneyInput({
    value,
    onChange,
    id,
    invalid,
    placeholder,
}: {
    value: number | '';
    onChange: (value: number) => void;
    id?: string;
    invalid?: boolean;
    placeholder?: string;
}) {
    const generated = useId();

    return (
        <div className="relative">
            <span className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-[15px] font-medium text-ink-2">Rp</span>
            <Input
                id={id ?? generated}
                inputMode="numeric"
                className="pl-10 tabular"
                aria-invalid={invalid || undefined}
                placeholder={placeholder ?? '0'}
                value={value === '' || value === 0 ? '' : value.toLocaleString('id-ID')}
                onChange={(e) => onChange(parseMoney(e.target.value))}
            />
        </div>
    );
}
