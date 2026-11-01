import { MapPin } from 'lucide-react';
import { useId, useState } from 'react';
import { cn } from '@/lib/utils';

/**
 * Input lokasi dengan saran area bertema Seatap. Pengganti `<datalist>` yang
 * menunya mengikuti gaya bawaan browser.
 */
export function LocationInput({
    value,
    onChange,
    areas,
    className,
    listClassName,
    ...props
}: Omit<React.ComponentProps<'input'>, 'value' | 'onChange' | 'list'> & {
    value: string;
    onChange: (value: string) => void;
    areas: { slug: string; name: string }[];
    listClassName?: string;
}) {
    const listId = useId();
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);

    const query = value.trim().toLowerCase();
    const matches = areas.filter((a) => !query || a.name.toLowerCase().includes(query)).slice(0, 8);
    const showList = open && matches.length > 0 && !(matches.length === 1 && matches[0].name.toLowerCase() === query);

    const pick = (name: string) => {
        onChange(name);
        setOpen(false);
        setActive(-1);
    };

    const onKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setOpen(true);
            setActive((i) => (i + 1) % matches.length);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((i) => (i <= 0 ? matches.length - 1 : i - 1));
        } else if (e.key === 'Enter' && showList && active >= 0) {
            e.preventDefault();
            pick(matches[active].name);
        } else if (e.key === 'Escape') {
            setOpen(false);
        }
    };

    return (
        <>
            <input
                {...props}
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                    setOpen(true);
                    setActive(-1);
                }}
                onFocus={() => setOpen(true)}
                onBlur={() => setOpen(false)}
                onKeyDown={onKeyDown}
                role="combobox"
                aria-autocomplete="list"
                aria-expanded={showList}
                aria-controls={listId}
                aria-activedescendant={showList && active >= 0 ? `${listId}-${active}` : undefined}
                autoComplete="off"
                className={className}
            />
            {showList && (
                <ul
                    data-lenis-prevent
                    id={listId}
                    role="listbox"
                    className={cn(
                        'absolute top-full left-0 z-[1300] mt-2 max-h-[320px] w-full min-w-[260px] animate-in overflow-y-auto rounded-[14px] border border-line bg-surface p-1.5 text-left shadow-pop duration-150 fade-in-0 slide-in-from-top-2',
                        listClassName,
                    )}
                >
                    {matches.map((a, i) => (
                        <li
                            key={a.slug}
                            id={`${listId}-${i}`}
                            role="option"
                            aria-selected={i === active}
                            // mousedown agar terpilih sebelum input kehilangan fokus
                            onMouseDown={(e) => {
                                e.preventDefault();
                                pick(a.name);
                            }}
                            onMouseEnter={() => setActive(i)}
                            className={cn('flex cursor-pointer items-center gap-2.5 rounded-[10px] px-3 py-2.5 text-[15px] text-ink', i === active && 'bg-ice')}
                        >
                            <MapPin className="size-4 shrink-0 text-ink-2" strokeWidth={1.75} />
                            {a.name}
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
