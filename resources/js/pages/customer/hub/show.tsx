import { Head, Link } from '@inertiajs/react';

import {
    CustomerRequestView,
    type CustomerPayload,
} from '@/components/customer-request-view';
import { Button } from '@/components/ui/button';

export default function CustomerHubShow({
    payload,
}: {
    payload: CustomerPayload;
}) {
    return (
        <>
            <Head title={payload.reference} />
            <div className="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6">
                <Button asChild variant="ghost" className="mb-3">
                    <Link href="/customer/hub">← Kembali ke Customer Hub</Link>
                </Button>
                <CustomerRequestView payload={payload} />
                <p className="mt-6 text-center text-xs text-muted-foreground">
                    Anda hanya melihat booking yang tertaut ke akun ini. Untuk
                    perubahan kontak atau pertanyaan, hubungi bisnis melalui
                    kontak publik di atas.
                </p>
            </div>
        </>
    );
}
