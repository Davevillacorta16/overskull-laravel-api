<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_category(): void
    {
        $response = $this->postJson('/api/categories', [
            'name' => 'Electronics',
            'description' => 'Electronic devices',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonPath('data.name', 'Electronics');

        $this->assertDatabaseHas('categories', ['name' => 'Electronics']);
    }

    public function test_it_fails_to_create_a_category_without_a_name(): void
    {
        $response = $this->postJson('/api/categories', [
            'description' => 'Missing name',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['name']);
    }

    public function test_it_deletes_a_category_without_products(): void
    {
        $category = Category::factory()->create();

        $response = $this->deleteJson("/api/categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_it_blocks_deleting_a_category_with_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $response = $this->deleteJson("/api/categories/{$category->id}");

        $response->assertStatus(409)
            ->assertJson(['success' => false]);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_creating_a_category_returns_products_count(): void
    {
        $response = $this->postJson('/api/categories', [
            'name' => 'Electronics',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.products_count', 0);
    }

    public function test_updating_a_category_returns_products_count(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(2)->create(['category_id' => $category->id]);

        $response = $this->putJson("/api/categories/{$category->id}", [
            'description' => 'Updated description',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.products_count', 2);
    }

    public function test_it_does_not_allow_duplicate_category_names(): void
    {
        Category::factory()->create(['name' => 'Electronics']);

        $response = $this->postJson('/api/categories', [
            'name' => 'Electronics',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['name']);
    }

    public function test_it_allows_updating_a_category_while_keeping_its_own_name(): void
    {
        $category = Category::factory()->create(['name' => 'Electronics']);

        $response = $this->putJson("/api/categories/{$category->id}", [
            'name' => 'Electronics',
            'description' => 'Updated description',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.description', 'Updated description');
    }

    public function test_it_does_not_allow_renaming_a_category_to_an_existing_name(): void
    {
        Category::factory()->create(['name' => 'Electronics']);
        $category = Category::factory()->create(['name' => 'Furniture']);

        $response = $this->putJson("/api/categories/{$category->id}", [
            'name' => 'Electronics',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['name']);
    }

    public function test_it_shows_a_category(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(3)->create(['category_id' => $category->id]);

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.products_count', 3);
    }

    public function test_it_returns_404_for_a_nonexistent_category(): void
    {
        $response = $this->getJson('/api/categories/99999');

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }
}
