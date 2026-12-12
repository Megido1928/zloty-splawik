<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Session;

/**
 * Integracja z Google OAuth 2.0 bez zewnętrznych bibliotek (czysty cURL + weryfikacja parametru state).
 */
final class GoogleOAuthService
{
    public static function isConfigured(): bool
    {
        return (string)Env::get('GOOGLE_CLIENT_ID', '') !== ''
            && (string)Env::get('GOOGLE_CLIENT_SECRET', '') !== '';
    }

    public static function buildAuthUrl(): string
    {
        Session::start();
        $state = bin2hex(random_bytes(24));
        $_SESSION['_google_oauth_state'] = $state;

        $params = http_build_query([
            'client_id'     => Env::get('GOOGLE_CLIENT_ID', ''),
            'redirect_uri'  => Env::get('GOOGLE_REDIRECT_URI', Env::get('APP_URL', 'http://localhost:8080') . '/auth/google/callback'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;
    }

    /**
     * Wymienia kod autoryzacyjny na token i pobiera zweryfikowany profil użytkownika Google.
     * @return array{google_id: string, email: string, full_name: string}|null
     */
    public static function handleCallback(string $code, string $state): ?array
    {
        Session::start();
        $expectedState = $_SESSION['_google_oauth_state'] ?? '';
        unset($_SESSION['_google_oauth_state']);

        if (!is_string($expectedState) || $expectedState === '' || !hash_equals($expectedState, $state)) {
            return null;
        }

        // 1. Wymiana kodu na access_token
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => Env::get('GOOGLE_CLIENT_ID', ''),
                'client_secret' => Env::get('GOOGLE_CLIENT_SECRET', ''),
                'redirect_uri'  => Env::get('GOOGLE_REDIRECT_URI', Env::get('APP_URL', 'http://localhost:8080') . '/auth/google/callback'),
                'grant_type'    => 'authorization_code',
            ]),
        ]);
        $tokenRaw = curl_exec($ch);
        curl_close($ch);

        $tokenData = is_string($tokenRaw) ? json_decode($tokenRaw, true) : null;
        $accessToken = $tokenData['access_token'] ?? null;
        if (!is_string($accessToken) || $accessToken === '') {
            return null;
        }

        // 2. Pobranie profilu użytkownika
        $ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
        ]);
        $userRaw = curl_exec($ch);
        curl_close($ch);

        $info = is_string($userRaw) ? json_decode($userRaw, true) : null;
        if (!is_array($info) || empty($info['sub']) || empty($info['email'])) {
            return null;
        }

        return [
            'google_id' => (string)$info['sub'],
            'email'     => (string)$info['email'],
            'full_name' => (string)($info['name'] ?? explode('@', (string)$info['email'])[0]),
        ];
    }
}
