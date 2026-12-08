<?php

namespace App\Services;

use App\Models\ItemModel;
use CodeIgniter\Session\Session;

class CartService
{
    private const SESSION_KEY = 'cart';

    private Session $session;
    private ItemModel $itemModel;

    public function __construct(?Session $session = null, ?ItemModel $itemModel = null)
    {
        $this->session   = $session ?? session();
        $this->itemModel = $itemModel ?? model(ItemModel::class);
    }

    /**
     * @return list<int>
     */
    public function getItemIds(): array
    {
        $raw = $this->session->get(self::SESSION_KEY);
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            static fn (int $id): bool => $id > 0
        )));
    }

    public function count(): int
    {
        return count($this->getItemIds());
    }

    /**
     * Add a 1-of-1 item to the session bag (does NOT reserve stock).
     *
     * @return array{ok: bool, message: string, count: int, alreadyInCart?: bool}
     */
    public function add(int $itemId): array
    {
        if ($itemId <= 0) {
            return [
                'ok'      => false,
                'message' => 'Item tidak valid.',
                'count'   => $this->count(),
            ];
        }

        $item = $this->itemModel->find($itemId);
        if (! $item) {
            return [
                'ok'      => false,
                'message' => 'Koleksi ini tidak ditemukan di katalog.',
                'count'   => $this->count(),
            ];
        }

        if ($item['status'] === ItemModel::STATUS_BOOKED) {
            return [
                'ok'      => false,
                'message' => 'Maaf, item 1-of-1 ini sedang dibooking dalam proses checkout pembeli lain.',
                'count'   => $this->count(),
            ];
        }

        if ($item['status'] === ItemModel::STATUS_SOLD) {
            return [
                'ok'      => false,
                'message' => 'Maaf, item 1-of-1 ini sudah terjual.',
                'count'   => $this->count(),
            ];
        }

        $ids = $this->getItemIds();
        if (in_array($itemId, $ids, true)) {
            return [
                'ok'            => true,
                'alreadyInCart' => true,
                'message'       => 'Item sudah ada di tasmu (maksimal 1 unit).',
                'count'         => count($ids),
            ];
        }

        $ids[] = $itemId;
        $this->session->set(self::SESSION_KEY, $ids);

        return [
            'ok'            => true,
            'alreadyInCart' => false,
            'message'       => 'Berhasil masuk tas! Ingat: masuk tas belum mengunci stok.',
            'count'         => count($ids),
        ];
    }

    /**
     * @return array{ok: bool, message: string, count: int}
     */
    public function remove(int $itemId): array
    {
        $ids = array_values(array_filter(
            $this->getItemIds(),
            static fn (int $id): bool => $id !== $itemId
        ));

        $this->session->set(self::SESSION_KEY, $ids);

        return [
            'ok'      => true,
            'message' => 'Item dihapus dari tas.',
            'count'   => count($ids),
        ];
    }

    public function clear(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }

    /**
     * Load live DB records for bag items, splitting available vs newly-unavailable items.
     *
     * @return array{
     *   availableItems: list<array>,
     *   unavailableItems: list<array>,
     *   subtotal: int,
     *   shippingFee: int,
     *   total: int
     * }
     */
    public function getBagSummary(): array
    {
        $ids = $this->getItemIds();
        if ($ids === []) {
            return [
                'availableItems'   => [],
                'unavailableItems' => [],
                'subtotal'         => 0,
                'shippingFee'      => 0,
                'total'            => 0,
            ];
        }

        $rows = $this->itemModel
            ->select('items.*, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = items.category_id', 'left')
            ->whereIn('items.id', $ids)
            ->findAll();

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $availableItems   = [];
        $unavailableItems = [];
        $subtotal         = 0;

        foreach ($ids as $id) {
            if (! isset($byId[$id])) {
                continue;
            }
            $item = $byId[$id];
            if ($item['status'] === ItemModel::STATUS_AVAILABLE) {
                $availableItems[] = $item;
                $subtotal        += (int) $item['price'];
            } else {
                $unavailableItems[] = $item;
            }
        }

        $shippingFee = $availableItems !== [] ? (int) (env('SHIPPING_FLAT_FEE') ?: 18000) : 0;

        return [
            'availableItems'   => $availableItems,
            'unavailableItems' => $unavailableItems,
            'subtotal'         => $subtotal,
            'shippingFee'      => $shippingFee,
            'total'            => $subtotal + $shippingFee,
        ];
    }
}
