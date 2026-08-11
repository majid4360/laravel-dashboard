<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('authority')->nullable()->after('reference_number');
            $table->string('gateway_reference')->nullable()->after('authority');
            $table->string('error_code')->nullable()->after('status');
            $table->text('error_message')->nullable()->after('error_code');
            $table->string('ip_address', 45)->nullable()->after('error_message');
            $table->json('verification_json')->nullable()->after('response');
            $table->json('callback_json')->nullable()->after('verification_json');
            $table->decimal('amount_sent_to_bank', 12, 2)->nullable()->after('amount');
            $table->index('authority');
            $table->index(['gateway_reference', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['gateway_reference', 'status']);
            $table->dropIndex(['authority']);
            $table->dropColumn(['authority', 'gateway_reference', 'error_code', 'error_message', 'ip_address', 'verification_json', 'callback_json', 'amount_sent_to_bank']);
        });
    }
};
