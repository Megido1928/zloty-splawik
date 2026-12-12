<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageUploadService;
use Throwable;

final class ProductController
{
    public function index(): void
    {
        Auth::requireSeller();
        View::render('admin/products/index', [
            'title'    => 'Zarządzanie produktami — Panel sprzedawcy',
            'products' => Product::allForAdmin(),
        ]);
    }

    public function create(): void
    {
        Auth::requireSeller();
        View::render('admin/products/form', [
            'title'      => 'Dodaj produkt — Panel sprzedawcy',
            'categories' => Category::all(),
            'product'    => null,
        ]);
    }

    public function store(): void
    {
        Auth::requireSeller();
        $data = $this->extractAndValidate('/panel/produkty/nowy');

        $category = Category::findById((int)$data['category_id']);
        $defaultImg = '/assets/img/cat-' . ($category['slug'] ?? 'wedki') . '.svg';
        $data['image_path'] = $this->handleOptionalUpload($defaultImg, '/panel/produkty/nowy');
        $data['slug'] = Product::generateUniqueSlug($data['name']);

        Product::create($data);
        Session::flash('success', 'Nowy produkt został dodany do oferty.');
        View::redirect('/panel/produkty');
    }

    public function edit(string $id): void
    {
        Auth::requireSeller();
        $product = Product::findById((int)$id);
        if ($product === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Produkt nie istnieje']);
            return;
        }

        View::render('admin/products/form', [
            'title'      => 'Edytuj produkt — Panel sprzedawcy',
            'categories' => Category::all(),
            'product'    => $product,
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireSeller();
        $productId = (int)$id;
        $existing = Product::findById($productId);
        if ($existing === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Produkt nie istnieje']);
            return;
        }

        $redirectUrl = "/panel/produkty/{$productId}/edytuj";
        $data = $this->extractAndValidate($redirectUrl);
        $data['image_path'] = $this->handleOptionalUpload((string)$existing['image_path'], $redirectUrl);
        $data['slug'] = ($data['name'] === $existing['name'])
            ? (string)$existing['slug']
            : Product::generateUniqueSlug($data['name'], $productId);

        Product::update($productId, $data);
        Session::flash('success', 'Zmiany produktu zostały zapisane.');
        View::redirect('/panel/produkty');
    }

    public function delete(string $id): void
    {
        Auth::requireSeller();
        $result = Product::deleteOrArchive((int)$id);
        if ($result === 'archived') {
            Session::flash('info', 'Produkt występował w historii zamówień, więc został ukryty (zarchiwizowany) zamiast trwałego usunięcia.');
        } else {
            Session::flash('success', 'Produkt został trwale usunięty.');
        }
        View::redirect('/panel/produkty');
    }

    /** @return array<string, mixed> */
    private function extractAndValidate(string $backUrl): array
    {
        $data = [
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'name'        => trim((string)($_POST['name'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'specs'       => trim((string)($_POST['specs'] ?? '')),
            'price'       => (string)($_POST['price'] ?? ''),
            'stock'       => (string)($_POST['stock'] ?? '0'),
            'weather_tag' => (string)($_POST['weather_tag'] ?? 'any'),
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        ];

        $v = (new Validator())
            ->required('name', $data['name'], 'Nazwa produktu')
            ->minLen('name', $data['name'], 3, 'Nazwa produktu')
            ->maxLen('name', $data['name'], 180, 'Nazwa produktu')
            ->required('description', $data['description'], 'Opis')
            ->numberRange('price', $data['price'], 0.01, 99999.99, 'Cena')
            ->numberRange('stock', $data['stock'], 0, 100000, 'Stan magazynowy')
            ->inList('weather_tag', $data['weather_tag'], ['any', 'wind', 'rain', 'sun', 'cold'], 'Tag pogodowy');

        if (Category::findById($data['category_id']) === null) {
            $v->addError('category_id', 'Wybrana kategoria nie istnieje.');
        }

        if ($v->fails()) {
            Session::flashOld($data);
            Session::flash('error', (string)$v->firstError());
            View::redirect($backUrl);
        }

        return $data;
    }

    private function handleOptionalUpload(string $fallbackPath, string $backUrl): string
    {
        if (empty($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $fallbackPath;
        }

        try {
            $uploadsDir = dirname(__DIR__, 3) . '/public/uploads/products';
            return ImageUploadService::upload($_FILES['image'], $uploadsDir);
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            View::redirect($backUrl);
        }
    }
}
