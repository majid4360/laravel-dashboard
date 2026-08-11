<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        return [
            'type' => fake()->randomElement(['simple', 'variable', 'downloadable', 'external']),
            'sku' => strtoupper(fake()->bothify('SKU-####-????')),
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name),
            'description' => fake()->paragraphs(3, true),
            'short_description' => fake()->sentence(),
            'status' => fake()->randomElement(['draft', 'published']),
            'visibility' => 'catalog',
            'featured' => fake()->boolean(20),
            'sold_count' => fake()->numberBetween(0, 500),
            'views' => fake()->numberBetween(0, 5000),
            'main_image' => null,
            'brand_id' => Brand::inRandomOrder()->first()?->id,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Product $product) {
            if ($product->meta) {
                $product->meta->update([
                    'regular_price' => fake()->randomFloat(2, 10, 999),
                    'sale_price' => fake()->boolean(30) ? fake()->randomFloat(2, 5, 50) : null,
                    'manage_stock' => fake()->boolean(),
                    'stock_status' => 'instock',
                    'stock_quantity' => fake()->numberBetween(0, 200),
                    'weight' => fake()->randomFloat(2, 0.1, 50),
                    'length' => fake()->randomFloat(1, 5, 100),
                    'width' => fake()->randomFloat(1, 5, 100),
                    'height' => fake()->randomFloat(1, 5, 100),
                    'tax_status' => 'taxable',
                ]);
            }
        });
    }
}
