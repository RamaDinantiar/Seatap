'use client';

import { useEffect, useId, useLayoutEffect, useRef, useState, type ClipboardEvent, type CSSProperties, type KeyboardEvent, type ReactNode } from 'react';

/*
 * OTP Input – kolom kode verifikasi dalam satu berkas (dari 21.dev, teks dialihbahasakan ke Indonesia).
 * Satu <input> asli berada di bawah kotak-kotak, jadi mengetik, Backspace, tempel, dan isi otomatis SMS
 * iOS/Android bekerja secara native; kotak hanya menggambar isinya.
 * Cincin fokus meluncur antar kotak dengan kursor berkedip lembut, digit muncul dengan animasi, kode tempelan
 * mengisi kotak satu per satu. Saat diperiksa kotak berkilau, kode salah bergetar lalu dikosongkan, kode benar
 * melipat kotak menjadi satu pil "Terverifikasi". Tautan kirim ulang menghitung mundur di bawahnya.
 * Gaya disisipkan di bawah, jadi tidak butuh berkas lain.
 */

export type OtpStatus = 'idle' | 'verifying' | 'error' | 'success';

export type OtpInputProps = {
    /** Jumlah kotak */
    length?: number;
    /** Garis kecil di antara kotak: `true` di tengah, angka = setelah sekian kotak */
    separator?: boolean | number;
    /** Hanya angka (papan ketik numerik di ponsel); `false` membolehkan huruf, ditampilkan kapital */
    numeric?: boolean;
    /** Kode: membuat komponen terkendali */
    value?: string;
    /** Kode awal bila tidak terkendali */
    defaultValue?: string;
    onChange?: (code: string) => void;
    /** Dipanggil saat kotak terakhir terisi: diketik, ditempel, atau diisi otomatis */
    onComplete?: (code: string) => void;
    status?: OtpStatus;
    /** Tampil di bawah kotak saat `status` "error" */
    errorMessage?: ReactNode;
    /** Mengosongkan kotak sesaat setelah galat, siap untuk percobaan berikutnya */
    clearOnError?: boolean;
    /** Teks di pil setelah pemeriksaan berhasil */
    successLabel?: string;
    /** Menampilkan "Kirim ulang kode" di bawah kotak setelah hitung mundur selesai */
    onResend?: () => void;
    /** Detik sampai kode boleh dikirim ulang */
    resendIn?: number;
    /** Pusatkan kotak dan baris di bawahnya */
    align?: 'start' | 'center';
    disabled?: boolean;
    autoFocus?: boolean;
    /** Nama kolom untuk pembaca layar */
    label?: string;
    className?: string;
};

/* ---------- Helpers ---------- */

const pad = (n: number) => String(n).padStart(2, '0');
/** "0:24", "1:05:00", "3d 1h" */
const clock = (s: number) => {
    if (s >= 86400) return `${Math.floor(s / 86400)}d ${Math.floor((s % 86400) / 3600)}h`;
    if (s >= 3600) return `${Math.floor(s / 3600)}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`;
    return `${Math.floor(s / 60)}:${pad(s % 60)}`;
};

/** Kode terpanjang yang digambar sebagai kotak: lebih dari itu kotak terlalu kecil dibaca */
const MAX_LENGTH = 24;

/** Angka lebar penuh (１２３) dan Arab-Indic (٤٨٢) dihitung sebagai angka biasa */
const normalize = (text: string) =>
    text
        .normalize('NFKC')
        .replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x660))
        .replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x6f0));

const reduced = () => typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const icons = {
    check: 'M5.5 12.5l4 4L18.5 8',
    alert: 'M12 8v4.5M12 16h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z',
};

