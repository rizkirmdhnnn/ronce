<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('actor_type')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action', 80);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('notification_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event', 80);
            $table->string('recipient_email')->nullable();
            $table->jsonb('payload')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'available_at']);
        });

        Schema::create('booking_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 30)->default('SECURE_TOKEN');
            $table->timestamp('claimed_at');
            $table->timestamps();

            $table->unique(['workspace_customer_id', 'customer_account_id']);
            $table->index('customer_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_claims');
        Schema::dropIfExists('notification_outbox');
        Schema::dropIfExists('activity_logs');
    }
};
