<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // sms_providers — bring the previously-applied table in line with the current schema
        $this->addColumnIfMissing('sms_providers', 'driver', 'string');
        $this->addColumnIfMissing('sms_providers', 'is_default', 'boolean', false);
        $this->addColumnIfMissing('sms_providers', 'sender', 'string');
        $this->addColumnIfMissing('sms_providers', 'config_fields', 'json');
        $this->addColumnIfMissing('sms_providers', 'config', 'json');
        $this->addColumnIfMissing('sms_providers', 'timeout', 'integer');
        $this->addColumnIfMissing('sms_providers', 'max_per_minute', 'integer');
        $this->addColumnIfMissing('sms_providers', 'description', 'text');

        // sms_shortcodes — add current columns and backfill from the legacy key/label columns
        $this->addColumnIfMissing('sms_shortcodes', 'code', 'string');
        $this->addColumnIfMissing('sms_shortcodes', 'name', 'string');
        $this->addColumnIfMissing('sms_shortcodes', 'variables', 'json');
        $this->addColumnIfMissing('sms_shortcodes', 'has_value', 'boolean', false);
        $this->addColumnIfMissing('sms_shortcodes', 'is_active', 'boolean', true);
        $this->addColumnIfMissing('sms_shortcodes', 'description', 'text');

        // sms_settings — add single-row config columns alongside the legacy key/value pair
        $this->addColumnIfMissing('sms_settings', 'default_provider_id', 'bigint');
        $this->addColumnIfMissing('sms_settings', 'app_name', 'string');
        $this->addColumnIfMissing('sms_settings', 'status', 'string', 'active');
        $this->addColumnIfMissing('sms_settings', 'log_enabled', 'boolean', true);
        $this->addColumnIfMissing('sms_settings', 'log_level', 'string', 'all');
        $this->addColumnIfMissing('sms_settings', 'sms_ir_token', 'string');
    }

    public function down(): void
    {
        Schema::table('sms_settings', function (Blueprint $table) {
            $table->dropColumn([
                'default_provider_id',
                'app_name',
                'status',
                'log_enabled',
                'log_level',
                'sms_ir_token',
            ]);
        });

        Schema::table('sms_shortcodes', function (Blueprint $table) {
            $table->dropColumn(['code', 'name', 'variables', 'has_value', 'is_active', 'description']);
        });

        Schema::table('sms_providers', function (Blueprint $table) {
            $table->dropColumn([
                'driver',
                'is_default',
                'sender',
                'config_fields',
                'config',
                'timeout',
                'max_per_minute',
                'description',
            ]);
        });
    }

    private function addColumnIfMissing(string $table, string $column, string $type, mixed $default = null): void
    {
        if (Schema::hasColumn($table, $column)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($column, $type, $default) {
            $col = match ($type) {
                'boolean' => $table->boolean($column),
                'json' => $table->json($column)->nullable(),
                'text' => $table->text($column)->nullable(),
                'integer' => $table->integer($column)->nullable(),
                'bigint' => $table->unsignedBigInteger($column)->nullable(),
                default => $table->string($column),
            };

            if ($default !== null) {
                $col->default($default);
            }
        });
    }
};