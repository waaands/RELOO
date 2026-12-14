<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedbacks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            // Konteks laporan pesan chat (diisi hanya jika feedback berupa laporan pesan).
            $table->unsignedBigInteger('reported_message_id')->nullable()->index();
            $table->unsignedBigInteger('reported_conversation_id')->nullable()->index();
            $table->unsignedBigInteger('reported_message_sender_id')->nullable()->index();
            $table->string('reported_message_sender_name')->nullable();
            $table->string('reported_message_sender_email')->nullable();
            $table->string('reported_message_type', 30)->nullable();
            $table->text('reported_message_body')->nullable();
            $table->string('reported_message_image_path')->nullable();
            $table->timestamp('reported_message_sent_at')->nullable();
            $table->string('reported_conversation_product_title')->nullable();

            $table->string('category', 100)->nullable();
            $table->string('title');
            $table->text('description');
            $table->string('status', 20)->default('pending');
            $table->text('admin_response')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('product_id');
        });

        Schema::create('feedback_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('feedback_id')->constrained('feedbacks')->cascadeOnDelete();
            $table->string('disk', 20)->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_handling_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('feedback_id')->constrained('feedbacks')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('response')->nullable();
            $table->timestamps();
        });

        Schema::create('moderation_appeals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_moderation_event_id')->constrained('product_moderation_events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->string('evidence_disk', 20)->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_original_name')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('admin_response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['product_moderation_event_id', 'user_id'], 'moderation_appeals_event_user_unique');
            $table->index(['product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_appeals');
        Schema::dropIfExists('feedback_handling_logs');
        Schema::dropIfExists('feedback_attachments');
        Schema::dropIfExists('feedbacks');
    }
};
