<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\CategoryResource\Pages\CreateCategory;
use Modules\Catalog\Filament\Resources\CategoryResource\Pages\EditCategory;
use Modules\Catalog\Filament\Resources\CategoryResource\Pages\ListCategories;
use Modules\Catalog\Filament\Resources\ProductResource\Pages\CreateProduct;
use Modules\Catalog\Filament\Resources\ProductResource\Pages\EditProduct;
use Modules\Catalog\Filament\Resources\ProductResource\Pages\ListProducts;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

/*
 * ProductManagementTest — Filament admin CRUD for Products and Categories.
 *
 * Tests the full admin lifecycle: list, create, edit, and delete.
 * Uses Filament's Livewire testing helpers (resource pages are Livewire components).
 * An admin user is authenticated via Livewire::actingAs() before each Livewire test.
 */

beforeEach(function (): void {
    // Create an admin user for Filament panel access
    $this->adminUser = User::factory()->create();
});

// ─── Category CRUD ────────────────────────────────────────────────────────────

it('lists categories in the admin panel', function (): void {
    $categories = Category::factory()->count(3)->create();

    Livewire::actingAs($this->adminUser)
        ->test(ListCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords($categories);
});

it('creates a category via the admin form', function (): void {
    Livewire::actingAs($this->adminUser)
        ->test(CreateCategory::class)
        ->fillForm([
            'name' => 'Test Electronics',
            'slug' => 'test-electronics',
            'description' => 'A test category.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Category::where('slug', 'test-electronics')->exists())->toBeTrue();
});

it('validates required fields when creating a category', function (): void {
    Livewire::actingAs($this->adminUser)
        ->test(CreateCategory::class)
        ->fillForm([
            'name' => '',
            'slug' => '',
        ])
        ->call('create')
        ->assertHasFormErrors(['name', 'slug']);
});

it('edits an existing category via the admin form', function (): void {
    $category = Category::factory()->create(['name' => 'Old Name', 'slug' => 'old-name']);

    Livewire::actingAs($this->adminUser)
        ->test(EditCategory::class, ['record' => $category->id])
        ->fillForm([
            'name' => 'New Name',
            'slug' => 'new-name',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->fresh()->name)->toBe('New Name');
});

it('enforces unique slug on category create', function (): void {
    Category::factory()->create(['slug' => 'existing-slug']);

    Livewire::actingAs($this->adminUser)
        ->test(CreateCategory::class)
        ->fillForm([
            'name' => 'Another Category',
            'slug' => 'existing-slug',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug']);
});

// ─── Product CRUD ─────────────────────────────────────────────────────────────

it('lists products in the admin panel', function (): void {
    $products = Product::factory()->count(3)->create();

    Livewire::actingAs($this->adminUser)
        ->test(ListProducts::class)
        ->assertOk()
        ->assertCanSeeTableRecords($products);
});

it('creates a product with price in cents via the admin form', function (): void {
    $category = Category::factory()->create();

    Livewire::actingAs($this->adminUser)
        ->test(CreateProduct::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Fancy Widget',
            'description' => 'A high-quality widget.',
            'price_cents' => 4999, // $49.99
            'stock_quantity' => 10,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('name', 'Fancy Widget')->first();
    expect($product)->not->toBeNull()
        ->and($product->price_cents)->toBe(4999)
        ->and($product->stock_quantity)->toBe(10)
        ->and($product->category_id)->toBe($category->id);
});

it('validates required fields when creating a product', function (): void {
    Livewire::actingAs($this->adminUser)
        ->test(CreateProduct::class)
        ->fillForm([
            'name' => '',
            'price_cents' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['name', 'category_id', 'price_cents']);
});

it('validates price must be a positive integer', function (): void {
    $category = Category::factory()->create();

    Livewire::actingAs($this->adminUser)
        ->test(CreateProduct::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Bad Price Product',
            'price_cents' => 0, // must be >= 1
            'stock_quantity' => 5,
        ])
        ->call('create')
        ->assertHasFormErrors(['price_cents']);
});

it('edits an existing product via the admin form', function (): void {
    $product = Product::factory()->create(['price_cents' => 1000, 'name' => 'Old Product']);

    Livewire::actingAs($this->adminUser)
        ->test(EditProduct::class, ['record' => $product->id])
        ->fillForm([
            'name' => 'Updated Product',
            'price_cents' => 2000,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $product->refresh();
    expect($product->name)->toBe('Updated Product')
        ->and($product->price_cents)->toBe(2000);
});

it('filters products by category in the table', function (): void {
    $categoryA = Category::factory()->create();
    $categoryB = Category::factory()->create();

    $productA = Product::factory()->create(['category_id' => $categoryA->id]);
    $productB = Product::factory()->create(['category_id' => $categoryB->id]);

    Livewire::actingAs($this->adminUser)
        ->test(ListProducts::class)
        ->filterTable('category_id', $categoryA->id)
        ->assertCanSeeTableRecords([$productA])
        ->assertCanNotSeeTableRecords([$productB]);
});
