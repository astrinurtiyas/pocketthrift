<?php

namespace App\Filters;

use App\Services\GoogleAuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('user')) {
            return null;
        }

        $uri      = $request->getUri();
        $path     = '/' . ltrim($uri->getPath(), '/');
        $query    = $uri->getQuery();
        $fullPath = $query !== '' ? ($path . '?' . $query) : $path;

        $safeRedirect = (new GoogleAuthService())->sanitizeRedirect($fullPath);
        if (str_starts_with($safeRedirect, '/checkout')) {
            $safeRedirect = '/cart';
        }

        if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'ok'           => false,
                    'authRequired' => true,
                    'message'      => 'Silakan masuk dengan Google terlebih dahulu.',
                    'loginUrl'     => site_url('auth/google?redirect=' . urlencode($safeRedirect)),
                    'csrf'         => csrf_hash(),
                ]);
        }

        return redirect()->to('/')->with('open_login_modal', [
            'redirect' => $safeRedirect,
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
