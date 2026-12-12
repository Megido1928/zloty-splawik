<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Product;
use App\Models\Review;

final class ReviewController
{
    public function store(string $id): void
    {
        Auth::requireLogin();

        $product = Product::findById((int)$id);
        if ($product === null || !(int)$product['is_active']) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Produkt nie istnieje']);
            return;
        }

        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));

        $v = (new Validator())
            ->numberRange('rating', $rating, 1, 5, 'Ocena')
            ->required('comment', $comment, 'Treść opinii')
            ->minLen('comment', $comment, 3, 'Treść opinii')
            ->maxLen('comment', $comment, 1000, 'Treść opinii');

        if ($v->fails()) {
            Session::flash('error', (string)$v->firstError());
            View::redirect('/produkt/' . $product['slug']);
        }

        Review::createOrUpdate((int)$product['id'], (int)Auth::id(), $rating, $comment);
        Session::flash('success', 'Dziękujemy! Twoja opinia została zapisana.');
        View::redirect('/produkt/' . $product['slug']);
    }
}
