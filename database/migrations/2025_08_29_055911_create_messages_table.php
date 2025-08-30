<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->enum('message_type', ['sms', 'email']);
            $table->foreignId('group_id')->nullable()
                ->constrained('groups')
                ->onDelete('cascade');
            // For ad-hoc recipients (comma-separated list of emails or phones)
            $table->longText('recipients')->nullable();
            // Email subject (only for email)
            $table->string('email_subject')->nullable();
            // Message body (for both SMS and email)
            $table->longText('message_body');
            // Status of the message
            $table->enum('status', ['draft', 'scheduled', 'sent', 'failed', 'permanently_failed'])->default('draft');
            // If scheduled for later
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('next_retry_at')->nullable();
            $table->unsignedInteger('max_retries')->default(3);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
