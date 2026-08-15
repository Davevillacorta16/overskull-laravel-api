<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function list(): LengthAwarePaginator
    {
        return Product::with('category')->latest()->paginate(15);
    }

    /**
     * Aggregate counters for the dashboard, computed in SQL instead of
     * requiring the client to page through every product.
     */
    public function stats(int $lowStockThreshold = 10): array
    {
        return [
            'total_products' => Product::count(),
            'total_categories' => Category::count(),
            'total_stock' => (int) Product::sum('stock'),
            'low_stock_threshold' => $lowStockThreshold,
            'low_stock_products' => Product::where('stock', '<', $lowStockThreshold)
                ->orderBy('stock')
                ->get(['id', 'name', 'stock']),
        ];
    }

    public function find(int $id): Product
    {
        return Product::with('category')->findOrFail($id);
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product;
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }
}
