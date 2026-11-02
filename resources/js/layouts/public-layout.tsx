import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';

export default function PublicLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage().props;

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <header className="sticky top-0 z-40 border-b border-border/80 bg-background/90 backdrop-blur">
                <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link href="/" className="flex items-center gap-2">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-5" />
                        </span>
                        <span className="text-lg font-semibold tracking-tight">
                            ronce<span className="text-primary">.</span>
                        </span>
                    </Link>

                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <Button asChild variant="outline" size="sm">
                                <Link href="/workspaces">Buka konsol</Link>
                            </Button>
                        ) : (
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/login">Masuk bisnis</Link>
                            </Button>
                        )}
                        {auth.customer ? (
                            <Button asChild size="sm">
                                <Link href="/customer/hub">Customer Hub</Link>
                            </Button>
                        ) : (
                            <Button asChild size="sm">
                                <Link href="/customer/login">
                                    Akun pelanggan
                                </Link>
                            </Button>
                        )}
                    </nav>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="border-t border-border/70 bg-white/60">
                <div className="mx-auto flex w-full max-w-6xl flex-col gap-3 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p>
                        <span className="font-semibold text-foreground">
                            ronce.
                        </span>{' '}
                        Service Business OS — dari permintaan pertama sampai
                        pelunasan.
                    </p>
                    <p className="text-xs">
                        Guest booking selalu tersedia tanpa akun. Akun pelanggan
                        gratis dan opsional.
                    </p>
                </div>
            </footer>
        </div>
    );
}
