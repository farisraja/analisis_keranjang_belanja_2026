<?php

namespace App\Imports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        return new Product([
            'product_name' => $row['product_name'] ?? $row['nama_produk'] ?? null,
            'category'     => $row['category'] ?? $row['kategori'] ?? null,
            'price'        => $row['price'] ?? $row['harga'] ?? 0,
        ]);
    }
}
