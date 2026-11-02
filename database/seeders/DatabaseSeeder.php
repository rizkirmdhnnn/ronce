<?php

namespace Database\Seeders;

use App\Enums\BookingModel;
use App\Enums\BookingStatus;
use App\Enums\DeliveryVisibility;
use App\Enums\InquiryStatus;
use App\Enums\InvoiceDocumentStatus;
use App\Enums\JobStatus;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PriceDisplayMode;
use App\Enums\QuotationStatus;
use App\Enums\ServiceStatus;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\AvailabilityRule;
use App\Models\Booking;
use App\Models\CustomerAccount;
use App\Models\DocumentSequence;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use App\Models\WorkspaceMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error(
                'DatabaseSeeder membuat akun demo dengan kata sandi yang diketahui publik. '
                .'Seeder ini tidak dijalankan di production.'
            );

            return;
        }

        DB::transaction(function () {
            $owner = $this->user('Rizki Ramadhan', 'owner@ronce.test');
            $admin = $this->user('Nadia Putri', 'admin@ronce.test');
            $manager = $this->user('Bagas Saputra', 'manager@ronce.test');
            $finance = $this->user('Sinta Maharani', 'finance@ronce.test');
            $staff = $this->user('Yoga Pratama', 'staff@ronce.test');
            $freelancer = $this->user('Dewi Lestari', 'freelancer@ronce.test');

            $workspace = Workspace::query()->firstOrCreate(
                ['slug' => 'ronce-studio'],
                [
                    'name' => 'Ronce Studio',
                    'tagline' => 'Fotografi dan video untuk brand yang tumbuh.',
                    'description' => 'Studio kreatif di Jakarta untuk sesi foto produk, dokumentasi acara, dan produksi video brand.',
                    'email' => 'hello@ronce.test',
                    'phone' => '+6281234567890',
                    'website' => 'https://ronce.test',
                    'address' => 'Kemang, Jakarta Selatan',
                    'timezone' => 'Asia/Jakarta',
                    'currency' => 'IDR',
                    'locale' => 'id',
                    'brand_color' => '#107B72',
                ],
            );

            foreach ([
                [$owner, MembershipRole::Owner],
                [$admin, MembershipRole::Admin],
                [$manager, MembershipRole::Manager],
                [$finance, MembershipRole::Finance],
                [$staff, MembershipRole::Staff],
                [$freelancer, MembershipRole::Freelancer],
            ] as [$user, $role]) {
                WorkspaceMembership::query()->updateOrCreate(
                    ['workspace_id' => $workspace->id, 'user_id' => $user->id],
                    [
                        'role' => $role,
                        'status' => MembershipStatus::Active,
                        'joined_at' => now(),
                    ],
                );
            }

            Subscription::query()->updateOrCreate(
                ['workspace_id' => $workspace->id],
                [
                    'plan' => SubscriptionPlan::Studio,
                    'status' => SubscriptionStatus::Active,
                    'current_period_start' => now()->startOfMonth(),
                    'current_period_end' => now()->addMonth(),
                ],
            );

            $appointment = Service::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'slug' => 'sesi-foto-studio'],
                [
                    'name' => 'Sesi Foto Studio',
                    'description' => 'Sesi foto profesional di studio dengan pencahayaan dan arahan pose. Cocok untuk profil, produk, dan konten brand.',
                    'category' => 'Fotografi',
                    'status' => ServiceStatus::Published,
                    'booking_model' => BookingModel::Appointment,
                    'price_display_mode' => PriceDisplayMode::Fixed,
                    'base_price_minor' => 750000,
                    'currency' => 'IDR',
                    'duration_minutes' => 90,
                    'slot_interval_minutes' => 60,
                    'min_lead_time_hours' => 2,
                    'max_booking_days_ahead' => 60,
                    'deposit_percent' => 50,
                    'location' => 'Ronce Studio, Kemang',
                    'cancellation_policy' => 'Pembatalan gratis hingga 48 jam sebelum sesi. Setelah itu deposit tidak dikembalikan.',
                    'is_public' => true,
                ],
            );

            $event = Service::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'slug' => 'dokumentasi-acara'],
                [
                    'name' => 'Dokumentasi Acara',
                    'description' => 'Dokumentasi foto dan video untuk acara korporat, peluncuran produk, dan perayaan privat.',
                    'category' => 'Acara',
                    'status' => ServiceStatus::Published,
                    'booking_model' => BookingModel::EventDate,
                    'price_display_mode' => PriceDisplayMode::StartingFrom,
                    'base_price_minor' => 3500000,
                    'currency' => 'IDR',
                    'duration_minutes' => 480,
                    'min_lead_time_hours' => 24,
                    'max_booking_days_ahead' => 180,
                    'deposit_percent' => 30,
                    'location' => 'Jakarta dan sekitarnya',
                    'cancellation_policy' => 'Penjadwalan ulang dapat dilakukan hingga 7 hari sebelum acara.',
                    'is_public' => true,
                ],
            );

            $project = Service::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'slug' => 'produksi-video-brand'],
                [
                    'name' => 'Produksi Video Brand',
                    'description' => 'Produksi video dari konsep, storyboard, syuting, hingga editing. Cocok untuk kampanye peluncuran dan konten tahunan.',
                    'category' => 'Video',
                    'status' => ServiceStatus::Published,
                    'booking_model' => BookingModel::ProjectQuote,
                    'price_display_mode' => PriceDisplayMode::QuoteRequired,
                    'base_price_minor' => 0,
                    'currency' => 'IDR',
                    'duration_minutes' => 1440,
                    'min_lead_time_hours' => 72,
                    'max_booking_days_ahead' => 365,
                    'deposit_percent' => 30,
                    'location' => 'Jakarta',
                    'cancellation_policy' => 'Jadwal produksi dikonfirmasi terpisah setelah penawaran disetujui.',
                    'is_public' => true,
                ],
            );

            foreach ([1, 2, 3, 4, 5, 6] as $day) {
                AvailabilityRule::query()->updateOrCreate(
                    ['service_id' => $appointment->id, 'day_of_week' => $day, 'start_time' => '09:00'],
                    ['end_time' => '17:00', 'is_active' => true],
                );
            }

            $appointment->packages()->updateOrCreate(
                ['name' => 'Studio Standard'],
                ['description' => '1 jam sesi, 15 foto terpilih, 1 look.', 'price_minor' => 750000, 'is_default' => true, 'is_active' => true],
            );
            $appointment->packages()->updateOrCreate(
                ['name' => 'Studio Plus'],
                ['description' => '90 menit sesi, 30 foto terpilih, 2 look.', 'price_minor' => 1200000, 'is_default' => false, 'is_active' => true],
            );
            $appointment->addons()->updateOrCreate(
                ['name' => 'Cetak Album'],
                ['price_minor' => 250000, 'is_active' => true],
            );

            $event->packages()->updateOrCreate(
                ['name' => 'Half Day'],
                ['description' => '4 jam liputan, 1 fotografer, 1 videografer.', 'price_minor' => 3500000, 'is_default' => true, 'is_active' => true],
            );
            $event->packages()->updateOrCreate(
                ['name' => 'Full Day'],
                ['description' => '8 jam liputan, tim lengkap.', 'price_minor' => 6500000, 'is_default' => false, 'is_active' => true],
            );

            $customerAccount = CustomerAccount::query()->updateOrCreate(
                ['email' => 'customer@example.test'],
                [
                    'name' => 'Andi Pratama',
                    'phone' => '+6281299990000',
                    'email_verified_at' => now(),
                    'password' => 'password',
                    'locale' => 'id',
                ],
            );

            $linkedCustomer = WorkspaceCustomer::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'email' => 'customer@example.test'],
                [
                    'name' => 'Andi Pratama',
                    'phone' => '+6281299990000',
                    'customer_account_id' => $customerAccount->id,
                    'linked_at' => now(),
                    'notes' => 'Klien langganan. Lebih suka komunikasi via WhatsApp.',
                ],
            );

            $guestCustomer = WorkspaceCustomer::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'email' => 'rani@example.test'],
                [
                    'name' => 'Rani Wijaya',
                    'phone' => '+6281277778888',
                    'notes' => 'Tertarik paket video tahunan.',
                ],
            );

            $bookingDate = now('Asia/Jakarta')->addDays(5)->toDateString();
            $start = CarbonImmutable::parse($bookingDate.' 10:00', 'Asia/Jakarta');
            $end = $start->addMinutes(120);

            $inquiry = Inquiry::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'REQ-2026-000001'],
                [
                    'workspace_customer_id' => $linkedCustomer->id,
                    'service_id' => $appointment->id,
                    'booking_model' => BookingModel::Appointment,
                    'status' => InquiryStatus::Converted,
                    'source' => 'PUBLIC',
                    'booker_name' => 'Andi Pratama',
                    'booker_email' => 'customer@example.test',
                    'booker_phone' => '+6281299990000',
                    'service_snapshot' => [
                        'name' => $appointment->name,
                        'booking_model' => 'APPOINTMENT',
                        'currency' => 'IDR',
                        'base_price_minor' => 750000,
                    ],
                    'requested_date' => $bookingDate,
                    'requested_start_time' => '10:00',
                    'requested_end_time' => '11:30',
                    'timezone' => 'Asia/Jakarta',
                    'answers' => ['notes' => 'Sesi foto untuk profil perusahaan.'],
                    'idempotency_key' => 'demo-appointment-1',
                ],
            );

            $booking = Booking::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'BKG-2026-000001'],
                [
                    'inquiry_id' => $inquiry->id,
                    'workspace_customer_id' => $linkedCustomer->id,
                    'service_id' => $appointment->id,
                    'booking_model' => BookingModel::Appointment,
                    'status' => BookingStatus::Confirmed,
                    'timezone' => 'Asia/Jakarta',
                    'start_at' => $start->utc(),
                    'end_at' => $end->utc(),
                    'local_date' => $bookingDate,
                    'local_start_time' => '10:00',
                    'local_end_time' => '11:30',
                    'service_snapshot' => $inquiry->service_snapshot,
                    'agreed_total_minor' => 750000,
                    'currency' => 'IDR',
                    'location' => 'Ronce Studio, Kemang',
                    'confirmed_at' => now(),
                ],
            );

            $job = Job::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'JOB-2026-000001'],
                [
                    'booking_id' => $booking->id,
                    'workspace_customer_id' => $linkedCustomer->id,
                    'title' => 'Sesi foto profil perusahaan',
                    'description' => 'Sesi 90 menit, 30 foto terpilih, retouching standar.',
                    'status' => JobStatus::InProgress,
                    'due_date' => $bookingDate,
                    'customer_notes' => 'Sesi berjalan sesuai jadwal. Hasil akan dibagikan melalui tautan Google Drive.',
                ],
            );

            $staffMembership = WorkspaceMembership::query()
                ->where('workspace_id', $workspace->id)
                ->where('user_id', $staff->id)
                ->first();

            if ($staffMembership) {
                $job->activeAssignments()->updateOrCreate(
                    ['workspace_membership_id' => $staffMembership->id],
                    ['assigned_at' => now(), 'removed_at' => null],
                );
            }

            $job->tasks()->updateOrCreate(
                ['title' => 'Konfirmasi kebutuhan foto'],
                ['is_done' => true, 'completed_at' => now(), 'sort_order' => 0],
            );
            $job->tasks()->updateOrCreate(
                ['title' => 'Siapkan set dan pencahayaan'],
                ['is_done' => false, 'sort_order' => 1],
            );
            $job->deliveryLinks()->updateOrCreate(
                ['label' => 'Folder hasil sementara'],
                [
                    'url' => 'https://drive.google.com/example-folder',
                    'visibility' => DeliveryVisibility::CustomerShared,
                ],
            );

            $invoice = Invoice::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'number' => 'INV-2026-000001'],
                [
                    'booking_id' => $booking->id,
                    'job_id' => $job->id,
                    'workspace_customer_id' => $linkedCustomer->id,
                    'document_status' => InvoiceDocumentStatus::Issued,
                    'currency' => 'IDR',
                    'subtotal_minor' => 750000,
                    'discount_minor' => 0,
                    'total_minor' => 750000,
                    'issue_date' => now()->toDateString(),
                    'due_date' => now()->addDays(7)->toDateString(),
                    'issued_at' => now(),
                ],
            );

            $invoice->items()->updateOrCreate(
                ['description' => 'Sesi Foto Studio — Studio Standard'],
                ['quantity' => 1, 'unit_price_minor' => 750000, 'total_minor' => 750000, 'sort_order' => 0],
            );
            $invoice->schedules()->updateOrCreate(
                ['label' => 'Deposit 50%'],
                ['amount_minor' => 375000, 'due_date' => now()->toDateString(), 'sort_order' => 0],
            );
            $invoice->schedules()->updateOrCreate(
                ['label' => 'Pelunasan'],
                ['amount_minor' => 375000, 'due_date' => now()->addDays(7)->toDateString(), 'sort_order' => 1],
            );

            $payment = Payment::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'PAY-2026-000001'],
                [
                    'invoice_id' => $invoice->id,
                    'amount_minor' => 375000,
                    'currency' => 'IDR',
                    'method' => PaymentMethod::BankTransfer,
                    'status' => PaymentStatus::Confirmed,
                    'received_at' => now()->toDateString(),
                    'provider_reference' => 'BCA-TRX-88231',
                    'verified_by' => $finance->id,
                    'verified_at' => now(),
                    'recorded_by' => $finance->id,
                ],
            );
            $payment->allocations()->updateOrCreate(
                ['invoice_id' => $invoice->id],
                ['amount_minor' => 375000],
            );

            $eventInquiry = Inquiry::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'REQ-2026-000002'],
                [
                    'workspace_customer_id' => $guestCustomer->id,
                    'service_id' => $event->id,
                    'booking_model' => BookingModel::EventDate,
                    'status' => InquiryStatus::UnderReview,
                    'source' => 'PUBLIC',
                    'booker_name' => 'Rani Wijaya',
                    'booker_email' => 'rani@example.test',
                    'booker_phone' => '+6281277778888',
                    'service_snapshot' => [
                        'name' => $event->name,
                        'booking_model' => 'EVENT_DATE',
                        'currency' => 'IDR',
                        'base_price_minor' => 3500000,
                    ],
                    'requested_date' => now()->addDays(21)->toDateString(),
                    'requested_start_time' => '09:00',
                    'requested_end_time' => '13:00',
                    'timezone' => 'Asia/Jakarta',
                    'location' => 'Hotel Mulia, Jakarta',
                    'answers' => ['event_name' => 'Peluncuran produk', 'expected_guests' => 120],
                    'idempotency_key' => 'demo-event-1',
                ],
            );

            Booking::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'BKG-2026-000002'],
                [
                    'inquiry_id' => $eventInquiry->id,
                    'workspace_customer_id' => $guestCustomer->id,
                    'service_id' => $event->id,
                    'booking_model' => BookingModel::EventDate,
                    'status' => BookingStatus::PendingReview,
                    'timezone' => 'Asia/Jakarta',
                    'local_date' => $eventInquiry->requested_date,
                    'local_start_time' => '09:00',
                    'local_end_time' => '13:00',
                    'service_snapshot' => $eventInquiry->service_snapshot,
                    'agreed_total_minor' => 3500000,
                    'currency' => 'IDR',
                    'location' => 'Hotel Mulia, Jakarta',
                ],
            );

            $projectInquiry = Inquiry::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'REQ-2026-000003'],
                [
                    'workspace_customer_id' => $guestCustomer->id,
                    'service_id' => $project->id,
                    'booking_model' => BookingModel::ProjectQuote,
                    'status' => InquiryStatus::Quoted,
                    'source' => 'PUBLIC',
                    'booker_name' => 'Rani Wijaya',
                    'booker_email' => 'rani@example.test',
                    'booker_phone' => '+6281277778888',
                    'service_snapshot' => [
                        'name' => $project->name,
                        'booking_model' => 'PROJECT_QUOTE',
                        'currency' => 'IDR',
                        'base_price_minor' => 0,
                    ],
                    'answers' => [
                        'project_title' => 'Video peluncuran seri baru',
                        'brief' => 'Kami membutuhkan video 60 detik untuk peluncuran seri produk baru, termasuk syuting studio dan behind the scenes.',
                    ],
                    'budget_minor' => 45000000,
                    'target_deadline' => now()->addDays(45)->toDateString(),
                    'timezone' => 'Asia/Jakarta',
                    'idempotency_key' => 'demo-project-1',
                ],
            );

            $quotation = Quotation::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'reference' => 'QTN-2026-000001'],
                [
                    'inquiry_id' => $projectInquiry->id,
                    'version' => 1,
                    'status' => QuotationStatus::Sent,
                    'currency' => 'IDR',
                    'subtotal_minor' => 42000000,
                    'discount_minor' => 0,
                    'total_minor' => 42000000,
                    'deposit_percent' => 30,
                    'valid_until' => now()->addDays(14)->toDateString(),
                    'terms' => 'Harga mencakup pra-produksi, 1 hari syuting, editing, dan 2 revisi. Transport luar Jakarta ditagih terpisah.',
                    'sent_at' => now(),
                ],
            );

            $quotation->items()->updateOrCreate(
                ['description' => 'Produksi video 60 detik'],
                ['quantity' => 1, 'unit_price_minor' => 35000000, 'total_minor' => 35000000, 'sort_order' => 0],
            );
            $quotation->items()->updateOrCreate(
                ['description' => 'Behind the scenes'],
                ['quantity' => 1, 'unit_price_minor' => 7000000, 'total_minor' => 7000000, 'sort_order' => 1],
            );

            $this->syncSequences($workspace);

            $this->command->info('Demo login: owner@ronce.test / password');
            $this->command->info('Customer login: customer@example.test / password');
            $this->command->info('Public page: '.route('public.business', ['workspace' => $workspace->slug]));
            $this->command->info('Workspace: '.route('workspace.dashboard', ['workspace' => $workspace->slug]));
        });
    }

    /**
     * Align the document counters with the references written by this seeder.
     *
     * The demo records are inserted with fixed references, so without this the
     * counter stays at zero and the next public submission collides with
     * `REQ-2026-000001` and fails with a 500.
     */
    protected function syncSequences(Workspace $workspace): void
    {
        $year = now()->year;

        $counters = [
            'inquiry' => $workspace->inquiries()->count(),
            'quotation' => $workspace->quotations()->count(),
            'booking' => $workspace->bookings()->count(),
            'job' => $workspace->jobs()->count(),
            'invoice' => $workspace->invoices()->count(),
            'payment' => $workspace->payments()->count(),
        ];

        foreach ($counters as $type => $count) {
            DocumentSequence::query()->updateOrCreate(
                ['workspace_id' => $workspace->id, 'key' => "{$type}:{$year}"],
                ['last_number' => $count],
            );
        }
    }

    protected function user(string $name, string $email): User
    {
        return User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'email_verified_at' => now(),
                'password' => 'password',
            ],
        );
    }
}
