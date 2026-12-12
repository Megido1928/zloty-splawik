<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;

final class ProductController
{
    public function index(): void
    {
        $filters = [
            'category'  => trim((string)($_GET['kategoria'] ?? '')),
            'q'         => trim((string)($_GET['q'] ?? '')),
            'min_price' => trim((string)($_GET['min_cena'] ?? '')),
            'max_price' => trim((string)($_GET['max_cena'] ?? '')),
            'sort'      => trim((string)($_GET['sort'] ?? 'newest')),
            'in_stock'  => !empty($_GET['dostepne']),
        ];

        $categories = Category::all();
        $products = Product::filter($filters);
        $activeCategory = $filters['category'] !== '' ? Category::findBySlug($filters['category']) : null;

        View::render('products/index', [
            'title'          => ($activeCategory ? $activeCategory['name'] . ' — ' : 'Sklep — ') . 'Złoty Spławik',
            'categories'     => $categories,
            'products'       => $products,
            'filters'        => $filters,
            'activeCategory' => $activeCategory,
        ]);
    }

    public function show(string $slug): void
    {
        $product = Product::findBySlug($slug);
        if ($product === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Produkt nie istnieje']);
            return;
        }

        $reviews = Review::forProduct((int)$product['id']);

        View::render('products/show', [
            'title'   => $product['name'] . ' — Złoty Spławik',
            'product' => $product,
            'reviews' => $reviews,
        ]);
    }
}
