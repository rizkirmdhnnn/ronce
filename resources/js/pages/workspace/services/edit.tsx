import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CurrentWorkspace } from '@/types';

type PackageRow = {
    name: string;
    description: string;
    price_minor: number;
    duration_minutes: number | string;
    is_default: boolean;
};
type AddonRow = {
    name: string;
    description: string;
    price_minor: number;
};
type FieldRow = {
    key: string;
    label: string;
    type: string;
    is_required: boolean;
    options_text: string;
};
type AvailabilityRow = {
    day_of_week: number;
    start_time: string;
    end_time: string;
};

type ServiceForm = {
    name: string;
    description: string;
    category: string;
    booking_model: string;
    price_display_mode: string;
    base_price_minor: number;
    duration_minutes: number;
    slot_interval_minutes: number;
    buffer_before_minutes: number;
    buffer_after_minutes: number;
    min_lead_time_hours: number;
    max_booking_days_ahead: number;
    instant_confirmation: boolean;
    deposit_percent: number;
    location: string;
    cancellation_policy: string;
    booking_terms: string;
    packages: PackageRow[];
    addons: AddonRow[];
    form_fields: FieldRow[];
    availability: AvailabilityRow[];
};

const dayLabels = [
    'Minggu',
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
];

const defaultAvailability = [1, 2, 3, 4, 5, 6].map((day) => ({
    day_of_week: day,
    start_time: '09:00',
    end_time: '17:00',
}));

