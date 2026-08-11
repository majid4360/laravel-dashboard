<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create the payment_gateways table (technical integrations)
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_enabled')->default(false);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('toman_to_rial')->default(false);
            $table->boolean('direct_redirect')->default(false);
            $table->boolean('test_mode')->default(false);
            $table->json('api_keys')->nullable();
            $table->string('callback_url')->nullable();
            $table->decimal('min_amount', 12, 2)->nullable();
            $table->decimal('max_amount', 12, 2)->nullable();
            $table->timestamps();
        });

        // 2. Add gateway_id FK to payment_methods
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->foreignId('gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete()->after('id');
        });

        // 3. Migrate existing gateway rows from payment_methods into payment_gateways
        $methods = DB::table('payment_methods')->where('type', '!=', 'manual')->get();
        foreach ($methods as $m) {
            $gatewayId = DB::table('payment_gateways')->insertGetId([
                'name'            => $m->name,
                'slug'            => $m->slug,
                'is_enabled'      => $m->is_enabled,
                'description'     => $m->description,
                'sort_order'      => $m->sort_order,
                'toman_to_rial'   => $m->toman_to_rial,
                'direct_redirect' => $m->direct_redirect,
                'test_mode'       => $m->test_mode,
                'api_keys'        => $m->api_keys,
                'callback_url'    => $m->callback_url,
                'min_amount'      => $m->min_amount,
                'max_amount'      => $m->max_amount,
                'created_at'      => $m->created_at,
                'updated_at'      => $m->updated_at,
            ]);

            DB::table('payment_methods')->where('id', $m->id)->update([
                'gateway_id' => $gatewayId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
        if (Schema::hasColumn('payment_methods', 'gateway_id')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->dropForeign(['gateway_id']);
                $table->dropColumn('gateway_id');
            });
        }
    }
};
