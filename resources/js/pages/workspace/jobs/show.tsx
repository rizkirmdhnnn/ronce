import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Circle, ExternalLink, Plus, Trash2 } from 'lucide-react';

import AlertError from '@/components/alert-error';
import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';
import { usePageErrors } from '@/hooks/use-page-errors';
import type { CurrentWorkspace } from '@/types';

export default function JobShow({
    job,
    allowedTransitions,
    members,
    can,
}: {
    job: {
        id: number;
        reference: string;
        title: string;
        description: string | null;
        status: string;
        status_label: string;
        due_date: string | null;
        customer_name: string | null;
        customer?: {
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
            notes: string | null;
        } | null;
        booking?: {
            id: number;
            reference: string;
            status: string;
            local_date: string | null;
            location: string | null;
        } | null;
        quotation?: {
            id: number;
            reference: string;
            total_minor: number;
        } | null;
        customer_notes: string | null;
        internal_notes: string | null;
        completed_at: string | null;
        assignments: Array<{
            id: number;
            membership_id: number;
            name: string | null;
            role: string | null;
        }>;
        tasks: Array<{
            id: number;
            title: string;
            notes: string | null;
            is_done: boolean;
            due_date: string | null;
            assignee: string | null;
        }>;
        delivery_links: Array<{
            id: number;
            label: string;
            url: string;
            visibility: string;
            visibility_label: string;
        }>;
        invoices: Array<{
            id: number;
            number: string;
            total_minor: number;
            outstanding_minor: number;
        }>;
        activity?: Array<{
            id: number;
            action: string;
            actor_name: string | null;
            created_at: string;
        }>;
    };
    allowedTransitions: Array<{ value: string; label: string }>;
    members: Array<{ id: number; name: string; role: string }>;
    can: { update: boolean; assign: boolean; manage: boolean };
}) {
    const { currentWorkspace, permissions } = usePage().props as {
        currentWorkspace: CurrentWorkspace;
        permissions: string[];
    };
    const base = `/w/${currentWorkspace.slug}`;
    const pageErrors = usePageErrors();
    const canTask = permissions.some((permission) =>
        ['job.task.update', '*'].includes(permission),
    );

    const statusForm = useForm({ status: '', note: '' });
    const detailsForm = useForm({
        title: job.title,
        description: job.description ?? '',
        due_date: job.due_date ?? '',
        internal_notes: job.internal_notes ?? '',
        customer_notes: job.customer_notes ?? '',
    });
    const taskForm = useForm({ title: '', due_date: '', notes: '' });
    const assignForm = useForm({ membership_id: '' });
    const linkForm = useForm({
        label: '',
        url: '',
        visibility: 'INTERNAL',
    });

    const submitStatus = (event: React.FormEvent) => {
        event.preventDefault();
        statusForm.post(`${base}/jobs/${job.id}/status`, {
            preserveScroll: true,
        });
    };

    const submitDetails = (event: React.FormEvent) => {
        event.preventDefault();
        detailsForm.patch(`${base}/jobs/${job.id}`, { preserveScroll: true });
    };

    const toggleTask = (taskId: number, done: boolean) => {
        router.patch(
            `${base}/jobs/${job.id}/tasks/${taskId}`,
            { is_done: done },
            { preserveScroll: true },
        );
    };

    const submitTask = (event: React.FormEvent) => {
        event.preventDefault();
        taskForm.post(`${base}/jobs/${job.id}/tasks`, {
            preserveScroll: true,
            onSuccess: () => taskForm.reset(),
        });
    };

    const submitAssign = (event: React.FormEvent) => {
        event.preventDefault();
        assignForm.post(`${base}/jobs/${job.id}/assignments`, {
            preserveScroll: true,
            onSuccess: () => assignForm.reset(),
        });
    };

    const submitLink = (event: React.FormEvent) => {
        event.preventDefault();
        linkForm.post(`${base}/jobs/${job.id}/delivery-links`, {
            preserveScroll: true,
            onSuccess: () => linkForm.reset(),
        });
    };

    return (
        <>
            <Head title={job.reference} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Pekerjaan"
                    title={job.title}
                    description={`${job.reference} · ${job.customer_name ?? 'Tanpa pelanggan'}`}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href={`${base}/jobs`}>Kembali</Link>
                            </Button>
                            {can.update && allowedTransitions.length > 0 && (
                                <form
                                    onSubmit={submitStatus}
                                    className="flex gap-2"
                                >
                                    <select
                                        value={statusForm.data.status}
                                        onChange={(event) =>
                                            statusForm.setData(
                                                'status',
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    >
                                        <option value="">Ubah status</option>
                                        {allowedTransitions.map(
                                            (transition) => (
                                                <option
                                                    key={transition.value}
                                                    value={transition.value}
                                                >
                                                    {transition.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                    <Button
                                        type="submit"
                                        disabled={
                                            statusForm.processing ||
                                            !statusForm.data.status
                                        }
                                    >
                                        Simpan
                                    </Button>
                                </form>
                            )}
                        </>
                    }
                />
                {pageErrors.length > 0 && (
                    <AlertError
                        errors={pageErrors}
                        title="Tindakan tidak dapat diproses"
                    />
                )}

                <div className="grid gap-6 lg:grid-cols-[1.4fr_0.8fr]">
                    <div className="space-y-6">
                        <Panel title="Checklist pekerjaan">
                            <div className="divide-y divide-border/70">
                                {job.tasks.length === 0 && (
                                    <p className="px-5 py-5 text-sm text-muted-foreground">
                                        Belum ada tugas. Pecah pekerjaan menjadi
                                        langkah kecil agar progres terlihat.
                                    </p>
                                )}
                                {job.tasks.map((task) => (
                                    <div
                                        key={task.id}
                                        className="flex items-start gap-3 px-5 py-3"
                                    >
                                        <button
                                            type="button"
                                            disabled={!canTask}
                                            onClick={() =>
                                                toggleTask(
                                                    task.id,
                                                    !task.is_done,
                                                )
                                            }
                                            className="mt-0.5 text-primary disabled:opacity-50"
                                            aria-label={
                                                task.is_done
                                                    ? 'Tandai belum selesai'
                                                    : 'Tandai selesai'
                                            }
                                        >
                                            {task.is_done ? (
                                                <CheckCircle2 className="size-5" />
                                            ) : (
                                                <Circle className="size-5 text-muted-foreground" />
                                            )}
                                        </button>
                                        <div className="min-w-0 flex-1">
                                            <p
                                                className={
                                                    task.is_done
                                                        ? 'text-sm text-muted-foreground line-through'
                                                        : 'text-sm'
                                                }
                                            >
                                                {task.title}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {task.due_date
                                                    ? formatDate(task.due_date)
                                                    : 'Tanpa tenggat'}
                                                {task.assignee
                                                    ? ` · ${task.assignee}`
                                                    : ''}
                                            </p>
                                        </div>
                                        {canTask && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => {
                                                    if (
                                                        confirm(
                                                            'Hapus tugas ini?',
                                                        )
                                                    ) {
                                                        router.delete(
                                                            `${base}/jobs/${job.id}/tasks/${task.id}`,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        )}
                                    </div>
                                ))}
                            </div>

                            {canTask && (
                                <form
                                    onSubmit={submitTask}
                                    className="flex flex-col gap-2 border-t border-border/70 p-5 sm:flex-row"
                                >
                                    <Input
                                        value={taskForm.data.title}
                                        onChange={(event) =>
                                            taskForm.setData(
                                                'title',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Tugas baru"
                                        required
                                    />
                                    <Input
                                        type="date"
                                        value={taskForm.data.due_date}
                                        onChange={(event) =>
                                            taskForm.setData(
                                                'due_date',
                                                event.target.value,
                                            )
                                        }
                                        className="sm:w-40"
                                    />
                                    <Button
                                        type="submit"
                                        disabled={taskForm.processing}
                                    >
                                        <Plus className="size-4" /> Tambah
                                    </Button>
                                </form>
                            )}
                        </Panel>

                        <Panel
                            title="Tautan hasil karya"
                            description="MVP memakai tautan eksternal. Tautan internal tidak pernah tampil ke pelanggan."
                        >
                            {job.delivery_links.length === 0 ? (
                                <p className="px-5 py-5 text-sm text-muted-foreground">
                                    Belum ada tautan.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {job.delivery_links.map((link) => (
                                        <div
                                            key={link.id}
                                            className="flex items-center justify-between gap-3 px-5 py-3"
                                        >
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium">
                                                    {link.label}
                                                </p>
                                                <a
                                                    href={link.url}
                                                    target="_blank"
                                                    rel="noreferrer noopener"
                                                    className="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                                                >
                                                    {link.url}
                                                    <ExternalLink className="size-3" />
                                                </a>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <StatusBadge
                                                    status={link.visibility}
                                                    label={
                                                        link.visibility_label
                                                    }
                                                />
                                                {can.update && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() => {
                                                            if (
                                                                confirm(
                                                                    'Hapus tautan ini?',
                                                                )
                                                            ) {
                                                                router.delete(
                                                                    `${base}/jobs/${job.id}/delivery-links/${link.id}`,
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                            }
                                                        }}
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {can.update && (
                                <form
                                    onSubmit={submitLink}
                                    className="grid gap-2 border-t border-border/70 p-5 sm:grid-cols-[1fr_1.4fr_150px_auto]"
                                >
                                    <Input
                                        value={linkForm.data.label}
                                        onChange={(event) =>
                                            linkForm.setData(
                                                'label',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Label"
                                        required
                                    />
                                    <Input
                                        type="url"
                                        value={linkForm.data.url}
                                        onChange={(event) =>
                                            linkForm.setData(
                                                'url',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="https://drive.google.com/..."
                                        required
                                    />
                                    <select
                                        value={linkForm.data.visibility}
                                        onChange={(event) =>
                                            linkForm.setData(
                                                'visibility',
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                    >
                                        <option value="INTERNAL">
                                            Internal
                                        </option>
                                        <option value="CUSTOMER_SHARED">
                                            Dibagikan
                                        </option>
                                    </select>
                                    <Button
                                        type="submit"
                                        disabled={linkForm.processing}
                                    >
                                        Tambah
                                    </Button>
                                </form>
                            )}
                        </Panel>

                        {can.manage && (
                            <Panel
                                title="Catatan pekerjaan"
                                description="Catatan pelanggan tampil di Customer Hub; catatan internal tidak."
                            >
                                <form
                                    onSubmit={submitDetails}
                                    className="space-y-4 p-5"
                                >
                                    <div className="grid gap-2">
                                        <Label>Judul</Label>
                                        <Input
                                            value={detailsForm.data.title}
                                            onChange={(event) =>
                                                detailsForm.setData(
                                                    'title',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Deskripsi / brief</Label>
                                        <textarea
                                            className="min-h-24 rounded-md border border-input px-3 py-2 text-sm"
                                            value={detailsForm.data.description}
                                            onChange={(event) =>
                                                detailsForm.setData(
                                                    'description',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label>Tenggat</Label>
                                            <Input
                                                type="date"
                                                value={
                                                    detailsForm.data.due_date
                                                }
                                                onChange={(event) =>
                                                    detailsForm.setData(
                                                        'due_date',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Catatan pelanggan</Label>
                                            <Input
                                                value={
                                                    detailsForm.data
                                                        .customer_notes
                                                }
                                                onChange={(event) =>
                                                    detailsForm.setData(
                                                        'customer_notes',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Catatan internal</Label>
                                        <textarea
                                            className="min-h-20 rounded-md border border-input px-3 py-2 text-sm"
                                            value={
                                                detailsForm.data.internal_notes
                                            }
                                            onChange={(event) =>
                                                detailsForm.setData(
                                                    'internal_notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={detailsForm.processing}
                                    >
                                        Simpan catatan
                                    </Button>
                                </form>
                            </Panel>
                        )}

                        {can.manage && (job.activity?.length ?? 0) > 0 && (
                            <Panel title="Linimasa">
                                <ul className="divide-y divide-border/70">
                                    {job.activity?.map((activity) => (
                                        <li
                                            key={activity.id}
                                            className="px-5 py-3"
                                        >
                                            <p className="text-sm">
                                                {activity.action
                                                    .replaceAll('.', ' · ')
                                                    .replaceAll('_', ' ')}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {activity.actor_name ??
                                                    'Sistem'}{' '}
                                                ·{' '}
                                                {formatDateTime(
                                                    activity.created_at,
                                                )}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            </Panel>
                        )}
                    </div>

                    <div className="space-y-6">
                        <Panel title="Status">
                            <div className="space-y-3 p-5 text-sm">
                                <StatusBadge
                                    status={job.status}
                                    label={job.status_label}
                                />
                                <Row
                                    label="Tenggat"
                                    value={formatDate(job.due_date)}
                                />
                                <Row
                                    label="Selesai"
                                    value={formatDateTime(job.completed_at)}
                                />
                                {job.booking && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/bookings/${job.booking.id}`}
                                        >
                                            Booking {job.booking.reference}
                                        </Link>
                                    </Button>
                                )}
                                {job.quotation && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/quotations/${job.quotation.id}`}
                                        >
                                            Penawaran {job.quotation.reference}
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </Panel>

                        {job.customer && (
                            <Panel title="Pelanggan">
                                <div className="space-y-2 p-5 text-sm">
                                    <p className="font-medium">
                                        {job.customer.name}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {job.customer.email ?? '—'}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {job.customer.phone ?? '—'}
                                    </p>
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="w-full"
                                    >
                                        <Link
                                            href={`${base}/customers/${job.customer.id}`}
                                        >
                                            Profil pelanggan
                                        </Link>
                                    </Button>
                                </div>
                            </Panel>
                        )}

                        <Panel title="Tim ditugaskan">
                            {job.assignments.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Belum ada anggota ditugaskan.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border/70">
                                    {job.assignments.map((assignment) => (
                                        <li
                                            key={assignment.id}
                                            className="flex items-center justify-between px-5 py-3 text-sm"
                                        >
                                            <div>
                                                <p>{assignment.name}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {assignment.role}
                                                </p>
                                            </div>
                                            {can.assign && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                'Lepas tugas anggota ini?',
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `${base}/jobs/${job.id}/assignments/${assignment.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                >
                                                    Lepas
                                                </Button>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}

                            {can.assign && (
                                <form
                                    onSubmit={submitAssign}
                                    className="flex gap-2 border-t border-border/70 p-5"
                                >
                                    <select
                                        value={assignForm.data.membership_id}
                                        onChange={(event) =>
                                            assignForm.setData(
                                                'membership_id',
                                                event.target.value,
                                            )
                                        }
                                        className="h-9 flex-1 rounded-md border border-input bg-white px-3 text-sm"
                                        required
                                    >
                                        <option value="">Pilih anggota</option>
                                        {members.map((member) => (
                                            <option
                                                key={member.id}
                                                value={member.id}
                                            >
                                                {member.name} — {member.role}
                                            </option>
                                        ))}
                                    </select>
                                    <Button
                                        type="submit"
                                        disabled={assignForm.processing}
                                    >
                                        Tugaskan
                                    </Button>
                                </form>
                            )}
                        </Panel>

                        {job.invoices.length > 0 && (
                            <Panel title="Invoice terkait">
                                <div className="divide-y divide-border/70">
                                    {job.invoices.map((invoice) => (
                                        <Link
                                            key={invoice.id}
                                            href={`${base}/invoices/${invoice.id}`}
                                            className="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-muted/40"
                                        >
                                            <span>{invoice.number}</span>
                                            <span className="text-right">
                                                <span className="block font-medium">
                                                    {formatMoney(
                                                        invoice.total_minor,
                                                    )}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    Sisa{' '}
                                                    {formatMoney(
                                                        invoice.outstanding_minor,
                                                    )}
                                                </span>
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            </Panel>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between gap-3">
            <span className="text-muted-foreground">{label}</span>
            <span>{value}</span>
        </div>
    );
}
