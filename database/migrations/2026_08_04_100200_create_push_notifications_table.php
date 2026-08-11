<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->nullable()->constrained('push_templates')->nullOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('image')->nullable();
            $table->string('icon')->nullable();
            $table->string('badge')->nullable();
            $table->string('url')->nullable();
            $table->json('action_buttons')->nullable();
            $table->string('priority')->default('normal');
            $table->unsignedInteger('ttl')->default(86400);
            $table->string('send_type')->default('manual'); // manual, automated, test
            $table->json('target')->nullable(); // targeting config
            $table->string('status')->default('draft'); // draft, scheduled, sending, sent, failed, cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->json('stats')->nullable();
            $table->timestamps();

            $table->index(['status', 'send_type']);
        });

        Schema::create('push_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('push_notifications')->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained('push_subscribers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('queued'); // queued, delivered, opened, clicked, dismissed, failed
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['notification_id', 'subscriber_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_recipients');
        Schema::dropIfExists('push_notifications');
    }
};
