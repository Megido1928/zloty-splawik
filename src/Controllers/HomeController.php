<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Category;
use App\Models\Product;

final class HomeController
{
    public function index(): void
    {
        $categories = Category::all();
        $featured = Product::featured(6);

        // Prognoza brań zostanie podpięta w Task 8 (jeśli serwis już istnieje)
        $forecast = null;
        if (class_exists(\App\Services\FishingForecastService::class)) {
            $forecast = \App\Services\FishingForecastService::getForecast('mazury');
        }

        View::render('home/index', [
            'title'      => 'Złoty Spławik — Sklep Wędkarski',
            'categories' => $categories,
            'featured'   => $featured,
            'forecast'   => $forecast,
        ]);
    }

    public function about(): void
    {
        View::render('home/about', ['title' => 'O sklepie — Złoty Spławik']);
    }

    public function contact(): void
    {
        View::render('home/contact', ['title' => 'Kontakt — Złoty Spławik']);
    }

    public function terms(): void
    {
        View::render('home/terms', ['title' => 'Regulamin i dostawa — Złoty Spławik']);
    }
}
