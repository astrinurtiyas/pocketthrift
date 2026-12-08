<?php

namespace App\Controllers;

use App\Services\GoogleAuthService;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function google(): RedirectResponse
    {
        $authService = new GoogleAuthService();

        if (! $authService->isConfigured()) {
            return redirect()->back()->with('error', 'Konfigurasi login Google OAuth belum diatur di .env.');
        }

        $redirect = $authService->sanitizeRedirect($this->request->getGet('redirect'));
        $state    = bin2hex(random_bytes(16));

        session()->set('oauth_state', $state);
        session()->set('oauth_redirect', $redirect);

        return redirect()->to($authService->getAuthUrl($state));
    }

    public function callback(): RedirectResponse
    {
        $authService  = new GoogleAuthService();
        $sessionState = (string) session()->get('oauth_state');
        $queryState   = (string) $this->request->getGet('state');
        $code         = (string) $this->request->getGet('code');
        $error        = (string) $this->request->getGet('error');

        session()->remove('oauth_state');

        if ($error !== '') {
            return redirect()->to('/')->with('error', 'Login dengan Google dibatalkan.');
        }

        if ($sessionState === '' || $queryState === '' || ! hash_equals($sessionState, $queryState)) {
            return redirect()->to('/')->with('error', 'Sesi login tidak valid. Silakan coba masuk kembali.');
        }

        if ($code === '') {
            return redirect()->to('/')->with('error', 'Kode otorisasi dari Google tidak ditemukan.');
        }

        try {
            $user = $authService->handleCallback($code);
        } catch (\Throwable $e) {
            log_message('error', 'Google OAuth callback error: ' . $e->getMessage());

            return redirect()->to('/')->with('error', 'Gagal memverifikasi akun Google kamu. Silakan coba lagi.');
        }

        $redirectTarget = $authService->sanitizeRedirect(session()->get('oauth_redirect'));
        session()->remove('oauth_redirect');

        session()->regenerate(true);
        session()->set('user', [
            'id'         => (int) $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'avatar_url' => $user['avatar_url'] ?? null,
            'role'       => $user['role'],
        ]);

        return redirect()->to($redirectTarget)->with('success', 'Berhasil masuk sebagai ' . $user['name']);
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to('/')->with('info', 'Kamu telah keluar dari akun.');
    }
}
