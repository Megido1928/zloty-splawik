<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\FishingForecastService;

final class ForecastController
{
    public function index(): void
    {
        $selected = trim((string)($_GET['lowisko'] ?? 'mazury'));
        $locations = FishingForecastService::getLocations();
        if (!isset($locations[$selected])) {
            $selected = 'mazury';
        }

        $forecast = FishingForecastService::getForecast($selected);

        View::render('forecast/index', [
            'title'     => 'Prognoza brań na żywo — Złoty Spławik',
            'locations' => $locations,
            'selected'  => $selected,
            'forecast'  => $forecast,
        ]);
    }
}
