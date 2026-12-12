<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;

final class ProfileController
{
    public function edit(): void
    {
        Auth::requireLogin();
        View::render('profile/edit', [
            'title' => 'Mój profil — Złoty Spławik',
            'user'  => Auth::user(),
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        if ($user === null) {
            View::redirect('/logowanie');
        }

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $postalCode = trim((string)($_POST['postal_code'] ?? ''));

        $v = (new Validator())
            ->required('full_name', $fullName, 'Imię i nazwisko')
            ->minLen('full_name', $fullName, 3, 'Imię i nazwisko')
            ->maxLen('full_name', $fullName, 150, 'Imię i nazwisko')
            ->maxLen('phone', $phone, 30, 'Telefon')
            ->maxLen('address', $address, 255, 'Adres')
            ->maxLen('city', $city, 100, 'Miasto')
            ->maxLen('postal_code', $postalCode, 20, 'Kod pocztowy');

        if ($v->fails()) {
            Session::flash('error', (string)$v->firstError());
            View::redirect('/profil');
        }

        User::updateProfile((int)$user['id'], [
            'full_name'   => $fullName,
            'phone'       => $phone,
            'address'     => $address,
            'city'        => $city,
            'postal_code' => $postalCode,
        ]);

        Auth::refresh();
        Session::flash('success', 'Dane profilu zostały zaktualizowane.');
        View::redirect('/profil');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        if ($user === null) {
            View::redirect('/logowanie');
        }

        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirm'] ?? '');

        if (!empty($user['password_hash']) && !password_verify($current, (string)$user['password_hash'])) {
            Session::flash('error', 'Obecne hasło jest nieprawidłowe.');
            View::redirect('/profil');
        }

        $v = (new Validator())
            ->required('new_password', $newPass, 'Nowe hasło')
            ->minLen('new_password', $newPass, 8, 'Nowe hasło');

        if ($newPass !== $confirm) {
            $v->addError('new_password_confirm', 'Nowe hasła nie są identyczne.');
        }

        if ($v->fails()) {
            Session::flash('error', (string)$v->firstError());
            View::redirect('/profil');
        }

        User::updatePassword((int)$user['id'], password_hash($newPass, PASSWORD_DEFAULT));
        Session::regenerate();
        Session::flash('success', 'Hasło zostało zmienione.');
        View::redirect('/profil');
    }
}
