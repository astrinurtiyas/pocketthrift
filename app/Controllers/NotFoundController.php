<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class NotFoundController extends BaseController
{
    public function index(): ResponseInterface
    {
        return $this->response
            ->setStatusCode(404)
            ->setBody(view('pages/not_found', [
                'title'           => '404 Page Not Found — PocketThrift Vault',
                'metaDescription' => 'The requested page or 1-of-1 piece could not be found in the PocketThrift archive.',
                'activeNav'       => '',
            ]));
    }
}
