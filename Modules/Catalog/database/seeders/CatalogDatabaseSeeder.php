<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

class CatalogDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo categories that cover a realistic e-commerce taxonomy
        $electronics = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'description' => 'Gadgets, devices, and accessories for the modern home.',
        ]);

        $clothing = Category::factory()->create([
            'name' => 'Clothing',
            'slug' => 'clothing',
            'description' => 'Apparel for every season and occasion.',
        ]);

        $books = Category::factory()->create([
            'name' => 'Books',
            'slug' => 'books',
            'description' => 'Fiction, non-fiction, and technical reading.',
        ]);

        // Electronics products — prices in cents
        Product::factory()->create([
            'category_id' => $electronics->id,
            'name' => 'Wireless Noise-Cancelling Headphones',
            'description' => 'Over-ear headphones with 30h battery life and active noise cancellation.',
            'price_cents' => 29999, // $299.99
            'stock_quantity' => 42,
        ]);

        Product::factory()->create([
            'category_id' => $electronics->id,
            'name' => 'USB-C Charging Hub (7-port)',
            'description' => 'Compact hub with HDMI, USB-A, USB-C PD, and SD card slots.',
            'price_cents' => 7999, // $79.99
            'stock_quantity' => 120,
        ]);

        Product::factory()->create([
            'category_id' => $electronics->id,
            'name' => 'Mechanical Keyboard TKL',
            'description' => 'Tenkeyless mechanical keyboard with Cherry MX Red switches, RGB backlight.',
            'price_cents' => 12999, // $129.99
            'stock_quantity' => 0, // out-of-stock demo
        ]);

        // Clothing products
        Product::factory()->create([
            'category_id' => $clothing->id,
            'name' => 'Merino Wool Crew-Neck Sweater',
            'description' => '100% merino wool, lightweight and breathable. Available in 8 colours.',
            'price_cents' => 8999, // $89.99
            'stock_quantity' => 65,
        ]);

        Product::factory()->create([
            'category_id' => $clothing->id,
            'name' => 'Slim-Fit Chino Trousers',
            'description' => 'Smart-casual chinos in stretch cotton, machine washable.',
            'price_cents' => 5999, // $59.99
            'stock_quantity' => 30,
        ]);

        // Books
        Product::factory()->create([
            'category_id' => $books->id,
            'name' => 'Clean Architecture (Robert C. Martin)',
            'description' => 'A craftsman\'s guide to software structure and design.',
            'price_cents' => 3999, // $39.99
            'stock_quantity' => 200,
        ]);

        Product::factory()->create([
            'category_id' => $books->id,
            'name' => 'Domain-Driven Design (Eric Evans)',
            'description' => 'Tackling complexity in the heart of software.',
            'price_cents' => 4499, // $44.99
            'stock_quantity' => 85,
        ]);
    }
}
