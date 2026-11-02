import { Form, Head, Link } from '@inertiajs/react';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function CustomerRegister() {
    return (
        <>
            <Head title="Daftar akun pelanggan" />
            <div className="mx-auto flex w-full max-w-md flex-col px-4 py-14">
                <div className="rounded-2xl border border-border bg-white p-6 shadow-sm">
                    <h1 className="text-2xl font-semibold">
                        Buat akun pelanggan
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Gratis dan opsional. Satu akun dapat menampung booking
                        dari beberapa bisnis yang berbeda.
                    </p>

                    <Form
                        action="/customer/register"
                        method="post"
                        resetOnSuccess={['password', 'password_confirmation']}
                        className="mt-6 space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nama lengkap</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        autoFocus
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="email"
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">
                                        Telepon{' '}
                                        <span className="font-normal text-muted-foreground">
                                            (opsional)
                                        </span>
                                    </Label>
                                    <Input id="phone" name="phone" />
                                    <InputError message={errors.phone} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="password">Kata sandi</Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="new-password"
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        Konfirmasi kata sandi
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        autoComplete="new-password"
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    Daftar
                                </Button>
                            </>
                        )}
                    </Form>

                    <p className="mt-5 text-center text-sm text-muted-foreground">
                        Sudah punya akun?{' '}
                        <Link
                            href="/customer/login"
                            className="font-medium text-primary hover:underline"
                        >
                            Masuk
                        </Link>
                    </p>
                </div>
            </div>
        </>
    );
}
