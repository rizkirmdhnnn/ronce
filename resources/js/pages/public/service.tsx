import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarDays, Clock, MapPin, ShieldCheck } from 'lucide-react';
import { useState } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney, randomKey, todayISO } from '@/lib/format';

type Slot = { time: string; label: string };

type BookingForm = {
    booker_name: string;
    booker_email: string;
    booker_phone: string;
    recipient_name: string;
    package_id: string;
    addon_ids: number[];
    answers: Record<string, string>;
    requested_date: string;
    requested_end_date: string;
    requested_start_time: string;
    requested_end_time: string;
    location: string;
    budget_minor: string;
    target_deadline: string;
    consent: boolean;
    website: string;
    idempotency_key: string;
};

export default function PublicService({
    business,
    service,
    initialDate,
    initialSlots,
    minDate,
    maxDate,
    timezone,
}: {
    business: {
        name: string;
        slug: string;
        tagline: string | null;
        brand_color: string;
        phone: string | null;
        email: string | null;
    };
    service: {
        id: number;
        name: string;
        slug: string;
        description: string | null;
        booking_model: string;
        booking_model_label: string;
        price_display_mode: string;
        price_label: string;
        base_price_minor: number;
        currency: string;
        duration_minutes: number;
        location: string | null;
        cancellation_policy: string | null;
        booking_terms: string | null;
        packages: Array<{
            id: number;
            name: string;
            description: string | null;
            price_minor: number;
            duration_minutes: number | null;
            is_default: boolean;
        }>;
        addons: Array<{
            id: number;
            name: string;
            description: string | null;
            price_minor: number;
        }>;
        form_fields: Array<{
            key: string;
            label: string;
            type: string;
            options: string[] | null;
            required: boolean;
        }>;
    };
    initialDate: string | null;
    initialSlots: Slot[];
    minDate: string;
    maxDate: string;
    timezone: string;
}) {
    const [slots, setSlots] = useState<Slot[]>(initialSlots);
    const [loadingSlots, setLoadingSlots] = useState(false);
    const [slotError, setSlotError] = useState<string | null>(null);

    const defaultPackage = service.packages.find((item) => item.is_default);

    const answers: Record<string, string> = {
        project_title: '',
        brief: '',
        event_name: '',
        expected_guests: '',
    };

    service.form_fields.forEach((field) => {
        answers[field.key] = '';
    });

    const form = useForm<BookingForm>({
        booker_name: '',
        booker_email: '',
        booker_phone: '',
        recipient_name: '',
        package_id: defaultPackage ? String(defaultPackage.id) : '',
        addon_ids: [],
        answers,
        requested_date: initialDate ?? '',
        requested_end_date: '',
        requested_start_time: '',
        requested_end_time: '',
        location: service.location ?? '',
        budget_minor: '',
        target_deadline: '',
        consent: false,
        website: '',
        idempotency_key: randomKey(),
    });

    const loadSlots = async (date: string) => {
        if (!date) return;
        setLoadingSlots(true);
        setSlotError(null);

        try {
            const response = await fetch(
                `/b/${business.slug}/s/${service.slug}/availability?date=${date}`,
                { headers: { Accept: 'application/json' } },
            );

            if (!response.ok) {
                setSlots([]);
                setSlotError('Tidak dapat memuat jadwal. Coba lagi.');
                return;
            }

            const data = await response.json();
            setSlots(data.data?.slots ?? []);
            form.setData('requested_start_time', '');
        } catch {
            setSlots([]);
            setSlotError('Koneksi bermasalah. Coba lagi.');
        } finally {
            setLoadingSlots(false);
        }
    };

    const changeDate = (date: string) => {
        form.setData('requested_date', date);
        if (service.booking_model === 'APPOINTMENT') {
            void loadSlots(date);
        }
    };

    const toggleAddon = (id: number) => {
        form.setData(
            'addon_ids',
            form.data.addon_ids.includes(id)
                ? form.data.addon_ids.filter((item) => item !== id)
                : [...form.data.addon_ids, id],
        );
    };

    const setAnswer = (key: string, value: string) => {
        form.setData('answers', { ...form.data.answers, [key]: value });
    };

    const selectedPackage = service.packages.find(
        (item) => String(item.id) === form.data.package_id,
    );
    const total =
        (selectedPackage?.price_minor ?? service.base_price_minor) +
        service.addons
            .filter((addon) => form.data.addon_ids.includes(addon.id))
            .reduce((sum, addon) => sum + addon.price_minor, 0);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post(`/b/${business.slug}/s/${service.slug}/requests`, {
            preserveScroll: true,
        });
    };

    const isAppointment = service.booking_model === 'APPOINTMENT';
    const isEvent = service.booking_model === 'EVENT_DATE';
    const isProject = service.booking_model === 'PROJECT_QUOTE';

    return (
        <>
            <Head title={`${service.name} — ${business.name}`} />
            <div className="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6">
                <Link
                    href={`/b/${business.slug}`}
                    className="text-sm text-muted-foreground hover:text-primary"
                >
                    ← {business.name}
                </Link>

                <div
                    className="mt-4 rounded-2xl px-6 py-7 text-white"
                    style={{
                        backgroundColor: business.brand_color || '#142b3a',
                    }}
                >
                    <p className="text-xs tracking-[0.18em] text-white/60 uppercase">
                        {service.booking_model_label}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold">
                        {service.name}
                    </h1>
                    {service.description && (
                        <p className="mt-2 text-sm leading-relaxed text-white/75">
                            {service.description}
                        </p>
                    )}
                    <div className="mt-4 flex flex-wrap gap-4 text-xs text-white/70">
                        <span className="inline-flex items-center gap-1">
                            <Clock className="size-3.5" />
                            {service.duration_minutes} menit
                        </span>
                        <span className="inline-flex items-center gap-1">
                            <CalendarDays className="size-3.5" />
                            {service.price_label}
                        </span>
                        <span className="inline-flex items-center gap-1">
                            <MapPin className="size-3.5" />
                            {service.location ?? 'Lokasi dikonfirmasi bisnis'}
                        </span>
                    </div>
                </div>

                <form onSubmit={submit} className="mt-6 space-y-6">
                    <section className="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
                        <h2 className="font-semibold">
                            1. Pilih detail layanan
                        </h2>

                        {service.packages.length > 0 && (
                            <div className="mt-4 space-y-2">
                                <Label>Paket</Label>
                                {service.packages.map((item) => (
                                    <label
                                        key={item.id}
                                        className="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3 transition has-checked:border-primary has-checked:bg-[#e6f7f3]"
                                    >
                                        <input
                                            type="radio"
                                            name="package_id"
                                            value={item.id}
                                            checked={
                                                form.data.package_id ===
                                                String(item.id)
                                            }
                                            onChange={() =>
                                                form.setData(
                                                    'package_id',
                                                    String(item.id),
                                                )
                                            }
                                            className="mt-1"
                                        />
                                        <span className="flex-1">
                                            <span className="block text-sm font-medium">
                                                {item.name}
                                            </span>
                                            {item.description && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.description}
                                                </span>
                                            )}
                                        </span>
                                        <span className="text-sm font-semibold">
                                            {formatMoney(
                                                item.price_minor,
                                                service.currency,
                                            )}
                                        </span>
                                    </label>
                                ))}
                            </div>
                        )}

                        {service.addons.length > 0 && (
                            <div className="mt-4 space-y-2">
                                <Label>Add-on</Label>
                                {service.addons.map((addon) => (
                                    <label
                                        key={addon.id}
                                        className="flex cursor-pointer items-center gap-3 rounded-xl border border-border p-3"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={form.data.addon_ids.includes(
                                                addon.id,
                                            )}
                                            onChange={() =>
                                                toggleAddon(addon.id)
                                            }
                                        />
                                        <span className="flex-1 text-sm">
                                            {addon.name}
                                        </span>
                                        <span className="text-sm font-medium">
                                            +{formatMoney(addon.price_minor)}
                                        </span>
                                    </label>
                                ))}
                            </div>
                        )}

                        {!isProject && (
                            <div className="mt-4 flex items-center justify-between rounded-xl bg-muted px-4 py-3 text-sm">
                                <span className="text-muted-foreground">
                                    Estimasi total
                                </span>
                                <span className="font-semibold">
                                    {formatMoney(total, service.currency)}
                                </span>
                            </div>
                        )}
                    </section>

                    <section className="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
                        <h2 className="font-semibold">
                            2. {isProject ? 'Ceritakan proyek' : 'Pilih jadwal'}
                        </h2>

                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="requested_date">
                                    {isEvent ? 'Tanggal acara' : 'Tanggal'}
                                </Label>
                                <Input
                                    id="requested_date"
                                    type="date"
                                    min={minDate}
                                    max={maxDate}
                                    value={form.data.requested_date}
                                    onChange={(event) =>
                                        changeDate(event.target.value)
                                    }
                                    required={!isProject}
                                />
                                <InputError
                                    message={form.errors.requested_date}
                                />
                            </div>

                            {isEvent && (
                                <div className="grid gap-2">
                                    <Label htmlFor="requested_end_date">
                                        Tanggal selesai{' '}
                                        <span className="font-normal text-muted-foreground">
                                            (opsional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="requested_end_date"
                                        type="date"
                                        min={
                                            form.data.requested_date || minDate
                                        }
                                        max={maxDate}
                                        value={form.data.requested_end_date}
                                        onChange={(event) =>
                                            form.setData(
                                                'requested_end_date',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                            )}

                            {isProject && (
                                <>
                                    <div className="grid gap-2">
                                        <Label>Target selesai</Label>
                                        <Input
                                            type="date"
                                            min={todayISO()}
                                            value={form.data.target_deadline}
                                            onChange={(event) =>
                                                form.setData(
                                                    'target_deadline',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label>Judul proyek</Label>
                                        <Input
                                            value={
                                                form.data.answers.project_title
                                            }
                                            onChange={(event) =>
                                                setAnswer(
                                                    'project_title',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Mis. Video peluncuran produk"
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label>Brief proyek</Label>
                                        <textarea
                                            className="min-h-32 rounded-md border border-input px-3 py-2 text-sm"
                                            value={form.data.answers.brief}
                                            onChange={(event) =>
                                                setAnswer(
                                                    'brief',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Tujuan, cakupan, gaya visual, referensi, dan hal yang perlu kami ketahui."
                                            required
                                        />
                                        <InputError
                                            message={
                                                form.errors['answers.brief']
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Anggaran (Rp)</Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            step={100000}
                                            value={form.data.budget_minor}
                                            onChange={(event) =>
                                                form.setData(
                                                    'budget_minor',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </>
                            )}

                            {isEvent && (
                                <>
                                    <div className="grid gap-2">
                                        <Label>Nama acara</Label>
                                        <Input
                                            value={form.data.answers.event_name}
                                            onChange={(event) =>
                                                setAnswer(
                                                    'event_name',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Perkiraan tamu</Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            value={
                                                form.data.answers
                                                    .expected_guests
                                            }
                                            onChange={(event) =>
                                                setAnswer(
                                                    'expected_guests',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label>Lokasi acara</Label>
                                        <Input
                                            value={form.data.location}
                                            onChange={(event) =>
                                                form.setData(
                                                    'location',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={form.errors.location}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Mulai</Label>
                                        <Input
                                            type="time"
                                            value={
                                                form.data.requested_start_time
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'requested_start_time',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Selesai</Label>
                                        <Input
                                            type="time"
                                            value={form.data.requested_end_time}
                                            onChange={(event) =>
                                                form.setData(
                                                    'requested_end_time',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </>
                            )}
                        </div>

                        {isAppointment && (
                            <div className="mt-5">
                                <Label>Waktu tersedia</Label>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Ditampilkan dalam {timezone}. Jadwal
                                    divalidasi ulang saat submit.
                                </p>
                                {loadingSlots ? (
                                    <p className="mt-3 text-sm text-muted-foreground">
                                        Memuat jadwal…
                                    </p>
                                ) : slots.length === 0 ? (
                                    <p className="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                        Tidak ada slot tersedia pada tanggal
                                        ini. Coba tanggal lain.
                                    </p>
                                ) : (
                                    <div className="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5">
                                        {slots.map((slot) => (
                                            <button
                                                key={slot.time}
                                                type="button"
                                                onClick={() =>
                                                    form.setData(
                                                        'requested_start_time',
                                                        slot.time,
                                                    )
                                                }
                                                className={`rounded-lg border px-2 py-2 text-sm transition ${
                                                    form.data
                                                        .requested_start_time ===
                                                    slot.time
                                                        ? 'border-primary bg-primary text-white'
                                                        : 'border-border bg-white hover:border-primary/40'
                                                }`}
                                            >
                                                {slot.label}
                                            </button>
                                        ))}
                                    </div>
                                )}
                                <InputError
                                    message={form.errors.requested_start_time}
                                />
                                {slotError && (
                                    <p className="mt-2 text-sm text-red-600">
                                        {slotError}
                                    </p>
                                )}
                            </div>
                        )}
                    </section>

                    <section className="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
                        <h2 className="font-semibold">3. Data pemesan</h2>
                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Nama lengkap</Label>
                                <Input
                                    value={form.data.booker_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'booker_name',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.booker_name} />
                            </div>
                            <div className="grid gap-2">
                                <Label>Email</Label>
                                <Input
                                    type="email"
                                    value={form.data.booker_email}
                                    onChange={(event) =>
                                        form.setData(
                                            'booker_email',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.booker_email}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Nomor WhatsApp / telepon</Label>
                                <Input
                                    value={form.data.booker_phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'booker_phone',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.booker_phone}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>
                                    Nama penerima layanan{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (jika berbeda)
                                    </span>
                                </Label>
                                <Input
                                    value={form.data.recipient_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'recipient_name',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        {service.form_fields.length > 0 && (
                            <div className="mt-4 space-y-4 border-t border-border/70 pt-4">
                                {service.form_fields.map((field) => (
                                    <div key={field.key} className="grid gap-2">
                                        <Label>
                                            {field.label}
                                            {field.required && (
                                                <span className="text-red-500">
                                                    {' '}
                                                    *
                                                </span>
                                            )}
                                        </Label>
                                        {field.type === 'TEXTAREA' ? (
                                            <textarea
                                                className="min-h-24 rounded-md border border-input px-3 py-2 text-sm"
                                                value={
                                                    form.data.answers[
                                                        field.key
                                                    ] ?? ''
                                                }
                                                onChange={(event) =>
                                                    setAnswer(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                                required={field.required}
                                            />
                                        ) : field.type === 'SELECT' ? (
                                            <select
                                                className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                                value={
                                                    form.data.answers[
                                                        field.key
                                                    ] ?? ''
                                                }
                                                onChange={(event) =>
                                                    setAnswer(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                                required={field.required}
                                            >
                                                <option value="">Pilih</option>
                                                {(field.options ?? []).map(
                                                    (option) => (
                                                        <option
                                                            key={option}
                                                            value={option}
                                                        >
                                                            {option}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        ) : field.type === 'CHECKBOX' ? (
                                            <input
                                                type="checkbox"
                                                checked={
                                                    form.data.answers[
                                                        field.key
                                                    ] === '1'
                                                }
                                                onChange={(event) =>
                                                    setAnswer(
                                                        field.key,
                                                        event.target.checked
                                                            ? '1'
                                                            : '0',
                                                    )
                                                }
                                            />
                                        ) : (
                                            <Input
                                                type={
                                                    field.type === 'NUMBER'
                                                        ? 'number'
                                                        : field.type === 'DATE'
                                                          ? 'date'
                                                          : 'text'
                                                }
                                                value={
                                                    form.data.answers[
                                                        field.key
                                                    ] ?? ''
                                                }
                                                onChange={(event) =>
                                                    setAnswer(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                                required={field.required}
                                            />
                                        )}
                                        <InputError
                                            message={
                                                form.errors[
                                                    `answers.${field.key}`
                                                ]
                                            }
                                        />
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-6">
                        <label className="flex items-start gap-3 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.consent}
                                onChange={(event) =>
                                    form.setData(
                                        'consent',
                                        event.target.checked,
                                    )
                                }
                                className="mt-1"
                                required
                            />
                            <span>
                                Saya setuju data ini diproses oleh{' '}
                                {business.name} untuk menanggapi permintaan
                                saya. Saya memahami bahwa ini bukan pendaftaran
                                akun dan tidak membuat akun otomatis.
                            </span>
                        </label>
                        <InputError message={form.errors.consent} />
                        <input
                            type="text"
                            name="website"
                            value={form.data.website}
                            onChange={(event) =>
                                form.setData('website', event.target.value)
                            }
                            className="hidden"
                            tabIndex={-1}
                            autoComplete="off"
                            aria-hidden="true"
                        />
                        <InputError
                            message={
                                form.errors.website ??
                                (form.errors as Record<string, string>)
                                    .service ??
                                form.errors.idempotency_key
                            }
                        />

                        <div className="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                <ShieldCheck className="size-4 text-primary" />
                                Tanpa akun. Tautan akses aman akan diberikan
                                setelah submit.
                            </p>
                            <Button
                                type="submit"
                                size="lg"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Mengirim…'
                                    : isProject
                                      ? 'Kirim brief proyek'
                                      : 'Ajukan permintaan'}
                            </Button>
                        </div>
                    </section>
                </form>
            </div>
        </>
    );
}
