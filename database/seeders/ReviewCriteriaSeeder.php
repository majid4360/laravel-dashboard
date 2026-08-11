<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ReviewCriterion;
use Illuminate\Database\Seeder;

class ReviewCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'Global' => [
                ['name' => 'Quality', 'scale' => '5'],
                ['name' => 'Value for Money', 'scale' => '5'],
                ['name' => 'Features', 'scale' => '5'],
                ['name' => 'Ease of Use', 'scale' => '5'],
            ],
            'Electronics' => [
                ['name' => 'Build Quality', 'scale' => '5'],
                ['name' => 'Performance', 'scale' => '5'],
                ['name' => 'Battery', 'scale' => '5'],
                ['name' => 'Camera', 'scale' => '5'],
                ['name' => 'Display', 'scale' => '5'],
                ['name' => 'Ease of Use', 'scale' => '5'],
            ],
            'Clothing' => [
                ['name' => 'Fabric Quality', 'scale' => '5'],
                ['name' => 'Fit', 'scale' => '5'],
                ['name' => 'Comfort', 'scale' => '5'],
                ['name' => 'Appearance', 'scale' => '5'],
                ['name' => 'Value for Money', 'scale' => '5'],
            ],
            'Furniture' => [
                ['name' => 'Material Quality', 'scale' => '5'],
                ['name' => 'Durability', 'scale' => '5'],
                ['name' => 'Assembly', 'scale' => '5'],
                ['name' => 'Comfort', 'scale' => '5'],
                ['name' => 'Design', 'scale' => '5'],
            ],
            'Phones' => [
                ['name' => 'Performance', 'scale' => '10'],
                ['name' => 'Camera', 'scale' => '10'],
                ['name' => 'Battery Life', 'scale' => '10'],
                ['name' => 'Display', 'scale' => '10'],
                ['name' => 'Software Experience', 'scale' => '10'],
            ],
            'Laptops' => [
                ['name' => 'Performance', 'scale' => '10'],
                ['name' => 'Build Quality', 'scale' => '10'],
                ['name' => 'Battery', 'scale' => '10'],
                ['name' => 'Keyboard & Trackpad', 'scale' => '10'],
                ['name' => 'Ports', 'scale' => '10'],
            ],
            'Headphones' => [
                ['name' => 'Sound Quality', 'scale' => '10'],
                ['name' => 'Comfort', 'scale' => '10'],
                ['name' => 'Noise Cancelling', 'scale' => '10'],
                ['name' => 'Battery', 'scale' => '10'],
                ['name' => 'Build Quality', 'scale' => '10'],
            ],
            'Shoes' => [
                ['name' => 'Fit', 'scale' => '5'],
                ['name' => 'Comfort', 'scale' => '5'],
                ['name' => 'Durability', 'scale' => '5'],
                ['name' => 'Traction', 'scale' => '5'],
                ['name' => 'Style', 'scale' => '5'],
            ],
            'T-Shirts' => [
                ['name' => 'Fabric Quality', 'scale' => '5'],
                ['name' => 'Fit', 'scale' => '5'],
                ['name' => 'Comfort', 'scale' => '5'],
                ['name' => 'Color Fastness', 'scale' => '5'],
                ['name' => 'Value for Money', 'scale' => '5'],
            ],
        ];

        foreach ($defaults as $categoryName => $criteria) {
            $category = Category::where('name', $categoryName)->first();
            $categoryId = $categoryName === 'Global' ? null : $category?->id;
            if ($categoryName !== 'Global' && !$category) {
                continue;
            }

            foreach ($criteria as $i => $c) {
                ReviewCriterion::updateOrCreate(
                    [
                        'category_id' => $categoryId,
                        'name' => $c['name'],
                    ],
                    [
                        'scale' => $c['scale'],
                        'type' => 'slider',
                        'sort_order' => $i,
                        'is_required' => true,
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
