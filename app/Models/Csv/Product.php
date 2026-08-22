<?php

namespace App\Models\Csv;

use Core\Csv\Model;

class Product extends Model
{
    protected static string $file = 'products';
    protected static string $primaryKey = 'id';
    protected static int $cacheTtl = 300; // Hết hạn sau 5 phút
    protected static array $columns = ['id', 'name', 'price'];
    protected static array $defaults = [
        'name' => 'Sản phẩm mặc định',
        'price' => 1000,
    ];
}
