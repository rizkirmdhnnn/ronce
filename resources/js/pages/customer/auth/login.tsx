import { Form, Head, Link } from '@inertiajs/react';

import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function CustomerLogin() {
    return (
        <>
            <Head title="Masuk pelanggan" />
            <div className="mx-auto flex w-full max-w-md flex-col px-4 py-14">
                <div className="rounded-2xl border border-border bg-white p-6 shadow-sm">
                    <h1 className="text-2xl font-semibold">Masuk pelanggan</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Akun pelanggan gratis untuk melihat booking Anda.
                        Booking sebagai tamu tetap dapat dilakukan tanpa akun.
                    </p>

                    <Form
                        action="/customer/login"
                        method="post"
                        resetOnSuccess={['password']}
                        className="mt-6 space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="email"
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="password">Kata sandi</Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox name="remember" /> Ingat saya
                                </label>
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    Masuk
                                </Button>
                            </>
                        )}
                    </Form>

                    <div className="mt-5 space-y-2 text-center text-sm text-muted-foreground">
                        <p>
                            Belum punya akun?{' '}
                            <Link
                                href="/customer/register"
                                className="font-medium text-primary hover:underline"
                            >
                                Daftar gratis
                            </Link>
                        </p>
                        <p>
                            Staf bisnis?{' '}
                            <Link
                                href="/login"
                                className="font-medium text-primary hover:underline"
                            >
                                Masuk konsol
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </>
    );
}
