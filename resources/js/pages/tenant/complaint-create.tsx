import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { PhotoPicker, photoError } from '@/components/complaints/photos';
import { Field } from '@/components/shared/field';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

/** Buat keluhan: kategori (chip), judul, deskripsi (PRD CMP-01). */
export default function ComplaintCreate({ categories }: { categories: Option[] }) {
    const form = useForm<{ category: string; title: string; description: string; photos: File[] }>({ category: '', title: '', description: '', photos: [] });

    return (
        <>
            <Head title="Buat keluhan" />
            <Link href="/akun/keluhan" className="inline-flex items-center gap-1 text-sm text-ink-2 hover:text-ink">
                <ChevronLeft className="size-4" /> Keluhan
            </Link>
            <h1 className="mt-3 text-[28px] font-semibold">Buat keluhan</h1>
            <p className="mt-1 text-[15px] text-ink-2">Keluhan otomatis terhubung ke kamar Anda dan langsung diterima pemilik kos.</p>
            <form
                className="mt-6 grid max-w-xl gap-5 rounded-2xl bg-surface p-5 md:p-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/akun/keluhan', { forceFormData: true });
                }}
            >
                <Field label="Kategori" error={form.errors.category}>
                    <div className="flex flex-wrap gap-2" role="radiogroup">
                        {categories.map((c) => (
                            <button
                                key={c.value}
                                type="button"
                                role="radio"
                                aria-checked={form.data.category === c.value}
                                onClick={() => form.setData('category', c.value)}
                                className={cn(
                                    'h-10 rounded-full border px-4 text-sm font-semibold',
                                    form.data.category === c.value ? 'border-charcoal bg-charcoal text-smoke' : 'border-line hover:border-line-strong',
                                )}
                            >
                                {c.label}
                            </button>
                        ))}
                    </div>
                </Field>
                <Field label="Judul" htmlFor="title" error={form.errors.title}>
                    <Input
                        id="title"
                        placeholder="cth: AC bocor"
                        value={form.data.title}
                        onChange={(e) => form.setData('title', e.target.value)}
                        aria-invalid={!!form.errors.title}
                    />
                </Field>
                <Field label="Deskripsi" htmlFor="description" error={form.errors.description} hint="Jelaskan kerusakan dan sejak kapan terjadi.">
                    <Textarea
                        id="description"
                        value={form.data.description}
                        onChange={(e) => form.setData('description', e.target.value)}
                        aria-invalid={!!form.errors.description}
                    />
                </Field>
                <Field label="Foto kerusakan (opsional)" hint="Maksimal 3 foto, masing-masing 5 MB. Hanya Anda dan pemilik kos yang bisa melihatnya.">
                    <PhotoPicker files={form.data.photos} onChange={(files) => form.setData('photos', files)} error={photoError(form.errors as Record<string, string>)} />
                </Field>
                <Button type="submit" size="lg" loading={form.processing}>
                    Kirim keluhan
                </Button>
            </form>
        </>
    );
}
