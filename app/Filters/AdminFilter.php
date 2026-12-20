<?php

namespace App\Filters;

use App\Services\AdminAuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sessionAdmin = session()->get(AdminAuthService::SESSION_KEY);
        $authService  = new AdminAuthService();
        $now          = time();

        $admin = $authService->validateActiveSession(is_array($sessionAdmin) ? $sessionAdmin : null, $now);

        if ($admin === null) {
            if ($sessionAdmin !== null) {
                session()->remove(AdminAuthService::SESSION_KEY);
            }

            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')
                    ->setStatusCode(401)
                    ->setHeader('Cache-Control', 'no-store')
                    ->setJSON([
                        'ok'           => false,
                        'authRequired' => true,
                        'message'      => 'Silakan masuk melalui halaman login admin.',
                        'loginUrl'     => site_url('admin/login'),
                        'csrf'         => csrf_hash(),
                    ]);
            }

            return redirect()->to('/admin/login')
                ->setHeader('Cache-Control', 'no-store');
        }

        // Refresh admin session metadata & sliding idle activity timestamp.
        session()->set(AdminAuthService::SESSION_KEY, [
            'id'            => (int) $admin['id'],
            'username'      => (string) $admin['username'],
            'name'          => (string) $admin['name'],
            'logged_in_at'  => (int) $sessionAdmin['logged_in_at'],
            'last_activity' => $now,
        ]);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store');

        return $response;
    }
}
