<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('workspace_customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40);
            $table->string('booking_model', 20);
            $table->string('status', 30)->default('PENDING_REVIEW');
            $table->string('timezone', 64);
            $table->timestampTz('start_at')->nullable();
            $table->timestampTz('end_at')->nullable();
            $table->date('local_date')->nullable();
            $table->date('local_end_date')->nullable();
            $table->string('local_start_time', 5)->nullable();
            $table->string('local_end_time', 5)->nullable();
            $table->jsonb('service_snapshot');
            $table->unsignedBigInteger('agreed_total_minor')->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->text('location')->nullable();
            $table->text('notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->jsonb('rescheduled_from')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'reference']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'start_at']);
            $table->index(['workspace_id', 'local_date']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
            DB::statement(
                "ALTER TABLE bookings ADD CONSTRAINT bookings_no_overlap
                 EXCLUDE USING gist (
                    workspace_id WITH =,
                    tstzrange(start_at, end_at, '[]') WITH &&
                 )
                 WHERE (status = 'CONFIRMED' AND start_at IS NOT NULL AND end_at IS NOT NULL)"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_no_overlap');
        }

        Schema::dropIfExists('bookings');
    }
};
