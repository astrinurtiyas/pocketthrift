<?php

namespace App\Services;

use InvalidArgumentException;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap as MidtransSnap;
use Midtrans\Transaction as MidtransTransaction;
use RuntimeException;

/**
 * Thin wrapper around midtrans/midtrans-php so controllers, services, and tests
 * can build Snap payloads, verify notification signatures, and query transaction
 * status without coupling directly to static SDK calls.
 */
class MidtransService
{
    public const ITEM_NAME_MAX_LENGTH = 50;
    public const ITEM_ID_MAX_LENGTH   = 50;

    private string $serverKey;
    private string $clientKey;
    private bool $isProduction;

    public function __construct(
        ?string $serverKey = null,
        ?string $clientKey = null,
        ?bool $isProduction = null
    ) {
        $this->serverKey = trim((string) ($serverKey ?? env('MIDTRANS_SERVER_KEY', '')));
        $this->clientKey = trim((string) ($clientKey ?? env('MIDTRANS_CLIENT_KEY', '')));

        if ($isProduction !== null) {
            $this->isProduction = $isProduction;
        } else {
            $rawProd            = env('MIDTRANS_IS_PRODUCTION', false);
            $this->isProduction = filter_var($rawProd, FILTER_VALIDATE_BOOLEAN);
        }
    }

    public function isConfigured(): bool
    {
        return $this->serverKey !== '' && $this->clientKey !== '';
    }

    public function getClientKey(): string
    {
        return $this->clientKey;
    }

    public function isProduction(): bool
    {
        return $this->isProduction;
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Build the official Midtrans Snap /snap/v1/transactions payload from an order,
     * its order_items rows, and the authenticated user.
     *
     * @param array<string, mixed>       $order
     * @param list<array<string, mixed>> $orderItems
     * @param array<string, mixed>       $user
     *
     * @return array<string, mixed>
     */
    public function buildSnapPayload(array $order, array $orderItems, array $user, ?int $nowTimestamp = null): array
    {
        $orderNumber = trim((string) ($order['order_number'] ?? ''));
        if ($orderNumber === '') {
            throw new InvalidArgumentException('Order number is required to build a Midtrans Snap payload.');
        }

        $grossAmount = (int) ($order['total'] ?? 0);
        if ($grossAmount <= 0) {
            throw new InvalidArgumentException('Order total must be a positive integer Rupiah amount.');
        }

        $itemDetails = [];
        $runningSum  = 0;

        foreach ($orderItems as $index => $item) {
            $rawId   = (string) ($item['sku'] ?? ('ITEM-' . ($item['item_id'] ?? $item['id'] ?? ($index + 1))));
            $rawName = trim((string) ($item['item_name'] ?? $item['name'] ?? 'Preloved Item'));
            $price   = (int) ($item['price'] ?? 0);

            $itemDetails[] = [
                'id'       => mb_substr($rawId, 0, self::ITEM_ID_MAX_LENGTH),
                'price'    => $price,
                'quantity' => 1,
                'name'     => mb_substr($rawName !== '' ? $rawName : 'Preloved Item', 0, self::ITEM_NAME_MAX_LENGTH),
            ];
            $runningSum += $price;
        }

        // Always append one shipping fee line item
        $shippingFee   = (int) ($order['shipping_fee'] ?? 0);
        $itemDetails[] = [
            'id'       => 'SHIPPING',
            'price'    => $shippingFee,
            'quantity' => 1,
            'name'     => 'Flat Shipping Fee',
        ];
        $runningSum += $shippingFee;

        // If an order carries a discount, include a balancing line so sum(item_details) === gross_amount
        $discount = (int) ($order['discount'] ?? 0);
        if ($discount > 0) {
            $itemDetails[] = [
                'id'       => 'DISCOUNT',
                'price'    => -$discount,
                'quantity' => 1,
                'name'     => 'Order Discount',
            ];
            $runningSum -= $discount;
        }

        if ($runningSum !== $grossAmount) {
            throw new InvalidArgumentException(sprintf(
                'Midtrans item_details sum (%d) does not match order gross_amount (%d).',
                $runningSum,
                $grossAmount
            ));
        }

        $recipientName = trim((string) ($order['recipient_name'] ?? ''));
        $customerName  = $recipientName !== '' ? $recipientName : trim((string) ($user['name'] ?? 'PocketThrift Buyer'));
        $customerEmail = trim((string) ($user['email'] ?? ''));
        $rawPhone      = trim((string) ($order['recipient_phone'] ?? ''));
        $cleanPhone    = $this->sanitizePhone($rawPhone);

        $city     = trim((string) ($order['city'] ?? ''));
        $province = trim((string) ($order['province'] ?? ''));
        $cityLine = $province !== '' && $city !== '' ? ($city . ', ' . $province) : ($city !== '' ? $city : $province);

        $postalCode = mb_substr(
            preg_replace('/[^A-Za-z0-9\- ]/', '', (string) ($order['postal_code'] ?? '')) ?? '',
            0,
            10
        );

        $nowTs            = $nowTimestamp ?? time();
        $expiresTs        = ! empty($order['expires_at']) ? (int) strtotime((string) $order['expires_at']) : $nowTs;
        $remainingMinutes = max(1, (int) ceil(($expiresTs - $nowTs) / 60));

        return [
            'transaction_details' => [
                'order_id'     => mb_substr($orderNumber, 0, 50),
                'gross_amount' => $grossAmount,
            ],
            'item_details'     => $itemDetails,
            'customer_details' => [
                'first_name'       => mb_substr($customerName, 0, 255),
                'email'            => mb_substr($customerEmail, 0, 255),
                'phone'            => $cleanPhone,
                'shipping_address' => [
                    'first_name'   => mb_substr($customerName, 0, 255),
                    'phone'        => $cleanPhone,
                    'address'      => mb_substr(trim((string) ($order['address'] ?? '')), 0, 255),
                    'city'         => mb_substr($cityLine, 0, 255),
                    'postal_code'  => $postalCode,
                    'country_code' => 'IDN',
                ],
            ],
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O', $nowTs),
                'unit'       => 'minutes',
                'duration'   => $remainingMinutes,
            ],
        ];
    }

