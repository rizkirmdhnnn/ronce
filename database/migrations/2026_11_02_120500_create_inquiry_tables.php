<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40);
            $table->string('booking_model', 20);
            $table->string('status', 30)->default('NEW');
            $table->string('source', 30)->default('PUBLIC');
            $table->string('booker_name');
            $table->string('booker_email')->nullable();
            $table->string('booker_phone')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_email')->nullable();
            $table->string('recipient_phone')->nullable();
            $table->jsonb('service_snapshot');
            $table->jsonb('answers')->nullable();
            $table->date('requested_date')->nullable();
            $table->date('requested_end_date')->nullable();
            $table->string('requested_start_time', 5)->nullable();
            $table->string('requested_end_time', 5)->nullable();
            $table->string('timezone', 64);
            $table->unsignedBigInteger('budget_minor')->nullable();
            $table->date('target_deadline')->nullable();
            $table->text('location')->nullable();
            $table->text('internal_notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('workspace_memberships')->nullOnDelete();
            $table->string('idempotency_key', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'reference']);
            $table->unique(['workspace_id', 'idempotency_key']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'created_at']);
        });

        Schema::create('secure_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('purpose', 40)->default('guest_access');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['workspace_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secure_access_tokens');
        Schema::dropIfExists('inquiries');
    }
};
