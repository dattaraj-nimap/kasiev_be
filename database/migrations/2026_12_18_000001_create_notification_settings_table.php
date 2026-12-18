<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained('organisations')->cascadeOnDelete();
            $table->string('event_key', 80);
            $table->string('event_name', 180);
            $table->string('category', 60);
            $table->boolean('is_inapp_enabled')->default(true);
            $table->boolean('is_email_enabled')->default(false);
            $table->boolean('is_sms_enabled')->default(false);
            $table->string('recipient_scope', 80);
            $table->string('notify_label', 180)->nullable();
            $table->text('custom_emails')->nullable();
            $table->string('inapp_title_template', 200)->nullable();
            $table->text('inapp_body_template')->nullable();
            $table->string('email_subject_template', 200)->nullable();
            $table->text('email_body_template')->nullable();
            $table->text('sms_body_template')->nullable();
            $table->json('placeholders')->nullable();
            $table->timestamps();

            $table->unique(['organisation_id', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};

