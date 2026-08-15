<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    public function list(): Collection
    {
        return Category::withCount('products')->get();
    }

    public function find(int $id): Category
    {
        return Category::withCount('products')->findOrFail($id);
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category;
    }

    /**
     * Deleting a category is blocked while it still has products attached.
     * This keeps the decision explicit at the application layer (with a
     * clear 409 response) instead of relying solely on the DB's
     * ON DELETE RESTRICT constraint, which prevents orphaned products.
     */
    public function delete(Category $category): void
    {
        if ($category->products()->exists()) {
            abort(409, 'No se puede eliminar la categoría porque tiene productos asociados.');
        }

        $category->delete();
    }
}
