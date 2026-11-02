import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';

export default function CustomerLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage().props;

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <header className="border-b border-border/80 bg-white">
                <div className="mx-auto flex h-16 w-full max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link href="/" className="flex items-center gap-2">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-5" />
                        </span>
                        <span className="text-lg font-semibold tracking-tight">
                            ronce<span className="text-primary">.</span>
                        </span>
                        <span className="hidden text-xs text-muted-foreground sm:inline">
                            Customer Hub
                        </span>
                    </Link>

                    <nav className="flex items-center gap-2">
                        {auth.customer ? (
                            <>
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/customer/hub">
                                        {auth.customer.name}
                                    </Link>
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.post('/customer/logout')
                                    }
                                >
                                    Keluar
                                </Button>
                            </>
                        ) : (
                            <>
                                <Button asChild variant="ghost" size="sm">
                                    <Link href="/customer/login">Masuk</Link>
                                </Button>
                                <Button asChild size="sm">
                                    <Link href="/customer/register">
                                        Buat akun
                                    </Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="border-t border-border/70 bg-white/60 py-6 text-center text-xs text-muted-foreground">
                Akun pelanggan gratis dan opsional. Booking sebagai tamu tetap
                dapat dilakukan tanpa akun.
            </footer>
        </div>
    );
}