    /**
     * Create a Snap transaction via Midtrans API and return token + redirect_url.
     *
     * @param array<string, mixed>       $order
     * @param list<array<string, mixed>> $orderItems
     * @param array<string, mixed>       $user
     *
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(array $order, array $orderItems, array $user): array
    {
        $this->bootSdk();

        $payload  = $this->buildSnapPayload($order, $orderItems, $user);
        $response = MidtransSnap::createTransaction($payload);

        $token       = (string) ($response->token ?? '');
        $redirectUrl = (string) ($response->redirect_url ?? '');

        if ($token === '') {
            throw new RuntimeException('Midtrans Snap did not return a payment token.');
        }

        return [
            'token'        => $token,
            'redirect_url' => $redirectUrl,
        ];
    }

    /**
     * Query Midtrans Get Status API (/v2/{order_id}/status) and normalize to an array.
     *
     * @return array<string, mixed>
     */
    public function getStatus(string $orderNumber): array
    {
        $this->bootSdk();

        $response = MidtransTransaction::status($orderNumber);

        return $this->normalizeResponse($response);
    }

    /**
     * Verify Midtrans HTTP notification signature_key using raw string values:
     * SHA512(order_id + status_code + gross_amount + server_key) compared via hash_equals.
     *
     * @param array<string, mixed> $payload
     */
    public function verifySignature(array $payload): bool
    {
        if ($this->serverKey === '') {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! array_key_exists($field, $payload) || is_array($payload[$field]) || is_object($payload[$field]) || is_bool($payload[$field])) {
                return false;
            }
        }

        $orderId      = (string) $payload['order_id'];
        $statusCode   = (string) $payload['status_code'];
        $grossAmount  = (string) $payload['gross_amount'];
        $signatureKey = (string) $payload['signature_key'];

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        return hash_equals($expected, $signatureKey);
    }

    protected function bootSdk(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans gateway keys are not configured in .env.');
        }

        MidtransConfig::$serverKey    = $this->serverKey;
        MidtransConfig::$clientKey    = $this->clientKey;
        MidtransConfig::$isProduction = $this->isProduction;
        MidtransConfig::$isSanitized  = true;
        MidtransConfig::$is3ds        = true;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeResponse(mixed $response): array
    {
        if (is_array($response)) {
            return $response;
        }

        $encoded = json_encode($response);
        if ($encoded === false) {
            return [];
        }

        $decoded = json_decode($encoded, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function sanitizePhone(string $phone): string
    {
        $hasPlus = str_starts_with($phone, '+');
        $digits  = preg_replace('/[^\d\-\(\) ]/', '', $phone) ?? '';
        $clean   = ($hasPlus ? '+' : '') . ltrim($digits, '+');

        return mb_substr($clean, 0, 19);
    }
}
