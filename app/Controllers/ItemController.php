<?php

namespace App\Controllers;

use App\Models\ItemModel;
use App\Services\StockLockService;
use CodeIgniter\HTTP\ResponseInterface;

class ItemController extends BaseController
{
    public function show(string $slug): string|ResponseInterface
    {
        (new StockLockService())->releaseExpired();

        $itemModel = model(ItemModel::class);
        $item      = $itemModel->findBySlug($slug);

        if (! $item) {
            return $this->response
                ->setStatusCode(404)
                ->setBody(view('pages/not_found', [
                    'title'           => '404 Piece Not Found — PocketThrift Vault',
                    'metaDescription' => 'The requested 1-of-1 preloved piece could not be found in the PocketThrift archive.',
                    'activeNav'       => 'catalog',
                    'requestedSlug'   => $slug,
                ]));
        }

        $gallery      = $this->buildGallery($item);
        $stylingCards = $this->parseStylingTips($item['styling_tips'] ?? null);
        $relatedItems = $itemModel->getRecommendations($item, 4);

        return view('pages/item_detail', [
            'title'           => $item['name'] . ' — PocketThrift Curated 1-of-1 Vault',
            'metaDescription' => $item['description'] ?: ($item['name'] . ' — 1-of-1 preloved fashion piece on PocketThrift.'),
            'activeNav'       => 'catalog',
            'item'            => $item,
            'gallery'         => $gallery,
            'stylingCards'     => $stylingCards,
            'relatedItems'     => $relatedItems,
            'loginPreviewItem' => $item,
        ]);
    }

    /**
     * Assemble ordered gallery images from image_front, image_hover, and extra_images JSON.
     *
     * @return list<array{url: string, label: string}>
     */
    private function buildGallery(array $item): array
    {
        $gallery = [];
        $seen    = [];

        $candidates = [
            ['path' => $item['image_front'] ?? null, 'label' => '01 Front'],
            ['path' => $item['image_hover'] ?? null, 'label' => '02 Fit'],
        ];

        $extraRaw = $item['extra_images'] ?? null;
        if (is_string($extraRaw) && $extraRaw !== '') {
            $decoded = json_decode($extraRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $idx => $path) {
                    $candidates[] = [
                        'path'  => is_string($path) ? $path : null,
                        'label' => sprintf('%02d Detail', $idx + 3),
                    ];
                }
            }
        }

        foreach ($candidates as $candidate) {
            $path = trim((string) ($candidate['path'] ?? ''));
            if ($path === '' && ! empty($gallery)) {
                continue;
            }
            $url = item_image_url($path !== '' ? $path : null);
            if ($path !== '' && in_array($path, $seen, true) && count($gallery) > 0) {
                continue;
            }
            if ($path !== '') {
                $seen[] = $path;
            }
            $gallery[] = [
                'url'   => $url,
                'label' => $candidate['label'],
            ];
        }

        return $gallery;
    }

    /**
     * Parse newline-separated "Title :: tip text" lines into up to 3 styling cards.
     *
     * @return list<array{title: string, tip: string}>
     */
    private function parseStylingTips(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        $cards = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (str_contains($line, '::')) {
                [$title, $tip] = array_map('trim', explode('::', $line, 2));
                if ($tip === '') {
                    continue;
                }
                $cards[] = [
                    'title' => $title !== '' ? $title : 'Look ' . sprintf('%02d', count($cards) + 1),
                    'tip'   => $tip,
                ];
            } else {
                $cards[] = [
                    'title' => 'Look ' . sprintf('%02d', count($cards) + 1),
                    'tip'   => $line,
                ];
            }

            if (count($cards) >= 3) {
                break;
            }
        }

        return $cards;
    }
}
