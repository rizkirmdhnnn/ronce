import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Mail, UserPlus } from 'lucide-react';

import { PageHeader } from '@/components/page-header';
import { Panel } from '@/components/panel';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/format';
import type { CurrentWorkspace } from '@/types';

type Member = {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    status: string;
    joined_at: string | null;
};

export default function TeamPage({
    members,
    invitations,
    roles,
}: {
    members: Member[];
    invitations: Array<{
        id: number;
        email: string;
        role: string;
        role_label: string;
        expires_at: string;
    }>;
    roles: Array<{ value: string; label: string }>;
}) {
    const page = usePage();
    const { currentWorkspace } = page.props as {
        currentWorkspace: CurrentWorkspace;
    };
    const flash = (page as { flash?: { invitation_url?: string } }).flash;
    const base = `/w/${currentWorkspace.slug}`;

    const inviteForm = useForm({ email: '', role: 'STAFF' });

    const submitInvite = (event: React.FormEvent) => {
        event.preventDefault();
        inviteForm.post(`${base}/team/invitations`, {
            preserveScroll: true,
            onSuccess: () => inviteForm.reset('email'),
        });
    };

    const updateRole = (membership: Member, role: string) => {
        router.patch(
            `${base}/team/members/${membership.id}`,
            { role },
            { preserveScroll: true },
        );
    };

    const removeMember = (membership: Member) => {
        if (!confirm(`Hapus ${membership.name} dari workspace?`)) return;
        router.delete(`${base}/team/members/${membership.id}`, {
            preserveScroll: true,
        });
    };

    const revoke = (id: number) => {
        if (!confirm('Cabut undangan ini?')) return;
        router.delete(`${base}/team/invitations/${id}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Tim" />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
                <PageHeader
                    eyebrow="Akses"
                    title="Tim"
                    description="Peran menentukan kapabilitas. Penugasan pekerjaan tetap terpisah: staf dan freelancer hanya melihat pekerjaan yang ditugaskan."
                />

                {flash?.invitation_url && (
                    <div className="rounded-xl border border-primary/20 bg-[#e6f7f3] p-4 text-sm">
                        <p className="font-medium text-[#142b3a]">
                            Tautan undangan dibuat
                        </p>
                        <p className="mt-1 text-xs break-all text-[#52656f]">
                            {flash.invitation_url}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Kirim tautan ini kepada anggota. Pada produksi,
                            tautan juga dikirim melalui outbox email.
                        </p>
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-[1.4fr_0.8fr]">
                    <Panel title="Anggota">
                        <div className="divide-y divide-border/70">
                            {members.map((member) => (
                                <div
                                    key={member.id}
                                    className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {member.name}
                                            {member.role === 'OWNER' && (
                                                <span className="ml-2 rounded-full bg-[#e6f7f3] px-2 py-0.5 text-[10px] font-medium text-primary">
                                                    Pemilik
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {member.email}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <StatusBadge status={member.status} />
                                        {member.role === 'OWNER' ? (
                                            <span className="text-xs text-muted-foreground">
                                                {member.role_label}
                                            </span>
                                        ) : (
                                            <>
                                                <select
                                                    defaultValue={member.role}
                                                    onChange={(event) =>
                                                        updateRole(
                                                            member,
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="h-8 rounded-md border border-input bg-white px-2 text-xs"
                                                >
                                                    {roles.map((role) => (
                                                        <option
                                                            key={role.value}
                                                            value={role.value}
                                                        >
                                                            {role.label}
                                                        </option>
                                                    ))}
                                                </select>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="text-red-600"
                                                    onClick={() =>
                                                        removeMember(member)
                                                    }
                                                >
                                                    Hapus
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <div className="space-y-6">
                        <Panel title="Undang anggota">
                            <form
                                onSubmit={submitInvite}
                                className="space-y-4 p-5"
                            >
                                <div className="grid gap-2">
                                    <Label>Email</Label>
                                    <Input
                                        type="email"
                                        value={inviteForm.data.email}
                                        onChange={(event) =>
                                            inviteForm.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        placeholder="nama@studio.com"
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label>Peran</Label>
                                    <select
                                        className="h-9 rounded-md border border-input bg-white px-3 text-sm"
                                        value={inviteForm.data.role}
                                        onChange={(event) =>
                                            inviteForm.setData(
                                                'role',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {roles.map((role) => (
                                            <option
                                                key={role.value}
                                                value={role.value}
                                            >
                                                {role.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <Button
                                    type="submit"
                                    disabled={inviteForm.processing}
                                    className="w-full"
                                >
                                    <UserPlus className="size-4" /> Kirim
                                    undangan
                                </Button>
                            </form>
                        </Panel>

                        <Panel title="Undangan pending">
                            {invitations.length === 0 ? (
                                <p className="px-5 py-4 text-sm text-muted-foreground">
                                    Tidak ada undangan pending.
                                </p>
                            ) : (
                                <div className="divide-y divide-border/70">
                                    {invitations.map((invitation) => (
                                        <div
                                            key={invitation.id}
                                            className="px-5 py-4"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="text-sm font-medium">
                                                        {invitation.email}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {invitation.role_label}{' '}
                                                        · kedaluwarsa{' '}
                                                        {formatDateTime(
                                                            invitation.expires_at,
                                                        )}
                                                    </p>
                                                </div>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        revoke(invitation.id)
                                                    }
                                                >
                                                    Cabut
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <div className="rounded-xl border border-border bg-white p-5 text-xs text-muted-foreground">
                            <p className="flex items-center gap-2 font-medium text-foreground">
                                <Mail className="size-4 text-primary" />
                                Batas anggota
                            </p>
                            <p className="mt-2">
                                Batas anggota dan layanan diperiksa di server.
                                Undangan pending ikut dihitung agar tidak
                                melebihi kapasitas paket.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

TeamPage.layout = { breadcrumbs: [{ title: 'Tim', href: '/team' }] };
