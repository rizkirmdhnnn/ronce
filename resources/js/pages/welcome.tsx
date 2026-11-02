import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarCheck,
    CheckCircle2,
    ClipboardList,
    FileSignature,
    Layers,
    ReceiptText,
    UsersRound,
} from 'lucide-react';

import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';

const journeys = [
    {
        icon: ClipboardList,
        title: 'Permintaan masuk',
        body: 'Janji temu, tanggal acara, atau brief proyek masuk ke satu kotak masuk. Data pelanggan tidak perlu diketik ulang.',
    },
    {
        icon: FileSignature,
        title: 'Penawaran & persetujuan',
        body: 'Susun penawaran berversi, kirim tautan aman, dan rekam persetujuan pelanggan secara permanen.',
    },
    {
        icon: CalendarCheck,
        title: 'Booking terkonfirmasi',
        body: 'Cek benturan jadwal di server sebelum konfirmasi. Booking, pekerjaan, dan pembayaran tetap terpisah.',
    },
    {
        icon: UsersRound,
        title: 'Pekerjaan tim',
        body: 'Tugaskan kru, kelola checklist, bagikan progres, dan kirim tautan hasil karya tanpa membangun CDN media.',
    },
    {
        icon: ReceiptText,
        title: 'Pembayaran manual',
        body: 'Deposit, termin, dan pelunasan tercatat. Verifikasi pembayaran menentukan status lunas secara otomatis.',
    },
    {
        icon: Layers,
        title: 'Multi-workspace',
        body: 'Satu akun bisa memiliki atau bergabung ke beberapa bisnis. Setiap workspace terisolasi dan ditagih terpisah.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="RONCE — Service Business OS" />
            <div className="min-h-screen bg-[#f5f8f7] text-[#263640]">
                <header className="mx-auto flex h-20 w-full max-w-6xl items-center justify-between px-4 sm:px-6">
                    <Link href="/" className="flex items-center gap-2">
                        <span className="flex size-10 items-center justify-center rounded-xl bg-[#107b72] text-white">
                            <AppLogoIcon className="size-6" />
                        </span>
                        <span className="text-xl font-semibold tracking-tight text-[#142b3a]">
                            ronce<span className="text-[#107b72]">.</span>
                        </span>
                    </Link>
                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <Button asChild>
                                <Link href="/workspaces">Buka konsol</Link>
                            </Button>
                        ) : (
                            <>
                                <Button asChild variant="ghost">
                                    <Link href="/login">Masuk</Link>
                                </Button>
                                <Button asChild>
                                    <Link href="/register">Mulai gratis</Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </header>

                <main>
                    <section className="mx-auto grid w-full max-w-6xl gap-12 px-4 pt-12 pb-20 sm:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:pt-20">
                        <div>
                            <p className="mb-4 inline-flex items-center gap-2 rounded-full border border-[#dce5e3] bg-white px-3 py-1 text-xs font-medium text-[#107b72]">
                                <span className="size-1.5 rounded-full bg-[#56d2bd]" />
                                Dibangun untuk tim jasa kreatif
                            </p>
                            <h1 className="max-w-2xl text-4xl leading-[1.08] font-semibold tracking-tight text-[#142b3a] sm:text-6xl">
                                Bisnis jasa Anda,
                                <br />
                                <span className="text-[#107b72]">
                                    dalam satu alur.
                                </span>
                            </h1>
                            <p className="mt-6 max-w-xl text-lg leading-relaxed text-[#52656f]">
                                Dari permintaan pertama di WhatsApp sampai
                                pekerjaan selesai dan pelunasan tercatat. RONCE
                                menghubungkan booking, penawaran, pekerjaan, dan
                                pembayaran tanpa spreadsheet terpisah.
                            </p>
                            <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                <Button
                                    asChild
                                    size="lg"
                                    className="bg-[#107b72]"
                                >
                                    <Link href="/register">
                                        Buat workspace
                                        <ArrowRight className="size-4" />
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    size="lg"
                                    variant="outline"
                                    className="border-[#dce5e3] bg-white"
                                >
                                    <Link href="/customer/login">
                                        Saya pelanggan
                                    </Link>
                                </Button>
                            </div>
                            <p className="mt-4 text-sm text-[#667780]">
                                Guest booking selalu tersedia. Akun pelanggan
                                gratis dan opsional.
                            </p>
                        </div>

                        <div className="rounded-3xl border border-[#dce5e3] bg-white p-5 shadow-[0_24px_80px_-40px_rgba(20,43,58,0.35)]">
                            <div className="rounded-2xl bg-[#142b3a] p-5 text-white">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-xs tracking-[0.18em] text-white/50 uppercase">
                                            Hari ini
                                        </p>
                                        <p className="mt-1 text-lg font-semibold">
                                            Ringkasan studio
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-[#56d2bd] px-3 py-1 text-xs font-semibold text-[#142b3a]">
                                        3 layanan aktif
                                    </span>
                                </div>
                                <div className="mt-6 grid grid-cols-2 gap-3">
                                    {[
                                        ['Permintaan baru', '4'],
                                        ['Penawaran terbuka', '2'],
                                        ['Booking minggu ini', '6'],
                                        ['Tagihan terbuka', 'Rp8,4 jt'],
                                    ].map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="rounded-xl bg-white/8 p-3"
                                        >
                                            <p className="text-[11px] text-white/55">
                                                {label}
                                            </p>
                                            <p className="mt-1 text-xl font-semibold">
                                                {value}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            </div>
                            <div className="mt-4 space-y-3">
                                {[
                                    'Permintaan janji temu — menunggu tinjauan',
                                    'Penawaran proyek — dikirim ke pelanggan',
                                    'Pekerjaan aktif — 2 tugas selesai',
                                ].map((item) => (
                                    <div
                                        key={item}
                                        className="flex items-center gap-3 rounded-xl border border-[#eef4f2] bg-[#f9fbfa] px-3 py-3 text-sm"
                                    >
                                        <CheckCircle2 className="size-4 shrink-0 text-[#107b72]" />
                                        {item}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="border-y border-[#dce5e3] bg-white/70">
                        <div className="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
                            <div className="max-w-2xl">
                                <p className="text-xs font-semibold tracking-[0.18em] text-[#107b72] uppercase">
                                    Satu alur kerja
                                </p>
                                <h2 className="mt-2 text-3xl font-semibold tracking-tight text-[#142b3a]">
                                    Tiga model booking, satu sumber kebenaran.
                                </h2>
                                <p className="mt-3 text-[#52656f]">
                                    Model dipilih per layanan. Tim Anda tidak
                                    perlu memaksakan semua layanan ke satu
                                    bentuk formulir.
                                </p>
                            </div>
                            <div className="mt-8 grid gap-4 md:grid-cols-3">
                                {[
                                    [
                                        'Janji temu',
                                        'Slot waktu, durasi, jam kerja, dan cek benturan jadwal di server.',
                                    ],
                                    [
                                        'Tanggal acara',
                                        'Rentang tanggal, lokasi, dan kebutuhan acara. Tetap pending sampai bisnis mengonfirmasi.',
                                    ],
                                    [
                                        'Proyek / penawaran',
                                        'Brief, anggaran, tenggat, lalu penawaran berversi dengan persetujuan aman.',
                                    ],
                                ].map(([title, body]) => (
                                    <div
                                        key={title}
                                        className="rounded-2xl border border-[#dce5e3] bg-[#f9fbfa] p-5"
                                    >
                                        <h3 className="font-semibold text-[#142b3a]">
                                            {title}
                                        </h3>
                                        <p className="mt-2 text-sm leading-relaxed text-[#52656f]">
                                            {body}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            {journeys.map(({ icon: Icon, title, body }) => (
                                <div
                                    key={title}
                                    className="rounded-2xl border border-[#dce5e3] bg-white p-5"
                                >
                                    <span className="flex size-10 items-center justify-center rounded-xl bg-[#e6f7f3] text-[#107b72]">
                                        <Icon className="size-5" />
                                    </span>
                                    <h3 className="mt-4 font-semibold text-[#142b3a]">
                                        {title}
                                    </h3>
                                    <p className="mt-1.5 text-sm leading-relaxed text-[#667780]">
                                        {body}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="mx-auto w-full max-w-6xl px-4 pb-20 sm:px-6">
                        <div className="rounded-3xl bg-[#142b3a] px-6 py-12 text-center text-white sm:px-12">
                            <h2 className="text-3xl font-semibold tracking-tight">
                                Mulai dari satu layanan.
                            </h2>
                            <p className="mx-auto mt-3 max-w-xl text-white/70">
                                Buat workspace, terbitkan halaman booking, dan
                                terima permintaan pertama hari ini.
                            </p>
                            <div className="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                                <Button
                                    asChild
                                    size="lg"
                                    className="bg-[#56d2bd] text-[#142b3a] hover:bg-[#6ee0cc]"
                                >
                                    <Link href="/register">
                                        Buat workspace gratis
                                    </Link>
                                </Button>
                                <Button
                                    asChild
                                    size="lg"
                                    variant="outline"
                                    className="border-white/25 bg-transparent text-white hover:bg-white/10"
                                >
                                    <Link href="/login">Sudah punya akun</Link>
                                </Button>
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-[#dce5e3] py-8 text-center text-xs text-[#667780]">
                    RONCE — Service Business OS. Guest booking didukung. Tidak
                    ada marketplace, aplikasi native, atau akuntansi penuh pada
                    MVP.
                </footer>
            </div>
        </>
    );
}
