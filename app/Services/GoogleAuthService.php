<?php

namespace App\Services;

use App\Models\UserModel;
use Google\Client as GoogleClient;
use Google\Service\Oauth2;
use RuntimeException;

class GoogleAuthService
{
    private ?GoogleClient $client;

    public function __construct(?GoogleClient $client = null)
    {
        $this->client = $client;
    }

    public function buildClient(): GoogleClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $clientId     = (string) env('GOOGLE_CLIENT_ID', '');
        $clientSecret = (string) env('GOOGLE_CLIENT_SECRET', '');
        $redirectUri  = (string) env('GOOGLE_REDIRECT_URI', site_url('auth/google/callback'));

        $client = new GoogleClient();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);
        $client->setScopes(['openid', 'email', 'profile']);
        $client->setAccessType('online');
        $client->setPrompt('select_account');

        $this->client = $client;

        return $this->client;
    }

    public function isConfigured(): bool
    {
        return trim((string) env('GOOGLE_CLIENT_ID', '')) !== ''
            && trim((string) env('GOOGLE_CLIENT_SECRET', '')) !== '';
    }

    public function getAuthUrl(string $state): string
    {
        $client = $this->buildClient();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    /**
     * Allow only internal relative paths (starting with single '/') to prevent open redirects.
     */
    public function sanitizeRedirect(?string $redirect): string
    {
        if ($redirect === null) {
            return '/';
        }

        $trimmed = trim($redirect);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return '/';
        }

        if (preg_match('/[\r\n]/', $trimmed) === 1) {
            return '/';
        }

        $parsed = parse_url($trimmed);
        if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
            return '/';
        }

        return $trimmed;
    }

    /**
     * Exchange OAuth code for Google profile and upsert user in DB.
     */
    public function handleCallback(string $code): array
    {
        $client = $this->buildClient();
        $token  = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new RuntimeException('Google OAuth token exchange failed: ' . ($token['error_description'] ?? $token['error']));
        }

        $client->setAccessToken($token);
        $oauth2   = new Oauth2($client);
        $userInfo = $oauth2->userinfo->get();

        $googleId      = trim((string) $userInfo->id);
        $email         = strtolower(trim((string) $userInfo->email));
        $name          = trim((string) ($userInfo->name ?: $email));
        $avatarUrl     = $userInfo->picture ? (string) $userInfo->picture : null;
        $emailVerified = $userInfo->verifiedEmail === true;

        if ($googleId === '' || $email === '') {
            throw new RuntimeException('Google profile did not include a valid ID and email.');
        }

        if (! $emailVerified) {
            throw new \DomainException('Email akun Google kamu belum terverifikasi. Verifikasi email di Google terlebih dahulu sebelum masuk.');
        }

        return $this->upsertUser($googleId, $name, $email, $avatarUrl, $emailVerified);
    }

    /**
     * Upsert buyer user by google_id (falling back to email).
     * Never assigns admin role. When linking a verified Google login to an existing
     * email-only row that has a password_hash, clears password_hash to prevent pre-hijacking.
     */
    public function upsertUser(
        string $googleId,
        string $name,
        string $email,
        ?string $avatarUrl,
        bool $emailVerified = true
    ): array {
        if (! $emailVerified) {
            throw new \DomainException('Email akun Google kamu belum terverifikasi. Verifikasi email di Google terlebih dahulu sebelum masuk.');
        }

        $userModel = model(UserModel::class);
        $email     = strtolower(trim($email));

        $byGoogleId = $userModel->findByGoogleId($googleId);
        $existing   = $byGoogleId ?? $userModel->findByEmail($email);

        $payload = [
            'google_id'  => $googleId,
            'name'       => mb_substr($name, 0, 120),
            'email'      => $email,
            'avatar_url' => $avatarUrl,
            'role'       => UserModel::ROLE_BUYER,
        ];

        if ($existing) {
            // Account pre-hijacking protection: if matching by email on a row with no google_id
            // and a pre-set password_hash, clear the password_hash now that Google proved ownership.
            if ($byGoogleId === null && empty($existing['google_id']) && ! empty($existing['password_hash'])) {
                $payload['password_hash'] = null;
            }

            $userModel->update((int) $existing['id'], $payload);

            return $userModel->find((int) $existing['id']) ?? array_merge($existing, $payload);
        }

        $newId = (int) $userModel->insert($payload, true);

        return $userModel->find($newId) ?? array_merge(['id' => $newId], $payload);
    }
}
