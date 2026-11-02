import { Form, Head, usePage } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';

import { Button } from '@/components/ui/button';

export default function CustomerVerify({ email }: { email: string }) {
    const page = usePage() as unknown as {
        flash?: { toast?: { message?: string } };
    };

    return (
        <>
            <Head title="Verifikasi email" />
            <div className="mx-auto flex w-full max-w-md flex-col px-4 py-14">
                <div className="rounded-2xl border border-border bg-white p-6 text-center shadow-sm">
                    <div className="mx-auto flex size-14 items-center justify-center rounded-2xl bg-secondary text-primary">
                        <MailCheck className="size-7" />
                    </div>
                    <h1 className="mt-4 text-2xl font-semibold">
                        Verifikasi email Anda
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Kami membuat tautan verifikasi untuk{' '}
                        <strong>{email}</strong>. Buka email tersebut untuk
                        mengaktifkan Customer Hub. Pada lingkungan lokal, email
                        tercatat di log aplikasi atau dapat diproses lewat
                        perintah outbox.
                    </p>

                    {page.flash?.toast?.message && (
                        <p className="mt-4 rounded-lg bg-secondary p-3 text-sm">
                            {page.flash.toast.message}
                        </p>
                    )}

                    <Form
                        action="/customer/email/verification-notification"
                        method="post"
                        className="mt-6"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                Kirim ulang tautan verifikasi
                            </Button>
                        )}
                    </Form>

                    <Form
                        action="/customer/logout"
                        method="post"
                        className="mt-3"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="ghost"
                                className="w-full"
                                disabled={processing}
                            >
                                Keluar
                            </Button>
                        )}
                    </Form>
                </div>
            </div>
        </>
    );
}
