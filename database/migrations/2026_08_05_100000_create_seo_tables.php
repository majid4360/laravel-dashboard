<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('seo_metas', function (Blueprint $table) {
            $table->id();
            $table->morphs('seoable');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->json('focus_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->json('robots')->nullable(); // index, follow, archive, snippet, imageindex, translate
            $table->string('breadcrumb_title')->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('twitter_title')->nullable();
            $table->text('twitter_description')->nullable();
            $table->string('twitter_image')->nullable();
            $table->string('twitter_card')->nullable(); // summary, summary_large_image
            $table->json('schema')->nullable(); // manual schema override
            $table->json('schema_types')->nullable(); // enabled auto schema types
            $table->unsignedInteger('score')->nullable();
            $table->timestamps();
        });

        Schema::create('seo_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_url');
            $table->string('new_url')->nullable();
            $table->string('status_code')->default('301'); // 301, 302, 307, 410, 451
            $table->unsignedInteger('hit_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('old_url');
            $table->index(['is_active']);
        });

        Schema::create('seo_404_logs', function (Blueprint $table) {
            $table->id();
            $table->string('url');
            $table->string('referrer')->nullable();
            $table->string('ip')->nullable();
            $table->string('user_agent')->nullable();
            $table->unsignedInteger('hit_count')->default(1);
            $table->timestamps();

            $table->index(['url']);
        });

        Schema::create('seo_sitemap_items', function (Blueprint $table) {
            $table->id();
            $table->string('sitemap_type')->default('pages'); // products, categories, posts, brands, services, portfolios, images, videos, custom
            $table->string('url');
            $table->string('priority')->default('0.5');
            $table->string('change_frequency')->default('weekly'); // always, hourly, daily, weekly, monthly, yearly, never
            $table->timestamp('last_modified')->nullable();
            $table->boolean('include')->default(true);
            $table->timestamps();

            $table->index(['sitemap_type', 'include']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_sitemap_items');
        Schema::dropIfExists('seo_404_logs');
        Schema::dropIfExists('seo_redirects');
        Schema::dropIfExists('seo_metas');
        Schema::dropIfExists('seo_settings');
    }
};
