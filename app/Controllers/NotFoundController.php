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
                'title'           => '404 Halaman Tidak Ditemukan — PocketThrift',
                'metaDescription' => 'Halaman atau koleksi 1-of-1 yang kamu cari tidak ditemukan di PocketThrift.',
                'activeNav'       => '',
            ]));
    }
}
