<?php

namespace Database\Seeders;

use App\Models\SeoSetting;
use Illuminate\Database\Seeder;

class SeoSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'website_name' => config('app.name', 'Laravel'),
            'website_alternate_name' => '',
            'website_description' => 'Your online store.',
            'default_separator' => '|',
            'logo_url' => '',
            'homepage_title' => '{site_name}',
            'homepage_description' => 'Welcome to our store.',
            'homepage_keywords' => '',
            'default_title_template' => '{title} {separator} {site_name}',
            'product_title_template' => 'Buy {product_name} Online {separator} {site_name}',
            'category_title_template' => '{category} Products {separator} {site_name}',
            'robots_disallow' => '[]',
            'sitemap_include_products' => '1',
            'sitemap_include_categories' => '1',
            'sitemap_include_posts' => '1',
            'sitemap_include_brands' => '1',
        ];

        foreach ($defaults as $key => $value) {
            if (!SeoSetting::where('key', $key)->exists()) {
                SeoSetting::set($key, $value);
            }
        }
    }
}
