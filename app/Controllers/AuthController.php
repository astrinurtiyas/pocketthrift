<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\GoogleAuthService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseController
{
    public function loginRedirect(): RedirectResponse
    {
        $authService    = new GoogleAuthService();
        $redirectTarget = $authService->sanitizeRedirect($this->request->getGet('redirect'));

        return redirect()->to('/')->with('open_login_modal', [
            'redirect' => $redirectTarget,
            'tab'      => 'login',
        ]);
    }

    public function registerRedirect(): RedirectResponse
    {
        $authService    = new GoogleAuthService();
        $redirectTarget = $authService->sanitizeRedirect($this->request->getGet('redirect'));

        return redirect()->to('/')->with('open_login_modal', [
            'redirect' => $redirectTarget,
            'tab'      => 'register',
        ]);
    }

    public function registerWithEmail(): RedirectResponse|ResponseInterface
    {
        $authService    = new GoogleAuthService();
        $redirectTarget = $authService->sanitizeRedirect((string) $this->request->getPost('redirect'));

        $name            = trim((string) $this->request->getPost('name'));
        $email           = strtolower(trim((string) $this->request->getPost('email')));
        $password        = (string) $this->request->getPost('password');
        $passwordConfirm = (string) $this->request->getPost('password_confirm');

        $ip        = (string) $this->request->getIPAddress();
        $throttler = service('throttler');
        $bucketKey = 'buyer-register-' . sha1($ip . '|' . $email);

        if ($throttler->check($bucketKey, 5, MINUTE) === false) {
            return $this->response
                ->setStatusCode(429)
                ->setBody(view('errors/html/error_429', [
                    'message' => 'Terlalu banyak percobaan pendaftaran. Silakan tunggu 1 menit sebelum mencoba lagi.',
                ]));
        }

        $errors = [];

        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Nama lengkap wajib diisi minimal 2 karakter.';
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = 'Nama lengkap maksimal 120 karakter.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Format alamat email tidak valid.';
        } elseif (mb_strlen($email) > 191) {
            $errors['email'] = 'Alamat email terlalu panjang.';
        }

        $passwordLen = strlen($password);
        if ($passwordLen < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        } elseif ($passwordLen > 72) {
            $errors['password'] = 'Kata sandi maksimal 72 karakter.';
        }

        if ($passwordConfirm === '' || $password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Konfirmasi kata sandi tidak cocok.';
        }

        $userModel = model(UserModel::class);
        if (! isset($errors['email']) && $userModel->findByEmail($email) !== null) {
            $errors['email'] = 'Email ini sudah terdaftar. Silakan masuk ke akun kamu.';
        }

        if ($errors !== []) {
            return $this->redirectBackWithAuthFlash('register', $redirectTarget, $errors, null, [
                'name'  => $name,
                'email' => $email,
            ]);
        }

        $payload = [
            'google_id'     => null,
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'avatar_url'    => null,
            'role'          => UserModel::ROLE_BUYER,
        ];

        $newId = (int) $userModel->insert($payload, true);
        $user  = $userModel->find($newId) ?? array_merge(['id' => $newId], $payload);

        $this->establishUserSession($user);

        return redirect()->to($redirectTarget)->with('success', 'Akun berhasil dibuat! Selamat datang, ' . $user['name']);
    }

    public function loginWithEmail(): RedirectResponse|ResponseInterface
    {
        $authService    = new GoogleAuthService();
        $redirectTarget = $authService->sanitizeRedirect((string) $this->request->getPost('redirect'));

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $ip        = (string) $this->request->getIPAddress();
        $throttler = service('throttler');
        $bucketKey = 'buyer-login-' . sha1($ip . '|' . $email);

        if ($throttler->check($bucketKey, 5, MINUTE) === false) {
            return $this->response
                ->setStatusCode(429)
                ->setBody(view('errors/html/error_429', [
                    'message' => 'Terlalu banyak percobaan masuk. Silakan tunggu 1 menit sebelum mencoba lagi.',
                ]));
        }

        $errors = [];
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }
        if ($password === '') {
            $errors['password'] = 'Kata sandi wajib diisi.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Kata sandi maksimal 72 karakter.';
        }

        if ($errors !== []) {
            return $this->redirectBackWithAuthFlash('login', $redirectTarget, $errors, null, [
                'email' => $email,
            ]);
        }

        $userModel = model(UserModel::class);
        $user      = $userModel->findByEmail($email);

        if ($user !== null && empty($user['password_hash'])) {
            return $this->redirectBackWithAuthFlash(
                'login',
                $redirectTarget,
                [],
                'Email ini terdaftar melalui Google. Silakan masuk dengan tombol Google.',
                ['email' => $email]
            );
        }

        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            return $this->redirectBackWithAuthFlash(
                'login',
                $redirectTarget,
                [],
                'Email atau kata sandi salah.',
                ['email' => $email]
            );
        }

        $this->establishUserSession($user);

        return redirect()->to($redirectTarget)->with('success', 'Berhasil masuk sebagai ' . $user['name']);
    }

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
        } catch (\DomainException $e) {
            return redirect()->to('/')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Google OAuth callback error: ' . $e->getMessage());

            return redirect()->to('/')->with('error', 'Gagal memverifikasi akun Google kamu. Silakan coba lagi.');
        }

        $redirectTarget = $authService->sanitizeRedirect(session()->get('oauth_redirect'));
        session()->remove('oauth_redirect');

        $this->establishUserSession($user);

        return redirect()->to($redirectTarget)->with('success', 'Berhasil masuk sebagai ' . $user['name']);
    }

    public function logout(): RedirectResponse
    {
        session()->remove(['user', 'oauth_state', 'oauth_redirect']);
        session()->destroy();

        return redirect()->to('/')->with('info', 'Kamu telah keluar dari akun.');
    }

    /**
     * Regenerate session and write user session payload identically for Email & Google auth,
     * preserving any guest cart items.
     */
    private function establishUserSession(array $user): void
    {
        $guestCart = session()->get('cart');

        session()->regenerate(true);

        if (is_array($guestCart) && $guestCart !== []) {
            session()->set('cart', $guestCart);
        }

        session()->set('user', [
            'id'         => (int) $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'avatar_url' => $user['avatar_url'] ?? null,
            'role'       => $user['role'],
        ]);
    }

    /**
     * Redirect back to previous page (or '/') with flashdata to reopen the auth modal on the right tab.
     *
     * @param array<string, string> $fieldErrors
     * @param array<string, string> $oldInput
     */
    private function redirectBackWithAuthFlash(
        string $tab,
        string $redirectTarget,
        array $fieldErrors,
        ?string $generalError,
        array $oldInput
    ): RedirectResponse {
        $referer  = (string) $this->request->getHeaderLine('Referer');
        $response = $referer !== '' ? redirect()->back() : redirect()->to('/');

        $response->with('open_login_modal', [
            'redirect' => $redirectTarget,
            'tab'      => $tab,
        ]);
        $response->with('auth_tab', $tab);

        if ($fieldErrors !== []) {
            $response->with('auth_errors', $fieldErrors);
        }
        if ($generalError !== null && $generalError !== '') {
            $response->with('auth_error', $generalError);
        }
        if ($oldInput !== []) {
            $response->with('auth_old', $oldInput);
        }

        return $response;
    }
}