export function OtpInput({
    length: lengthProp = 6,
    separator = false,
    numeric = true,
    value,
    defaultValue = '',
    onChange,
    onComplete,
    status = 'idle',
    errorMessage = 'Kode tidak sesuai. Coba lagi.',
    clearOnError = true,
    successLabel = 'Terverifikasi',
    onResend,
    resendIn: resendInProp = 30,
    align = 'start',
    disabled = false,
    autoFocus = false,
    label = 'Kode verifikasi',
    className,
}: OtpInputProps) {
    // Panjang NaN/pecahan dan hitung mundur NaN kembali ke nilai wajar, bukan merusak kolom
    const length = Number.isFinite(lengthProp) ? Math.min(MAX_LENGTH, Math.max(1, Math.floor(lengthProp))) : 6;
    const resendIn = Number.isFinite(resendInProp) && resendInProp > 0 ? Math.floor(resendInProp) : 0;

    /** Hanya karakter yang diizinkan: spasi dan tanda hubung pada tempelan "482 913" dibuang */
    const clean = (text: string) => {
        let out = '';
        for (const ch of normalize(String(text ?? ''))) {
            const c = numeric ? (/[0-9]/.test(ch) ? ch : '') : /[a-z0-9]/i.test(ch) ? ch.toUpperCase() : '';
            if (c && out.length < length) out += c;
        }
        return out;
    };

    const [inner, setInner] = useState(() => clean(defaultValue));
    const code = clean(value ?? inner);
    const [idx, setIdx] = useState(Math.min(code.length, length - 1));
    const [focused, setFocused] = useState(false);
    const [errorShown, setErrorShown] = useState(false);
    const [clearing, setClearing] = useState(false); // kode salah memudar
    const [locked, setLocked] = useState(false); // tidak bisa mengetik di antara getar dan pengosongan
    const [left, setLeft] = useState(resendIn);
    const [announce, setAnnounce] = useState('');

    const input = useRef<HTMLInputElement>(null);
    const slots = useRef<HTMLDivElement>(null);
    const ring = useRef<HTMLSpanElement>(null);
    const pill = useRef<HTMLSpanElement>(null);
    const pillInner = useRef<HTMLSpanElement>(null);
    const boxes = useRef<(HTMLSpanElement | null)[]>([]);
    const timers = useRef<number[]>([]);
    const id = useId();

    // Tiap karakter mengingat kapan ia tiba agar hanya muncul sekali; kode tempelan tiba satu per satu
    const prevCode = useRef(code);
    const stamps = useRef<number[]>([]);
    const delays = useRef<number[]>([]);
    const counter = useRef(0);
    if (prevCode.current !== code) {
        const before = prevCode.current;
        const changed = [...code].map((c, i) => c !== before[i]);
        const first = changed.indexOf(true);
        const bulk = changed.filter(Boolean).length > 1;
        changed.forEach((ch, i) => {
            if (!ch) return;
            stamps.current[i] = ++counter.current;
            delays.current[i] = bulk ? (i - first) * 45 : 0;
        });
        prevCode.current = code;
    }

    // Perubahan nilai dari luar (atau kode yang lebih pendek) menjaga kotak aktif tetap terjangkau
    const active = Math.min(idx, code.length, length - 1);

    const sepAt = separator === true ? Math.floor(length / 2) : typeof separator === 'number' ? separator : 0;
    const busy = status === 'verifying' || status === 'success';
    const readOnly = busy || locked || disabled;
    const showError = status === 'error' && errorShown;
    // Cincin menunjukkan tempat karakter berikutnya: saat fokus, atau di tengah kode
    const showRing = !busy && !disabled && (focused || (code.length > 0 && code.length < length));

    const commit = (next: string, nextIdx: number, user = true) => {
        if (value === undefined) setInner(next);
        if (next !== code) onChange?.(next);
        setIdx(Math.max(0, Math.min(nextIdx, next.length, length - 1)));
        if (!user) return;
        if (errorShown && next.length) setErrorShown(false);
        if (next.length === length && next !== code) onComplete?.(next);
    };

    /* ---------- Input native ---------- */

    const onInput = (el: HTMLInputElement) => {
        if (readOnly) return;
        const raw = el.value;
        const caretRaw = el.selectionStart ?? raw.length;
        const next = clean(raw);
        // Kursor menghitung karakter yang dipertahankan di depannya
        const caret = clean(raw.slice(0, caretRaw)).length;
        if (next === code) {
            el.value = code;
            syncSelection();
            return;
        }
        commit(next, caret);
    };

    const onPaste = (e: ClipboardEvent<HTMLInputElement>) => {
        e.preventDefault();
        if (readOnly) return;
        const text = clean(e.clipboardData.getData('text'));
        if (!text) return;
        // Kode utuh menggantikan semuanya; sebagian ditulis mulai dari kotak aktif
        if (text.length >= length) return commit(text.slice(0, length), length - 1);
        const next = (code.slice(0, active) + text + code.slice(active + text.length)).slice(0, length);
        commit(next, active + text.length);
    };

    const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
        const last = Math.min(code.length, length - 1);
        const moves: Record<string, number> = { ArrowLeft: active - 1, ArrowRight: active + 1, Home: 0, End: last, ArrowUp: 0, ArrowDown: last };
        if (e.key in moves && !e.shiftKey && !e.metaKey) {
            e.preventDefault();
            setIdx(Math.max(0, Math.min(moves[e.key], last)));
        }
    };

    /** Ketukan atau klik memilih kotak di bawah penunjuk, tidak pernah melewati kotak kosong pertama */
    const pick = (x: number) => {
        let i = boxes.current.findIndex((b) => b && x < b.getBoundingClientRect().right + 4);
        if (i < 0) i = length - 1;
        setIdx(Math.min(i, code.length, length - 1));
        requestAnimationFrame(syncSelection);
    };

    // Input asli memilih karakter aktif: mengetik menggantinya dan Backspace menghapusnya
    const syncSelection = () => {
        const el = input.current;
        if (!el || document.activeElement !== el) return;
        const i = Math.min(idx, code.length, length - 1);
        if (i < code.length) el.setSelectionRange(i, i + 1);
        else el.setSelectionRange(i, i);
    };
    useLayoutEffect(syncSelection);

    useEffect(() => {
        if (autoFocus) input.current?.focus({ preventScroll: true });
    }, [autoFocus]);

    /* ---------- Cincin yang meluncur dan pil sukses ---------- */

    useLayoutEffect(() => {
        const r = ring.current;
        const box = boxes.current[active];
        if (r && box) {
            const first = !r.dataset.ready;
            if (first) r.style.transition = 'none';
            r.style.width = `${box.offsetWidth}px`;
            r.style.height = `${box.offsetHeight}px`;
            r.style.transform = `translate(${box.offsetLeft}px, ${box.offsetTop}px)`;
            if (first) {
                r.dataset.ready = '1';
                void r.offsetWidth;
                r.style.transition = '';
            }
        }
        // Pil mulai selebar semua kotak lalu menyusut ke labelnya
        const p = pill.current;
        const s = slots.current;
        if (p && s && pillInner.current) {
            const w = status === 'success' ? pillInner.current.offsetWidth : s.offsetWidth;
            p.style.width = `${w}px`;
            // Label yang lebih lebar dari kotak bergeser kembali ke dalam kolom, tidak menggantung di tepinya
            const root = s.parentElement?.parentElement;
            let shift = 0;
            if (root && w > s.offsetWidth) {
                const box = root.getBoundingClientRect();
                const own = s.getBoundingClientRect();
                const left = own.left + own.width / 2 - w / 2;
                shift = Math.min(Math.max(left, box.left), box.right - w) - left;
            }
            p.style.marginLeft = shift ? `${shift}px` : '';
        }
    });

    // Ponsel diputar, wadah berubah ukuran: cincin dan pil mengikuti
    useEffect(() => {
        const s = slots.current;
        if (!s) return;
        const ro = new ResizeObserver(() => {
            const r = ring.current;
            const box = boxes.current[active];
            if (r && box) {
                r.style.width = `${box.offsetWidth}px`;
                r.style.height = `${box.offsetHeight}px`;
                r.style.transform = `translate(${box.offsetLeft}px, ${box.offsetTop}px)`;
            }
            if (pill.current && status !== 'success') pill.current.style.width = `${s.offsetWidth}px`;
        });
        ro.observe(s);
        return () => ro.disconnect();
    }, [active, status]);

    /* ---------- Status ---------- */

    const prevStatus = useRef(status);
    useEffect(() => {
        const before = prevStatus.current;
        prevStatus.current = status;
        if (status === before) return;
        if (status === 'verifying') setAnnounce('Memeriksa kode');
        if (status === 'success') setAnnounce(successLabel);
        if (status !== 'error') {
            setErrorShown(false);
            return;
        }
        setErrorShown(true);
        setAnnounce(typeof errorMessage === 'string' ? errorMessage : 'Kode tidak sesuai');
        // Getar tenang, lalu kode salah memudar agar percobaan berikutnya mulai bersih
        if (!reduced()) {
            slots.current?.animate(
                [{ transform: 'none' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(5px)' }, { transform: 'translateX(-3px)' }, { transform: 'translateX(2px)' }, { transform: 'none' }],
                { duration: 420, easing: 'ease-out' },
            );
        }
        if (!clearOnError) return;
        setLocked(true);
        timers.current.push(
            window.setTimeout(() => setClearing(true), 700),
            window.setTimeout(() => {
                setClearing(false);
                setLocked(false);
                commit('', 0, false);
            }, 980),
        );
    }, [status]); // eslint-disable-line react-hooks/exhaustive-deps

    useEffect(() => () => timers.current.forEach(clearTimeout), []);

    /* ---------- Hitung mundur kirim ulang ---------- */

    useEffect(() => {
        if (left <= 0) {
            if (onResend && resendIn > 0) setAnnounce('Anda bisa meminta kode baru sekarang');
            return;
        }
        const t = window.setTimeout(() => setLeft((s) => s - 1), 1000);
        return () => clearTimeout(t);
    }, [left]); // eslint-disable-line react-hooks/exhaustive-deps

    const resend = () => {
        onResend?.();
        setLeft(resendIn);
        setAnnounce('Kode baru sedang dikirim');
    };

    /* ---------- Render ---------- */

    const cells: ReactNode[] = [];
    for (let i = 0; i < length; i++) {
        if (sepAt > 0 && sepAt < length && i === sepAt) cells.push(<span key="sep" className="ui-otp__sep" />);
        const ch = code[i];
        cells.push(
            <span
                key={i}
                ref={(el) => {
                    boxes.current[i] = el;
                }}
                className="ui-otp__box"
                data-filled={ch ? '' : undefined}
                style={{ '--i': i } as CSSProperties}
            >
                {ch && (
                    <span key={stamps.current[i]} className="ui-otp__char" style={{ animationDelay: `${delays.current[i] ?? 0}ms` }}>
                        {ch}
                    </span>
                )}
            </span>,
        );
    }

    return (
        <div className={['ui-otp', className].filter(Boolean).join(' ')} data-status={status} data-error={showError || undefined} data-align={align} data-disabled={disabled || undefined}>
            {/* React 19 memindahkan ini ke <head> sekali saja, berapa pun kolom yang dirender */}
            <style href="ui-otp-input" precedence="default">
                {css}
            </style>

            <div className="ui-otp__field">
                <div
                    ref={slots}
                    className="ui-otp__slots"
                    dir="ltr"
                    data-clearing={clearing || undefined}
                    style={{ '--n': length, '--sep-w': sepAt > 0 && sepAt < length ? 'calc(var(--ui-otp-gap) + 10px)' : '0px' } as CSSProperties}
                >
                    {cells}
                    <span ref={ring} className="ui-otp__ring" data-show={showRing || undefined} aria-hidden="true">
                        <span className="ui-otp__caret" data-show={(focused && !code[active] && !readOnly) || undefined} />
                    </span>
                    <span ref={pill} className="ui-otp__pill" aria-hidden="true">
                        <span ref={pillInner} className="ui-otp__pill-inner">
                            <svg viewBox="0 0 24 24" className="ui-otp__check" aria-hidden="true">
                                <path d={icons.check} pathLength={1} />
                            </svg>
                            <span className="ui-otp__pill-text" title={successLabel}>
                                {successLabel}
                            </span>
                        </span>
                    </span>
                    <input
                        ref={input}
                        className="ui-otp__input"
                        type="text"
                        value={code}
                        inputMode={numeric ? 'numeric' : 'text'}
                        pattern={numeric ? '[0-9]*' : undefined}
                        autoComplete="one-time-code"
                        autoCapitalize={numeric ? 'off' : 'characters'}
                        autoCorrect="off"
                        spellCheck={false}
                        enterKeyHint="done"
                        aria-label={`${label}, ${length} ${numeric ? 'digit' : 'karakter'}`}
                        aria-invalid={showError || undefined}
                        aria-describedby={showError ? `${id}-msg` : undefined}
                        disabled={disabled}
                        readOnly={busy || locked}
                        onChange={(e) => onInput(e.currentTarget)}
                        onPaste={onPaste}
                        onKeyDown={onKeyDown}
                        onFocus={() => {
                            setFocused(true);
                            requestAnimationFrame(syncSelection);
                        }}
                        onBlur={() => setFocused(false)}
                        onPointerUp={(e) => pick(e.clientX)}
                        onSelect={(e) => {
                            // Kursor native yang bergeser (tekan lama, seret mouse) kembali ke satu kotak
                            const el = e.currentTarget;
                            const want = active < code.length ? [active, active + 1] : [active, active];
                            if (el.selectionStart !== want[0] || el.selectionEnd !== want[1]) syncSelection();
                        }}
                    />
                </div>
            </div>

            {/* Pesan galat meluncur masuk di bawah dan melipat saat mengetik ulang dimulai */}
            <div className="ui-otp__msg" data-show={showError || undefined}>
                <div className="ui-otp__msg-inner">
                    <p id={`${id}-msg`} className="ui-otp__msg-text">
                        <svg viewBox="0 0 24 24" className="ui-otp__alert" aria-hidden="true">
                            <path d={icons.alert} />
                        </svg>
                        <span>{errorMessage}</span>
                    </p>
                </div>
            </div>

            {onResend && (
                <div className="ui-otp__resend" data-hidden={status === 'success' || undefined}>
                    <span className="ui-otp__resend-q">Belum menerima kode?</span>{' '}
                    {left > 0 ? (
                        <span key="wait" className="ui-otp__swap ui-otp__wait">
                            Kirim ulang dalam{' '}
                            <span className="ui-otp__time">{clock(left)}</span>
                        </span>
                    ) : (
                        <button key="go" type="button" className="ui-otp__swap ui-otp__resend-btn" onClick={resend} disabled={disabled || busy}>
                            Kirim ulang kode
                        </button>
                    )}
                </div>
            )}

            <span className="ui-otp__live" aria-live="polite">
                {announce}
            </span>
        </div>
    );
}

/* ---------- Gaya ---------- */

const css = /* css */ `
/* Warna, ukuran, dan gerak sebagai variabel: timpa di .ui-otp */
.ui-otp {
  --ui-otp-box: 48px;
  --ui-otp-gap: 8px;
  /* Warna mengikuti tema shadcn/ui (token --color-*), dengan cadangan netral bila tidak ada */
  --ui-otp-bg: var(--color-muted, #fafafa);
  --ui-otp-card: var(--color-card, #ffffff);
  --ui-otp-line: var(--color-border, #e4e4e7);
  --ui-otp-line-strong: var(--color-input, #cfcfd4);
  --ui-otp-ink: var(--color-foreground, #171717);
  --ui-otp-text: var(--color-foreground, #404040);
  --ui-otp-muted: var(--color-muted-foreground, #8f8f8f);
  --ui-otp-faint: color-mix(in oklab, var(--color-muted-foreground, #8f8f8f) 50%, transparent);
  --ui-otp-halo: color-mix(in oklab, var(--color-ring, #171717) 12%, transparent);
  --ui-otp-wait: var(--color-muted, #f2f2f3);
  --ui-otp-shine: color-mix(in oklab, var(--color-card, #ffffff) 95%, transparent);
  --ui-otp-danger: var(--color-destructive, #e5484d);
  --ui-otp-danger-line: color-mix(in oklab, var(--color-destructive, #e5484d) 60%, transparent);
  --ui-otp-danger-halo: color-mix(in oklab, var(--color-destructive, #e5484d) 12%, transparent);
  --ui-otp-success: #2f9e5b;
  --ui-otp-accent: var(--color-primary, #2f6bff);
  --ui-otp-focus: color-mix(in oklab, var(--color-ring, #171717) 30%, transparent);
  --ui-otp-ease: cubic-bezier(0.22, 1, 0.36, 1);
  box-sizing: border-box;
  container-type: inline-size;
  display: grid;
  justify-self: stretch; /* ukuran kotak dihitung dari lebarnya sendiri, jadi tidak boleh menyusut mengikuti kotak */
  width: 100%;
  font-family: inherit;
  font-size: 13.5px;
  line-height: 1.45;
  color: var(--ui-otp-text);
  -webkit-font-smoothing: antialiased;
}
.ui-otp *, .ui-otp *::before, .ui-otp *::after { box-sizing: border-box; }
.ui-otp[data-align="center"] { justify-items: center; text-align: center; }
.ui-otp[data-disabled] { opacity: 0.55; }

.ui-otp__field { display: flex; min-width: 0; }
.ui-otp[data-align="center"] .ui-otp__field { justify-content: center; }

/* Kotak mengecil mengikuti wadahnya (ponsel 320px), maksimal --ui-otp-box */
.ui-otp__slots {
  --size: min(var(--ui-otp-box), calc((100cqi - (var(--n) - 1) * var(--ui-otp-gap) - var(--sep-w)) / var(--n)));
  position: relative;
  display: flex;
  align-items: center;
  gap: var(--ui-otp-gap);
}
.ui-otp__box {
  position: relative;
  display: grid;
  place-items: center;
  flex: none;
  width: var(--size);
  height: calc(var(--size) * 1.18);
  overflow: hidden;
  border-radius: calc(var(--size) * 0.24);
  background: var(--ui-otp-bg);
  box-shadow: inset 0 0 0 1px var(--ui-otp-line);
  font-size: calc(var(--size) * 0.46);
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  color: var(--ui-otp-ink);
  transition: box-shadow 220ms ease, background-color 220ms ease, transform 380ms var(--ui-otp-ease), opacity 260ms ease;
}
.ui-otp__box[data-filled] { background: var(--ui-otp-card); box-shadow: inset 0 0 0 1px var(--ui-otp-line-strong); }
.ui-otp__sep { flex: none; width: 10px; height: 2px; border-radius: 1px; background: var(--ui-otp-faint); transition: opacity 200ms ease; }

/* Digit muncul: terangkat sedikit dari blur, tanpa memantul */
.ui-otp__char { display: block; animation: ui-otp-pop 280ms var(--ui-otp-ease) both; }
.ui-otp__slots[data-clearing] .ui-otp__char { animation: ui-otp-out 240ms ease both; animation-delay: calc((var(--n) - var(--i)) * 22ms) !important; }

/* Satu cincin meluncur antar kotak; kursornya berkedip lembut di kotak kosong */
.ui-otp__ring {
  position: absolute;
  top: 0;
  left: 0;
  z-index: 1;
  display: grid;
  place-items: center;
  border-radius: calc(var(--size) * 0.24);
  box-shadow: inset 0 0 0 1.5px var(--ui-otp-ink), 0 0 0 4px var(--ui-otp-halo);
  opacity: 0;
  pointer-events: none;
  transition: transform 260ms var(--ui-otp-ease), width 260ms var(--ui-otp-ease), opacity 180ms ease, box-shadow 220ms ease;
}
.ui-otp__ring[data-show] { opacity: 1; }
.ui-otp__caret { width: 1.5px; height: 40%; border-radius: 1px; background: var(--ui-otp-ink); opacity: 0; }
.ui-otp__caret[data-show] { animation: ui-otp-blink 1.1s ease-in-out infinite; }

/* Input asli berada di atas kotak, tak terlihat: menerima ketukan, tombol, tempel, dan isi otomatis SMS */
.ui-otp__input {
  position: absolute;
  inset: 0;
  z-index: 2;
  width: 100%;
  height: 100%;
  margin: 0;
  padding: 0;
  border: 0;
  outline: none;
  background: transparent;
  color: transparent;
  -webkit-text-fill-color: transparent;
  caret-color: transparent;
  font-size: 16px; /* iOS tidak memperbesar input berukuran 16px ke atas */
  letter-spacing: -1em;
  cursor: text;
  appearance: none;
}
.ui-otp__input::selection { background: transparent; }
.ui-otp__input:-webkit-autofill { -webkit-box-shadow: 0 0 0 100px transparent inset; transition: background-color 9999s; }
.ui-otp__input[readonly], .ui-otp__input:disabled { cursor: default; }
/* Fokus keyboard ditunjukkan cincin; garis tipis ikut membantu pengguna keyboard */
.ui-otp__slots:has(.ui-otp__input:focus-visible) .ui-otp__ring { box-shadow: inset 0 0 0 1.5px var(--ui-otp-ink), 0 0 0 4px var(--ui-otp-halo), 0 0 0 6px var(--ui-otp-focus); }

/* Memeriksa: cahaya lembut melintasi kotak satu per satu */
.ui-otp__box::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(100deg, transparent 20%, var(--ui-otp-shine) 50%, transparent 80%);
  transform: translateX(-120%);
  opacity: 0;
  pointer-events: none;
}
.ui-otp[data-status="verifying"] .ui-otp__box::after { opacity: 1; animation: ui-otp-shimmer 1.3s ease-in-out infinite; animation-delay: calc(var(--i) * 70ms); }
.ui-otp[data-status="verifying"] .ui-otp__box { background: var(--ui-otp-wait); box-shadow: inset 0 0 0 1px var(--ui-otp-line); color: var(--ui-otp-text); }

/* Galat: hanya garis tepi yang memerah */
.ui-otp[data-error] .ui-otp__box { box-shadow: inset 0 0 0 1px var(--ui-otp-danger-line); }
.ui-otp[data-error] .ui-otp__ring { box-shadow: inset 0 0 0 1.5px var(--ui-otp-danger), 0 0 0 4px var(--ui-otp-danger-halo); }
.ui-otp[data-error] .ui-otp__caret { background: var(--ui-otp-danger); }

/* Sukses: kotak bergeser menyatu dan memudar sementara satu bingkai berubah menjadi pil "Terverifikasi" */
.ui-otp__pill {
  position: absolute;
  top: 50%;
  left: 50%;
  z-index: 1;
  display: grid;
  place-items: center;
  height: calc(var(--size) * 1.18);
  overflow: hidden;
  border-radius: calc(var(--size) * 0.24);
  background: var(--ui-otp-card);
  box-shadow: inset 0 0 0 1px var(--ui-otp-line-strong);
  opacity: 0;
  transform: translate(-50%, -50%);
  pointer-events: none;
  transition: width 300ms var(--ui-otp-ease), height 300ms var(--ui-otp-ease), border-radius 300ms var(--ui-otp-ease), opacity 160ms ease 140ms;
}
.ui-otp__pill-inner {
  display: inline-flex;
  max-width: 100cqi; /* label panjang dipersingkat, tidak keluar dari kolom */
  align-items: center;
  gap: 6px;
  padding: 0 15px 0 12px;
  font-size: 14px;
  font-weight: 500;
  line-height: 20px;
  white-space: nowrap;
  color: var(--ui-otp-ink);
  opacity: 0;
  transition: opacity 160ms ease;
}
.ui-otp__pill-text { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
.ui-otp__check { flex: none; width: 17px; height: 17px; fill: none; stroke: var(--ui-otp-success); stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
.ui-otp__check path { stroke-dasharray: 1; stroke-dashoffset: 1; transition: stroke-dashoffset 120ms ease; }
.ui-otp[data-status="success"] .ui-otp__box {
  transform: translateX(calc(((var(--n) - 1) / 2 - var(--i)) * (var(--size) + var(--ui-otp-gap)))) scale(0.7);
  opacity: 0;
  transition: transform 340ms var(--ui-otp-ease), opacity 220ms ease 120ms;
}
.ui-otp[data-status="success"] .ui-otp__sep { opacity: 0; }
/* Pil berhenti di tinggi ringkas, bukan setinggi kotak */
.ui-otp[data-status="success"] .ui-otp__pill {
  height: 36px;
  border-radius: 999px;
  opacity: 1;
  transition: width 460ms var(--ui-otp-ease) 220ms, height 460ms var(--ui-otp-ease) 220ms, border-radius 460ms var(--ui-otp-ease) 220ms, opacity 160ms ease 120ms;
}
.ui-otp[data-status="success"] .ui-otp__pill-inner { opacity: 1; transition: opacity 240ms ease 460ms; }
.ui-otp[data-status="success"] .ui-otp__check path { stroke-dashoffset: 0; transition: stroke-dashoffset 380ms var(--ui-otp-ease) 560ms; }

/* Pesan galat tumbuh di bawah, lalu melipat */
.ui-otp__msg { display: grid; grid-template-rows: 0fr; width: 100%; transition: grid-template-rows 300ms var(--ui-otp-ease); }
.ui-otp__msg[data-show] { grid-template-rows: 1fr; }
.ui-otp__msg-inner { min-height: 0; overflow: hidden; }
.ui-otp__msg-text {
  margin: 0;
  overflow-wrap: anywhere;
  padding-top: 10px;
  font-size: 13px;
  text-wrap: balance;
  color: var(--ui-otp-text);
  opacity: 0;
  transform: translateY(-4px);
  transition: opacity 200ms ease, transform 300ms var(--ui-otp-ease);
}
.ui-otp__msg[data-show] .ui-otp__msg-text { opacity: 1; transform: none; transition-delay: 60ms; }
/* Ikon sebaris, jadi pesan yang membungkus tetap rata tengah dengannya */
.ui-otp__alert { display: inline-block; width: 15px; height: 15px; margin-right: 6px; vertical-align: -3px; fill: none; stroke: var(--ui-otp-danger); stroke-width: 2; stroke-linecap: round; }

/* Kirim ulang: hitung mundur yang berubah menjadi tombol */
.ui-otp__resend { margin-top: 14px; font-size: 13px; font-variant-numeric: tabular-nums; color: var(--ui-otp-muted); transition: opacity 220ms ease; }
.ui-otp__resend[data-hidden] { opacity: 0; visibility: hidden; transition: opacity 220ms ease, visibility 0s 220ms; }
.ui-otp__swap { display: inline-block; animation: ui-otp-in 260ms var(--ui-otp-ease) both; }
.ui-otp__wait { color: var(--ui-otp-text); }
.ui-otp__time { display: inline-block; min-width: 3.4ch; text-align: left; }
.ui-otp__resend-btn {
  position: relative;
  margin: 0;
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  font-weight: 600;
  color: var(--ui-otp-ink);
  cursor: pointer;
}
.ui-otp__resend-btn::before { content: ""; position: absolute; inset: -6px -8px; border-radius: 8px; }
.ui-otp__resend-btn:hover { text-decoration: underline; text-underline-offset: 3px; }
.ui-otp__resend-btn:focus-visible { outline: 2px solid var(--ui-otp-focus); outline-offset: 3px; border-radius: 4px; }
.ui-otp__resend-btn:disabled { color: var(--ui-otp-muted); cursor: default; text-decoration: none; }
.ui-otp__live { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }

@keyframes ui-otp-pop { from { opacity: 0; transform: translateY(4px) scale(0.7); filter: blur(3px); } to { opacity: 1; transform: none; filter: none; } }
@keyframes ui-otp-out { to { opacity: 0; transform: translateY(-4px) scale(0.8); filter: blur(2px); } }
@keyframes ui-otp-blink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }
@keyframes ui-otp-shimmer { 0% { transform: translateX(-120%); } 55%, 100% { transform: translateX(120%); } }
@keyframes ui-otp-in { from { opacity: 0; transform: translateY(3px); filter: blur(2px); } to { opacity: 1; transform: none; filter: none; } }

/* Wadah sempit (ponsel): jarak lebih rapat, pertanyaan sebelum "Kirim ulang" hilang lebih dulu */
@container (max-width: 360px) {
  .ui-otp__slots { --ui-otp-gap: 6px; }
  .ui-otp__sep { width: 8px; }
}
@container (max-width: 250px) {
  .ui-otp__resend-q { display: none; }
}
/* Layar sentuh: target Kirim ulang lebih besar */
@media (hover: none) and (pointer: coarse) {
  .ui-otp__resend-btn::before { inset: -11px -12px; }
}
@media (prefers-reduced-motion: reduce) {
  .ui-otp *, .ui-otp *::before, .ui-otp *::after { animation: none !important; transition: none !important; }
  .ui-otp__caret[data-show] { opacity: 1; }
}

/* Mode gelap: mengikuti kelas .dark atau data-theme="dark" di leluhur mana pun, mis. <html> */
:where(.dark, [data-theme="dark"]) .ui-otp {
  /* Tema mengurus sisanya; mode gelap hanya menjaga warna galat dan sukses tetap terbaca */
  --ui-otp-danger: #ff6369;
  --ui-otp-danger-line: rgba(255, 99, 105, 0.55);
  --ui-otp-danger-halo: rgba(255, 99, 105, 0.14);
  --ui-otp-success: #4cc38a;
  --ui-otp-shine: rgba(255, 255, 255, 0.07);
}
`;
