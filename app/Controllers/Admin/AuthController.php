<?php

namespace App\Controllers\Admin;

use App\Services\AdminAuthService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseAdminController
{
    public function loginForm(): ResponseInterface|RedirectResponse
    {
        $authService  = new AdminAuthService();
        $sessionAdmin = session()->get(AdminAuthService::SESSION_KEY);

        if ($authService->validateActiveSession(is_array($sessionAdmin) ? $sessionAdmin : null) !== null) {
            return redirect()->to('/admin')->setHeader('Cache-Control', 'no-store');
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(view('admin/login', [
                'title' => 'Admin Login — PocketThrift',
            ]));
    }

    public function login(): ResponseInterface|RedirectResponse
    {
        $ip        = (string) $this->request->getIPAddress();
        $throttler = service('throttler');
        $bucketKey = 'admin-login-ip-' . sha1($ip);

        // Max 10 login attempts per minute per IP
        if ($throttler->check($bucketKey, 10, MINUTE) === false) {
            log_message('warning', 'Admin login rate-limited for ip={ip}', ['ip' => $ip]);

            return $this->response
                ->setStatusCode(429)
                ->setHeader('Cache-Control', 'no-store')
                ->setBody(view('admin/login', [
                    'title'        => 'Admin Login — PocketThrift',
                    'errorMessage' => 'Terlalu banyak percobaan login. Silakan tunggu 1 menit sebelum mencoba lagi.',
                    'oldUsername'  => trim((string) $this->request->getPost('username')),
                ]));
        }

        $username = (string) $this->request->getPost('username');
        $password = (string) $this->request->getPost('password');

        $authService = new AdminAuthService();
        $result      = $authService->attempt($username, $password, $ip);

        if (! $result['ok'] || $result['admin'] === null) {
            return redirect()->to('/admin/login')
                ->setHeader('Cache-Control', 'no-store')
                ->with('admin_login_error', $result['message'])
                ->with('admin_login_username', strtolower(trim($username)));
        }

        session()->regenerate(true);
        session()->set(
            AdminAuthService::SESSION_KEY,
            $authService->buildSessionPayload($result['admin'])
        );

        return redirect()->to('/admin')
            ->setHeader('Cache-Control', 'no-store');
    }

    public function logout(): RedirectResponse
    {
        // Destroy only the admin session key so buyer session/cart remain untouched.
        session()->remove(AdminAuthService::SESSION_KEY);
        session()->regenerate(true);

        return redirect()->to('/admin/login')
            ->setHeader('Cache-Control', 'no-store')
            ->with('admin_login_info', 'Anda telah keluar dari Admin Dashboard.');
    }

    public function account(): string
    {
        return view('admin/account', [
            'title'          => 'Akun Admin — PocketThrift Admin',
            'activeAdminNav' => 'account',
            'stats'          => $this->getAdminStats(),
            'adminSession'   => session()->get(AdminAuthService::SESSION_KEY) ?? [],
        ]);
    }

    public function updatePassword(): RedirectResponse
    {
        $sessionAdmin = session()->get(AdminAuthService::SESSION_KEY);
        $adminId      = (int) ($sessionAdmin['id'] ?? 0);

        $currentPassword = (string) $this->request->getPost('current_password');
        $newPassword     = (string) $this->request->getPost('new_password');
        $confirmPassword = (string) $this->request->getPost('new_password_confirm');

        $authService = new AdminAuthService();
        $result      = $authService->changePassword($adminId, $currentPassword, $newPassword, $confirmPassword);

        if (! $result['ok']) {
            return redirect()->to('/admin/account')
                ->with('error', $result['message'])
                ->with('password_errors', $result['errors']);
        }

        // Regenerate session after credential change.
        $currentPayload = session()->get(AdminAuthService::SESSION_KEY);
        session()->regenerate(true);
        if (is_array($currentPayload)) {
            $currentPayload['last_activity'] = time();
            session()->set(AdminAuthService::SESSION_KEY, $currentPayload);
        }

        return redirect()->to('/admin/account')
            ->with('success', $result['message']);
    }
}
