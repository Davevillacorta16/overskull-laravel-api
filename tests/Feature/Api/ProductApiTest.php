<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_products(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'data.items');
    }

    public function test_it_creates_a_product(): void
    {
        $category = Category::factory()->create();

        $response = $this->postJson('/api/products', [
            'name' => 'Laptop',
            'description' => 'A powerful laptop',
            'price' => 999.99,
            'stock' => 10,
            'category_id' => $category->id,
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.name', 'Laptop');

        $this->assertDatabaseHas('products', ['name' => 'Laptop']);
    }

    public function test_it_fails_to_create_an_invalid_product(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => '',
            'price' => -5,
            'stock' => -1,
            'category_id' => 999,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['name', 'price', 'stock', 'category_id']);
    }

    public function test_it_returns_404_for_a_nonexistent_product(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_it_deletes_a_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_it_shows_a_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.category.id', $product->category_id);
    }

    public function test_it_updates_a_product(): void
    {
        $product = Product::factory()->create(['name' => 'Old name', 'stock' => 5]);

        $response = $this->putJson("/api/products/{$product->id}", [
            'name' => 'New name',
            'stock' => 20,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.stock', 20);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'New name', 'stock' => 20]);
    }

    public function test_it_paginates_products(): void
    {
        Product::factory()->count(20)->create();

        $firstPage = $this->getJson('/api/products');

        $firstPage->assertStatus(200)
            ->assertJsonCount(15, 'data.items')
            ->assertJsonPath('data.pagination.current_page', 1)
            ->assertJsonPath('data.pagination.last_page', 2)
            ->assertJsonPath('data.pagination.total', 20);

        $secondPage = $this->getJson('/api/products?page=2');

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data.items')
            ->assertJsonPath('data.pagination.current_page', 2);
    }

    public function test_it_fails_when_price_is_not_greater_than_zero(): void
    {
        $category = Category::factory()->create();

        $response = $this->postJson('/api/products', [
            'name' => 'Free item',
            'price' => 0,
            'stock' => 10,
            'category_id' => $category->id,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['price']);
    }

    public function test_it_fails_when_stock_is_negative(): void
    {
        $category = Category::factory()->create();

        $response = $this->postJson('/api/products', [
            'name' => 'Negative stock item',
            'price' => 10,
            'stock' => -1,
            'category_id' => $category->id,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['stock']);
    }

    public function test_it_fails_to_create_a_product_with_a_nonexistent_category(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Orphan product',
            'price' => 10,
            'stock' => 5,
            'category_id' => 99999,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_it_returns_product_statistics(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'stock' => 5]);
        Product::factory()->create(['category_id' => $category->id, 'stock' => 3]);
        Product::factory()->create(['category_id' => $category->id, 'stock' => 20]);

        $response = $this->getJson('/api/products/stats?low_stock_threshold=10');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.total_products', 3)
            ->assertJsonPath('data.total_categories', 1)
            ->assertJsonPath('data.total_stock', 28)
            ->assertJsonPath('data.low_stock_threshold', 10)
            ->assertJsonCount(2, 'data.low_stock_products');
    }

    public function test_it_uses_a_default_low_stock_threshold(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'stock' => 5]);

        $response = $this->getJson('/api/products/stats');

        $response->assertStatus(200)
            ->assertJsonPath('data.low_stock_threshold', 10);
    }

    public function test_it_fails_stats_with_a_non_integer_threshold(): void
    {
        foreach (['abc', '1.5', 'xyz123'] as $invalidThreshold) {
            $response = $this->getJson("/api/products/stats?low_stock_threshold={$invalidThreshold}");

            $response->assertStatus(422)
                ->assertJson(['success' => false])
                ->assertJsonStructure(['success', 'message', 'errors'])
                ->assertJsonValidationErrors(['low_stock_threshold']);
        }
    }
}
