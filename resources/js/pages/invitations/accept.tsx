import { Form, Head, Link, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

export default function InvitationAccept({
    invitation,
    token,
}: {
    invitation: {
        workspace: string;
        workspace_slug: string;
        email: string;
        role: string;
        role_label: string;
        expires_at: string;
    };
    token: string;
}) {
    const { auth } = usePage().props;
    const emailMatches =
        auth.user?.email?.toLowerCase() === invitation.email.toLowerCase();

    return (
        <>
            <Head title={`Undangan ${invitation.workspace}`} />
            <div className="mx-auto flex w-full max-w-md flex-col px-4 py-16">
                <div className="rounded-2xl border border-border bg-white p-6 shadow-sm">
                    <p className="text-xs font-semibold tracking-[0.16em] text-primary uppercase">
                        Undangan workspace
                    </p>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Bergabung ke {invitation.workspace}
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Anda diundang sebagai{' '}
                        <strong>{invitation.role_label}</strong>. Undangan
                        ditujukan untuk <strong>{invitation.email}</strong> dan
                        hanya dapat diterima oleh akun dengan email tersebut.
                    </p>

                    {!emailMatches && (
                        <div className="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                            Anda sedang masuk sebagai{' '}
                            <strong>{auth.user?.email}</strong>. Keluar dan
                            masuk dengan email yang diundang untuk menerima
                            undangan ini.
                        </div>
                    )}

                    <Form
                        action={`/invitations/${token}/accept`}
                        method="post"
                        className="mt-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                {errors.invitation && (
                                    <p className="mb-3 text-sm text-red-600">
                                        {errors.invitation}
                                    </p>
                                )}
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing || !emailMatches}
                                >
                                    Terima undangan
                                </Button>
                            </>
                        )}
                    </Form>

                    <p className="mt-4 text-center text-xs text-muted-foreground">
                        Bukan undangan untuk Anda?{' '}
                        <Link
                            href="/workspaces"
                            className="text-primary hover:underline"
                        >
                            Kembali ke workspace
                        </Link>
                    </p>
                </div>
            </div>
        </>
    );
}
