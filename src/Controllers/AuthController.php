<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use App\Services\GoogleOAuthService;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            View::redirect('/');
        }
        View::render('auth/login', [
            'title'         => 'Logowanie — Złoty Spławik',
            'next'          => (string)($_GET['next'] ?? '/'),
            'googleEnabled' => GoogleOAuthService::isConfigured(),
        ]);
    }

    public function login(): void
    {
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')), 'UTF-8');
        $password = (string)($_POST['password'] ?? '');
        $next = (string)($_POST['next'] ?? '/');

        Session::flashOld(['email' => $email]);

        $rlKey = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . ':' . $email;
        if (RateLimiter::tooManyAttempts($rlKey, 5, 300)) {
            $sec = RateLimiter::remainingSeconds($rlKey, 300);
            Session::flash('error', "Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za {$sec} s.");
            View::redirect('/logowanie');
        }

        $user = User::findByEmail($email);
        if ($user === null || empty($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
            RateLimiter::hit($rlKey, 300);
            Session::flash('error', 'Nieprawidłowy adres e-mail lub hasło.');
            View::redirect('/logowanie');
        }

        // Transparentna migracja hasła przy zmianie algorytmu (np. ze starego bcrypt na Argon2id)
        if (Auth::needsRehash((string)$user['password_hash'])) {
            $newHash = Auth::hashPassword($password);
            User::updatePassword((int)$user['id'], $newHash);
            $user['password_hash'] = $newHash;
        }

        RateLimiter::clear($rlKey);
        Auth::login($user);
        Session::flash('success', 'Zalogowano pomyślnie. Witaj, ' . $user['full_name'] . '!');

        if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
            $next = $user['role'] === 'seller' ? '/panel' : '/';
        }
        View::redirect($next);
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            View::redirect('/');
        }
        View::render('auth/register', [
            'title'         => 'Rejestracja — Złoty Spławik',
            'googleEnabled' => GoogleOAuthService::isConfigured(),
        ]);
    }

    public function register(): void
    {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')), 'UTF-8');
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
        $phone = trim((string)($_POST['phone'] ?? ''));

        Session::flashOld($_POST);

        $v = (new Validator())
            ->required('full_name', $fullName, 'Imię i nazwisko')
            ->minLen('full_name', $fullName, 3, 'Imię i nazwisko')
            ->maxLen('full_name', $fullName, 150, 'Imię i nazwisko')
            ->required('email', $email, 'E-mail')
            ->email('email', $email)
            ->required('password', $password, 'Hasło')
            ->minLen('password', $password, 8, 'Hasło');

        if ($password !== $passwordConfirm) {
            $v->addError('password_confirm', 'Hasła nie są identyczne.');
        }

        if ($v->passes() && User::findByEmail($email) !== null) {
            $v->addError('email', 'Konto z tym adresem e-mail już istnieje.');
        }

        if ($v->fails()) {
            Session::flash('error', (string)$v->firstError());
            View::redirect('/rejestracja');
        }

        $userId = User::create([
            'email'         => $email,
            'password_hash' => Auth::hashPassword($password),
            'role'          => 'customer',
            'full_name'     => $fullName,
            'phone'         => $phone !== '' ? $phone : null,
        ]);

        $user = User::findById($userId);
        if ($user !== null) {
            Auth::login($user);
        }

        // Powiadomienie e-mail powitalne
        $html = '<h2>Witamy w sklepie Złoty Spławik!</h2>'
            . '<p>Cześć <strong>' . e($fullName) . '</strong>, Twoje konto klienta zostało utworzone.</p>'
            . '<p>Na dobry początek łowienia użyj kodu rabatowego <strong>RYBA10</strong> (-10% na całe zamówienie).</p>'
            . '<p>Połamania kija!<br>Zespół Złoty Spławik</p>';
        Mailer::send($email, 'Witamy w sklepie wędkarskim Złoty Spławik!', $html);

        Session::flash('success', 'Konto zostało utworzone! Wysłaliśmy powitalny e-mail.');
        View::redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('info', 'Zostałeś wylogowany.');
        View::redirect('/');
    }

    public function googleRedirect(): void
    {
        if (!GoogleOAuthService::isConfigured()) {
            Session::flash('warning', 'Logowanie przez Google wymaga wpisania GOOGLE_CLIENT_ID i GOOGLE_CLIENT_SECRET w pliku .env.');
            View::redirect('/logowanie');
        }
        header('Location: ' . GoogleOAuthService::buildAuthUrl());
        exit;
    }

    public function googleCallback(): void
    {
        $code = (string)($_GET['code'] ?? '');
        $state = (string)($_GET['state'] ?? '');
        if ($code === '' || $state === '') {
            Session::flash('error', 'Anulowano logowanie przez Google.');
            View::redirect('/logowanie');
        }

        $profile = GoogleOAuthService::handleCallback($code, $state);
        if ($profile === null) {
            Session::flash('error', 'Nie udało się zweryfikować konta Google (błędny state lub token).');
            View::redirect('/logowanie');
        }

        $user = User::findByGoogleId($profile['google_id']) ?? User::findByEmail($profile['email']);
        if ($user === null) {
            $id = User::create([
                'email'     => $profile['email'],
                'google_id' => $profile['google_id'],
                'role'      => 'customer',
                'full_name' => $profile['full_name'],
            ]);
            $user = User::findById($id);
        } elseif (empty($user['google_id'])) {
            User::linkGoogleId((int)$user['id'], $profile['google_id']);
        }

        if ($user !== null) {
            Auth::login($user);
            Session::flash('success', 'Zalogowano przez Google jako ' . $user['full_name'] . '.');
        }
        View::redirect('/');
    }
}
