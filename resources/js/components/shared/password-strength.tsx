import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Batas bcrypt: hanya 72 byte pertama yang dibaca, jadi kata sandi lebih panjang ditolak server. */
const MAX_BYTES = 72;

/**
 * Aturan sama persis dengan server (AppServiceProvider::configureDefaults): panjang minimal, huruf besar, huruf kecil,
 * angka, dan simbol. Memakai properti Unicode seperti validator Laravel, supaya huruf beraksen (é) tidak dihitung simbol
 * di layar tetapi ditolak server.
 */
const RULES = [
    { key: 'length', label: 'Minimal 8 karakter', test: (p: string) => (p.match(/./gsu) ?? []).length >= 8 },
    { key: 'upper', label: 'Huruf besar (A–Z)', test: (p: string) => /\p{Lu}/u.test(p) },
    { key: 'lower', label: 'Huruf kecil (a–z)', test: (p: string) => /\p{Ll}/u.test(p) },
    { key: 'number', label: 'Angka (0–9)', test: (p: string) => /\p{N}/u.test(p) },
    { key: 'symbol', label: 'Simbol (! @ # $ %)', test: (p: string) => /[\p{Z}\p{S}\p{P}]/u.test(p) },
] as const;

const LEVELS = [
    { label: 'Sangat lemah', bar: 'bg-danger', text: 'text-danger' },
    { label: 'Lemah', bar: 'bg-warning', text: 'text-warning' },
    { label: 'Cukup', bar: 'bg-warning', text: 'text-warning' },
    { label: 'Baik', bar: 'bg-info', text: 'text-info' },
    { label: 'Kuat', bar: 'bg-success', text: 'text-success' },
] as const;

export function passwordMeetsPolicy(password: string): boolean {
    return RULES.every((r) => r.test(password)) && new TextEncoder().encode(password).length <= MAX_BYTES;
}

/**
 * Meter kekuatan kata sandi: lima segmen terisi satu per satu dengan warna yang berubah halus, plus daftar syarat yang
 * dicentang saat terpenuhi. Daftar syarat membuka dengan animasi begitu pengguna mulai mengetik.
 */
export function PasswordStrength({ value, className }: { value: string; className?: string }) {
    const passed = RULES.map((r) => r.test(value));
    const score = passed.filter(Boolean).length;
    const tooLong = new TextEncoder().encode(value).length > MAX_BYTES;
    const level = score > 0 ? LEVELS[score - 1] : null;
    const typing = value.length > 0;

    return (
        <div className={className}>
            <div className="flex gap-1" aria-hidden="true">
                {LEVELS.map((_, i) => (
                    <span key={i} className="h-1 flex-1 overflow-hidden rounded-full bg-line">
                        {/* Segmen terisi dari kiri; warna mengikuti tingkat kekuatan saat ini. */}
                        <span
                            className={cn(
                                'block h-full origin-left rounded-full transition-[transform,background-color] duration-300 ease-out motion-reduce:transition-none',
                                i < score ? 'scale-x-100' : 'scale-x-0',
                                level?.bar,
                            )}
                            style={{ transitionDelay: i < score ? `${i * 45}ms` : '0ms' }}
                        />
                    </span>
                ))}
            </div>

            <p className="mt-1.5 text-xs" aria-live="polite">
                {tooLong ? (
                    <span className="font-semibold text-danger">Terlalu panjang. Maksimal {MAX_BYTES} karakter.</span>
                ) : level ? (
                    <>
                        <span className="text-ink-2">Kekuatan: </span>
                        <span className={cn('font-semibold transition-colors duration-300 motion-reduce:transition-none', level.text)}>{level.label}</span>
                    </>
                ) : (
                    <span className="text-ink-2">Minimal 8 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</span>
                )}
            </p>

            <div className={cn('grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none', typing ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]')}>
                <ul className="grid min-h-0 grid-cols-2 gap-x-3 gap-y-1 overflow-hidden pt-0.5" aria-label="Syarat kata sandi">
                    {RULES.map((r, i) => (
                        <li
                            key={r.key}
                            className={cn(
                                'flex items-center gap-1.5 pt-1 text-xs transition-colors duration-300 motion-reduce:transition-none',
                                passed[i] ? 'text-success' : 'text-ink-2',
                            )}
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'grid size-3.5 shrink-0 place-items-center rounded-full border transition-[background-color,border-color,transform] duration-300 motion-reduce:transition-none',
                                    passed[i] ? 'scale-110 border-success bg-success text-white' : 'border-line-strong bg-transparent',
                                )}
                            >
                                <Check
                                    className={cn(
                                        'size-2.5 transition-[opacity,transform] duration-200 motion-reduce:transition-none',
                                        passed[i] ? 'scale-100 opacity-100' : 'scale-50 opacity-0',
                                    )}
                                    strokeWidth={3.5}
                                />
                            </span>
                            <span>
                                {r.label}
                                <span className="sr-only">{passed[i] ? ', terpenuhi' : ', belum terpenuhi'}</span>
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}