export default function ServiceEdit({
    service,
    bookingModels,
    priceModes,
    fieldTypes,
    timezones,
}: {
    service: {
        id: number;
        name: string;
        slug: string;
        description: string | null;
        category: string | null;
        status: string;
        booking_model: string;
        price_display_mode: string;
        base_price_minor: number;
        duration_minutes: number;
        slot_interval_minutes: number;
        buffer_before_minutes: number;
        buffer_after_minutes: number;
        min_lead_time_hours: number;
        max_booking_days_ahead: number;
        instant_confirmation: boolean;
        deposit_percent: number;
        location: string | null;
        cancellation_policy: string | null;
        booking_terms: string | null;
        packages: Array<{
            name: string;
            description: string | null;
            price_minor: number;
            duration_minutes: number | null;
            is_default: boolean;
        }>;
        addons: Array<{
            name: string;
            description: string | null;
            price_minor: number;
        }>;
        form_fields: Array<{
            key: string;
            label: string;
            type: string;
            is_required: boolean;
            options: string[] | null;
        }>;
        availability_rules: Array<{
            day_of_week: number;
            start_time: string;
            end_time: string;
        }>;
    } | null;
    bookingModels: Array<{ value: string; label: string }>;
    priceModes: Array<{ value: string; label: string }>;
    fieldTypes: Array<{ value: string; label: string }>;
    timezones: string[];
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const canPublish =
        permissions.includes('service.publish') || permissions.includes('*');

    const form = useForm<ServiceForm>({
        name: service?.name ?? '',
        description: service?.description ?? '',
        category: service?.category ?? '',
        booking_model: service?.booking_model ?? 'APPOINTMENT',
        price_display_mode: service?.price_display_mode ?? 'FIXED',
        base_price_minor: service?.base_price_minor ?? 0,
        duration_minutes: service?.duration_minutes ?? 60,
        slot_interval_minutes: service?.slot_interval_minutes ?? 60,
        buffer_before_minutes: service?.buffer_before_minutes ?? 0,
        buffer_after_minutes: service?.buffer_after_minutes ?? 0,
        min_lead_time_hours: service?.min_lead_time_hours ?? 2,
        max_booking_days_ahead: service?.max_booking_days_ahead ?? 90,
        instant_confirmation: service?.instant_confirmation ?? false,
        deposit_percent: service?.deposit_percent ?? 0,
        location: service?.location ?? '',
        cancellation_policy: service?.cancellation_policy ?? '',
        booking_terms: service?.booking_terms ?? '',
        packages:
            service?.packages.map((item) => ({
                name: item.name,
                description: item.description ?? '',
                price_minor: item.price_minor,
                duration_minutes: item.duration_minutes ?? '',
                is_default: item.is_default,
            })) ?? [],
        addons:
            service?.addons.map((item) => ({
                name: item.name,
                description: item.description ?? '',
                price_minor: item.price_minor,
            })) ?? [],
        form_fields:
            service?.form_fields.map((item) => ({
                key: item.key,
                label: item.label,
                type: item.type,
                is_required: item.is_required,
                options_text: (item.options ?? []).join('\n'),
            })) ?? [],
        availability: service?.availability_rules.length
            ? service.availability_rules.map((rule) => ({
                  day_of_week: rule.day_of_week,
                  start_time: rule.start_time.slice(0, 5),
                  end_time: rule.end_time.slice(0, 5),
              }))
            : defaultAvailability,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (service) {
            form.patch(`${base}/services/${service.id}`, {
                preserveScroll: true,
            });
        } else {
            form.post(`${base}/services`, { preserveScroll: true });
        }
    };

    const action = (path: string, message: string) => {
        if (!service || !confirm(message)) return;
        router.post(
            `${base}/services/${service.id}/${path}`,
            {},
            { preserveScroll: true },
        );
    };

    const isAppointment = form.data.booking_model === 'APPOINTMENT';

    return (
        <>
            <Head title={service ? service.name : 'Layanan baru'} />
            <div className="mx-auto w-full max-w-5xl p-4 sm:p-6">
                <PageHeader
                    eyebrow="Layanan"
                    title={service ? service.name : 'Layanan baru'}
                    description={
                        service
                            ? `Status ${service.status}. Perubahan katalog tidak mengubah snapshot permintaan/booking lama.`
                            : 'Layanan disimpan sebagai draf sampai Anda menerbitkannya.'
                    }
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={`${base}/services`}>Kembali</Link>
                            </Button>
                            {service && canPublish && (
                                <>
                                    {service.status !== 'PUBLISHED' ? (
                                        <Button
                                            onClick={() =>
                                                action(
                                                    'publish',
                                                    'Terbitkan layanan ini?',
                                                )
                                            }
                                        >
                                            Terbitkan
                                        </Button>
                                    ) : (
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                action(
                                                    'unpublish',
                                                    'Tarik layanan dari halaman publik?',
                                                )
                                            }
                                        >
                                            Tarik dari publik
                                        </Button>
                                    )}
                                    <StatusBadge status={service.status} />
                                </>
                            )}
                        </>
                    }
                />

                <form onSubmit={submit} className="mt-6 space-y-6">
                    <Panel title="Informasi dasar">
                        <div className="grid gap-4 p-5 sm:grid-cols-2">
                            <div className="grid gap-2 sm:col-span-2">
                                <Label>Nama layanan</Label>
                                <Input
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Kategori</Label>
                                <Input
                                    value={form.data.category}
                                    onChange={(event) =>
                                        form.setData(
                                            'category',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Fotografi, video, acara"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Model booking</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.booking_model}
                                    onChange={(event) =>
                                        form.setData(
                                            'booking_model',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {bookingModels.map((model) => (
                                        <option
                                            key={model.value}
                                            value={model.value}
                                        >
                                            {model.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label>Deskripsi publik</Label>
                                <textarea
                                    className="min-h-28 rounded-md border border-input px-3 py-2 text-sm"
                                    value={form.data.description}
                                    onChange={(event) =>
                                        form.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Tampil di halaman publik hanya jika layanan diterbitkan."
                                />
                            </div>
                        </div>
                    </Panel>

                    <Panel title="Harga & durasi">
                        <div className="grid gap-4 p-5 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label>Tampilan harga</Label>
                                <select
                                    className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    value={form.data.price_display_mode}
                                    onChange={(event) =>
                                        form.setData(
                                            'price_display_mode',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {priceModes.map((mode) => (
                                        <option
                                            key={mode.value}
                                            value={mode.value}
                                        >
                                            {mode.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Harga dasar (Rp)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step={1000}
                                    value={form.data.base_price_minor}
                                    onChange={(event) =>
                                        form.setData(
                                            'base_price_minor',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Durasi (menit)</Label>
                                <Input
                                    type="number"
                                    min={15}
                                    value={form.data.duration_minutes}
                                    onChange={(event) =>
                                        form.setData(
                                            'duration_minutes',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                            </div>
                            {isAppointment && (
                                <>
                                    <div className="grid gap-2">
                                        <Label>Interval slot (menit)</Label>
                                        <Input
                                            type="number"
                                            min={15}
                                            value={
                                                form.data.slot_interval_minutes
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'slot_interval_minutes',
                                                    Number(event.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Buffer setelah (menit)</Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            value={
                                                form.data.buffer_after_minutes
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'buffer_after_minutes',
                                                    Number(event.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Minimal lead time (jam)</Label>
                                        <Input
                                            type="number"
                                            min={0}
                                            value={
                                                form.data.min_lead_time_hours
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'min_lead_time_hours',
                                                    Number(event.target.value),
                                                )
                                            }
                                        />
                                    </div>
                                </>
                            )}
                            <div className="grid gap-2">
                                <Label>Horizon booking (hari)</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={form.data.max_booking_days_ahead}
                                    onChange={(event) =>
                                        form.setData(
                                            'max_booking_days_ahead',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Deposit (%)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    max={100}
                                    value={form.data.deposit_percent}
                                    onChange={(event) =>
                                        form.setData(
                                            'deposit_percent',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Lokasi default</Label>
                                <Input
                                    value={form.data.location}
                                    onChange={(event) =>
                                        form.setData(
                                            'location',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Studio / area layanan"
                                />
                            </div>
                            {isAppointment && (
                                <label className="flex items-center gap-2 text-sm sm:col-span-3">
                                    <input
                                        type="checkbox"
                                        checked={form.data.instant_confirmation}
                                        onChange={(event) =>
                                            form.setData(
                                                'instant_confirmation',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    Konfirmasi instan untuk slot janji temu
                                    (default aman: nonaktif)
                                </label>
                            )}
                        </div>
                    </Panel>

                    <Panel
                        title="Paket"
                        actions={
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    form.setData('packages', [
                                        ...form.data.packages,
                                        {
                                            name: '',
                                            description: '',
                                            price_minor: 0,
                                            duration_minutes: '',
                                            is_default:
                                                form.data.packages.length === 0,
                                        },
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Paket
                            </Button>
                        }
                    >
                        <div className="space-y-3 p-5">
                            {form.data.packages.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada paket. Pelanggan memakai harga
                                    dasar layanan.
                                </p>
                            )}
                            {form.data.packages.map((item, index) => (
                                <div
                                    key={index}
                                    className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_130px_130px_auto_36px]"
                                >
                                    <Input
                                        placeholder="Nama paket"
                                        value={item.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'packages',
                                                form.data.packages.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  name: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min={0}
                                        step={1000}
                                        placeholder="Harga"
                                        value={item.price_minor}
                                        onChange={(event) =>
                                            form.setData(
                                                'packages',
                                                form.data.packages.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  price_minor:
                                                                      Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min={15}
                                        placeholder="Durasi"
                                        value={item.duration_minutes}
                                        onChange={(event) =>
                                            form.setData(
                                                'packages',
                                                form.data.packages.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  duration_minutes:
                                                                      event
                                                                          .target
                                                                          .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <label className="flex items-center gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={item.is_default}
                                            onChange={(event) =>
                                                form.setData(
                                                    'packages',
                                                    form.data.packages.map(
                                                        (current, i) =>
                                                            i === index
                                                                ? {
                                                                      ...current,
                                                                      is_default:
                                                                          event
                                                                              .target
                                                                              .checked,
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                        />
                                        Default
                                    </label>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            form.setData(
                                                'packages',
                                                form.data.packages.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <Panel
                        title="Add-on"
                        actions={
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    form.setData('addons', [
                                        ...form.data.addons,
                                        {
                                            name: '',
                                            description: '',
                                            price_minor: 0,
                                        },
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Add-on
                            </Button>
                        }
                    >
                        <div className="space-y-3 p-5">
                            {form.data.addons.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Tambahkan opsi tambahan seperti cetak album
                                    atau jam tambahan.
                                </p>
                            )}
                            {form.data.addons.map((item, index) => (
                                <div
                                    key={index}
                                    className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_150px_36px]"
                                >
                                    <Input
                                        placeholder="Nama add-on"
                                        value={item.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'addons',
                                                form.data.addons.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  name: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min={0}
                                        step={1000}
                                        placeholder="Harga"
                                        value={item.price_minor}
                                        onChange={(event) =>
                                            form.setData(
                                                'addons',
                                                form.data.addons.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  price_minor:
                                                                      Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            form.setData(
                                                'addons',
                                                form.data.addons.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <Panel
                        title="Pertanyaan tambahan"
                        description="Jawaban pelanggan disimpan sebagai bagian dari permintaan."
                        actions={
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    form.setData('form_fields', [
                                        ...form.data.form_fields,
                                        {
                                            key: '',
                                            label: '',
                                            type: 'TEXT',
                                            is_required: false,
                                            options_text: '',
                                        },
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Pertanyaan
                            </Button>
                        }
                    >
                        <div className="space-y-3 p-5">
                            {form.data.form_fields.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada pertanyaan khusus.
                                </p>
                            )}
                            {form.data.form_fields.map((field, index) => (
                                <div
                                    key={index}
                                    className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[120px_1fr_130px_120px_auto]"
                                >
                                    <Input
                                        placeholder="key"
                                        value={field.key}
                                        onChange={(event) =>
                                            form.setData(
                                                'form_fields',
                                                form.data.form_fields.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  key: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        placeholder="Label pertanyaan"
                                        value={field.label}
                                        onChange={(event) =>
                                            form.setData(
                                                'form_fields',
                                                form.data.form_fields.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  label: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <select
                                        className="h-9 rounded-md border border-input bg-white px-2 text-sm"
                                        value={field.type}
                                        onChange={(event) =>
                                            form.setData(
                                                'form_fields',
                                                form.data.form_fields.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  type: event
                                                                      .target
                                                                      .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    >
                                        {fieldTypes.map((type) => (
                                            <option
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </option>
                                        ))}
                                    </select>
                                    <label className="flex items-center gap-2 text-xs">
                                        <input
                                            type="checkbox"
                                            checked={field.is_required}
                                            onChange={(event) =>
                                                form.setData(
                                                    'form_fields',
                                                    form.data.form_fields.map(
                                                        (current, i) =>
                                                            i === index
                                                                ? {
                                                                      ...current,
                                                                      is_required:
                                                                          event
                                                                              .target
                                                                              .checked,
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                        />
                                        Wajib
                                    </label>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            form.setData(
                                                'form_fields',
                                                form.data.form_fields.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                    {field.type === 'SELECT' && (
                                        <textarea
                                            className="min-h-16 rounded-md border border-input px-3 py-2 text-sm sm:col-span-5"
                                            placeholder="Opsi, satu per baris"
                                            value={field.options_text}
                                            onChange={(event) =>
                                                form.setData(
                                                    'form_fields',
                                                    form.data.form_fields.map(
                                                        (current, i) =>
                                                            i === index
                                                                ? {
                                                                      ...current,
                                                                      options_text:
                                                                          event
                                                                              .target
                                                                              .value,
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <Panel
                        title="Jam operasional"
                        description="Slot dihasilkan dari jam ini, lalu benturan jadwal diperiksa ulang saat submit dan konfirmasi."
                        actions={
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    form.setData('availability', [
                                        ...form.data.availability,
                                        {
                                            day_of_week: 1,
                                            start_time: '09:00',
                                            end_time: '17:00',
                                        },
                                    ])
                                }
                            >
                                <Plus className="size-4" /> Hari
                            </Button>
                        }
                    >
                        <div className="space-y-3 p-5">
                            {form.data.availability.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Tanpa jam operasional, layanan janji temu
                                    tidak akan menampilkan slot.
                                </p>
                            )}
                            {form.data.availability.map((rule, index) => (
                                <div
                                    key={index}
                                    className="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_150px_150px_36px]"
                                >
                                    <select
                                        className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                        value={rule.day_of_week}
                                        onChange={(event) =>
                                            form.setData(
                                                'availability',
                                                form.data.availability.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  day_of_week:
                                                                      Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    >
                                        {dayLabels.map((label, value) => (
                                            <option key={label} value={value}>
                                                {label}
                                            </option>
                                        ))}
                                    </select>
                                    <Input
                                        type="time"
                                        value={rule.start_time}
                                        onChange={(event) =>
                                            form.setData(
                                                'availability',
                                                form.data.availability.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  start_time:
                                                                      event
                                                                          .target
                                                                          .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Input
                                        type="time"
                                        value={rule.end_time}
                                        onChange={(event) =>
                                            form.setData(
                                                'availability',
                                                form.data.availability.map(
                                                    (current, i) =>
                                                        i === index
                                                            ? {
                                                                  ...current,
                                                                  end_time:
                                                                      event
                                                                          .target
                                                                          .value,
                                                              }
                                                            : current,
                                                ),
                                            )
                                        }
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            form.setData(
                                                'availability',
                                                form.data.availability.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <Panel title="Kebijakan">
                        <div className="grid gap-4 p-5 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label>Kebijakan pembatalan</Label>
                                <textarea
                                    className="min-h-28 rounded-md border border-input px-3 py-2 text-sm"
                                    value={form.data.cancellation_policy}
                                    onChange={(event) =>
                                        form.setData(
                                            'cancellation_policy',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Syarat booking</Label>
                                <textarea
                                    className="min-h-28 rounded-md border border-input px-3 py-2 text-sm"
                                    value={form.data.booking_terms}
                                    onChange={(event) =>
                                        form.setData(
                                            'booking_terms',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <p className="text-xs text-muted-foreground sm:col-span-2">
                                Zona waktu mengikuti pengaturan workspace (
                                {currentWorkspace.timezone}). Daftar zona waktu
                                tersedia di pengaturan. {timezones.length} zona
                                waktu dikenali sistem.
                            </p>
                        </div>
                    </Panel>

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            disabled={form.processing}
                            size="lg"
                        >
                            {service
                                ? 'Simpan perubahan'
                                : 'Simpan draf layanan'}
                        </Button>
                        <Button asChild variant="outline" size="lg">
                            <Link href={`${base}/services`}>Batal</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
