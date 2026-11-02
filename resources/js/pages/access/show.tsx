import { Form, Head, Link, usePage } from '@inertiajs/react';
import { CheckCircle2, UserRound } from 'lucide-react';

import {
    CustomerRequestView,
    type CustomerPayload,
} from '@/components/customer-request-view';
import { Button } from '@/components/ui/button';

export default function AccessShow({
    payload,
    token,
    requestCreated,
}: {
    payload: CustomerPayload;
    token: string;
    requestCreated: boolean;
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title={`Akses ${payload.reference}`} />
            <div className="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6">
                {requestCreated && (
                    <div className="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                        <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
                        <div>
                            <p className="font-semibold">
                                Permintaan berhasil dikirim.
                            </p>
                            <p className="mt-1">
                                Simpan tautan ini. Tautan bersifat pribadi dan
                                digunakan untuk memantau status, menerima
                                penawaran, dan melihat invoice.
                            </p>
                        </div>
                    </div>
                )}

                <CustomerRequestView payload={payload} token={token} />

                <section className="mt-6 rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 items-center justify-center rounded-xl bg-secondary text-primary">
                            <UserRound className="size-5" />
                        </span>
                        <div className="flex-1">
                            <h2 className="font-semibold">
                                Akun pelanggan (opsional)
                            </h2>
                            {payload.claim.is_linked ? (
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Permintaan ini sudah tertaut ke akun
                                    pelanggan Anda. Buka Customer Hub untuk
                                    melihat semua booking Anda.
                                </p>
                            ) : payload.claim.requires_account ? (
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Buat akun gratis untuk menyimpan tautan ini
                                    dan melihat booking dari beberapa bisnis.
                                    Setelah masuk atau mendaftar, kembali ke
                                    tautan ini untuk menautkan permintaan.
                                </p>
                            ) : (
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Tautkan permintaan ini ke akun Anda. Proses
                                    ini membutuhkan akun dengan email
                                    terverifikasi dan tautan akses aman ini.
                                    Tidak ada penautan otomatis berdasarkan
                                    email atau telepon.
                                </p>
                            )}

                            <div className="mt-3 flex flex-wrap gap-2">
                                {payload.claim.is_linked ? (
                                    <Button asChild size="sm">
                                        <Link href="/customer/hub">
                                            Buka Customer Hub
                                        </Link>
                                    </Button>
                                ) : auth.customer ? (
                                    auth.customer.email_verified_at ? (
                                        <Form
                                            action="/customer/hub/claim"
                                            method="post"
                                        >
                                            {({ processing }) => (
                                                <>
                                                    <input
                                                        type="hidden"
                                                        name="access_token"
                                                        value={token}
                                                    />
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        Tautkan ke akun saya
                                                    </Button>
                                                </>
                                            )}
                                        </Form>
                                    ) : (
                                        <Button asChild size="sm">
                                            <Link href="/customer/verify">
                                                Verifikasi email dulu
                                            </Link>
                                        </Button>
                                    )
                                ) : (
                                    <>
                                        <Button asChild size="sm">
                                            <Link href="/customer/register">
                                                Buat akun gratis
                                            </Link>
                                        </Button>
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link href="/customer/login">
                                                Masuk
                                            </Link>
                                        </Button>
                                    </>
                                )}
                            </div>
                        </div>
                    </div>
                </section>

                <p className="mt-4 text-center text-xs text-muted-foreground">
                    Jangan bagikan tautan ini. Tautan memiliki masa berlaku dan
                    dapat dicabut oleh bisnis.
                </p>
            </div>
        </>
    );
}
