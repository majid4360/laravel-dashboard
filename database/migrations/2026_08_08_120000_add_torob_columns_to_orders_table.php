<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'torob_clid')) {
                $table->string('torob_clid', 200)->nullable()->after('checkout_key')->index();
            }
            if (!Schema::hasColumn('orders', 'torob_synced_at')) {
                $table->timestamp('torob_synced_at')->nullable()->after('torob_clid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['torob_clid']);
            $table->dropColumn(['torob_clid', 'torob_synced_at']);
        });
    }
};