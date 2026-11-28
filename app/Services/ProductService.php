<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function listForAdmin(?string $search, int $perPage): LengthAwarePaginator
    {
        return Product::query()
            ->search($search)
            ->latest('id')
            ->paginate($perPage);
    }

    public function listActive(?string $search, int $perPage): LengthAwarePaginator
    {
        return Product::query()
            ->active()
            ->search($search)
            ->latest('id')
            ->paginate($perPage);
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
