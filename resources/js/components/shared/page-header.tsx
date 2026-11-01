import type { ReactNode } from 'react';

/** Judul (H1), satu kalimat keterangan, lalu filter/aksi di kanan (UI/UX Brief 5). */
export function PageHeader({ title, description, actions }: { title: ReactNode; description?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div className="min-w-0">
                <h1 className="text-[28px] leading-[1.1] font-semibold md:text-[32px]">{title}</h1>
                {description && <p className="mt-1.5 text-[15px] text-ink-2">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function Panel({ children, className = '', title, action }: { children: ReactNode; className?: string; title?: ReactNode; action?: ReactNode }) {
    return (
        <section className={`min-w-0 rounded-2xl bg-surface p-5 md:p-6 ${className}`}>
            {(title || action) && (
                <div className="mb-4 flex items-center justify-between gap-3">
                    {title && <h2 className="text-lg font-semibold md:text-xl">{title}</h2>}
                    {action}
                </div>
            )}
            {children}
        </section>
    );
}
