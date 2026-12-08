<?php

namespace App\Filters;

use App\Models\UserModel;
use App\Services\GoogleAuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');

        if (! $user) {
            $uri      = $request->getUri();
            $path     = '/' . ltrim($uri->getPath(), '/');
            $query    = $uri->getQuery();
            $fullPath = $query !== '' ? ($path . '?' . $query) : $path;

            $safeRedirect = (new GoogleAuthService())->sanitizeRedirect($fullPath);

            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'ok'           => false,
                        'authRequired' => true,
                        'message'      => 'Silakan masuk dengan akun admin untuk melanjutkan.',
                        'loginUrl'     => site_url('auth/google?redirect=' . urlencode($safeRedirect)),
                        'csrf'         => csrf_hash(),
                    ]);
            }

            return redirect()->to('/')->with('open_login_modal', [
                'redirect' => $safeRedirect,
            ]);
        }

        if (($user['role'] ?? '') !== UserModel::ROLE_ADMIN) {
            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'ok'      => false,
                        'message' => 'Akses ditolak: khusus akun admin.',
                        'csrf'    => csrf_hash(),
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('pages/forbidden', [
                    'title'     => '403 Akses Ditolak — PocketThrift',
                    'activeNav' => '',
                ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
