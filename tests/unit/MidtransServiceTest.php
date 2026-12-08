<?php

use App\Models\OrderModel;
use App\Services\MidtransService;
use CodeIgniter\Test\CIUnitTestCase;

final class MidtransServiceTest extends CIUnitTestCase
{
    public function testIsConfiguredRequiresBothServerAndClientKeys(): void
    {
        $unconfigured = new MidtransService('', '', false);
        $this->assertFalse($unconfigured->isConfigured());

        $missingClient = new MidtransService('SB-Mid-server-test', '', false);
        $this->assertFalse($missingClient->isConfigured());

        $missingServer = new MidtransService('', 'SB-Mid-client-test', false);
        $this->assertFalse($missingServer->isConfigured());

        $configured = new MidtransService('SB-Mid-server-test', 'SB-Mid-client-test', false);
        $this->assertTrue($configured->isConfigured());
        $this->assertSame('SB-Mid-client-test', $configured->getClientKey());
        $this->assertFalse($configured->isProduction());
        $this->assertSame('https://app.sandbox.midtrans.com/snap/snap.js', $configured->snapJsUrl());

        $prod = new MidtransService('Mid-server-live', 'Mid-client-live', true);
        $this->assertTrue($prod->isProduction());
        $this->assertSame('https://app.midtrans.com/snap/snap.js', $prod->snapJsUrl());
    }

    public function testBuildSnapPayloadIncludesTruncatedItemsShippingCustomerAndRemainingExpiry(): void
    {
        $service = new MidtransService('SB-Mid-server-test', 'SB-Mid-client-test', false);

        $nowTs     = strtotime('2026-12-07 14:00:00');
        $expiresAt = '2026-12-07 14:11:20'; // 11m 20s remaining -> ceil = 12 minutes

        $longName = 'Vintage 1998 Oversized Heavyweight Distressed Washed Denim Trucker Jacket Size XL';
        $this->assertGreaterThan(50, mb_strlen($longName));

        $order = [
            'order_number'    => 'PKT-ORD-2026-0042',
            'subtotal'        => 340000,
            'shipping_fee'    => 18000,
            'discount'        => 0,
            'total'           => 358000,
            'recipient_name'  => 'Raka Pratama',
            'recipient_phone' => '+62 812-3456-7890',
            'address'         => 'Jl. Kemang Raya No. 88',
            'city'            => 'Jakarta Selatan',
            'province'        => 'DKI Jakarta',
            'postal_code'     => '12730',
            'expires_at'      => $expiresAt,
        ];

        $orderItems = [
            [
                'item_id'   => 10,
                'sku'       => 'PT-0010',
                'item_name' => $longName,
                'price'     => 215000,
            ],
            [
                'item_id'   => 11,
                'sku'       => 'PT-0011',
                'item_name' => 'Y2K Baby Tee',
                'price'     => 125000,
            ],
        ];

        $user = [
            'name'  => 'Raka Account',
            'email' => 'raka@example.com',
        ];

        $payload = $service->buildSnapPayload($order, $orderItems, $user, $nowTs);

        // transaction_details
        $this->assertSame('PKT-ORD-2026-0042', $payload['transaction_details']['order_id']);
        $this->assertSame(358000, $payload['transaction_details']['gross_amount']);

        // item_details: 2 items + 1 shipping line
        $this->assertCount(3, $payload['item_details']);
        $this->assertSame(50, mb_strlen($payload['item_details'][0]['name']));
        $this->assertSame(1, $payload['item_details'][0]['quantity']);
        $this->assertSame(215000, $payload['item_details'][0]['price']);
        $this->assertSame('SHIPPING', $payload['item_details'][2]['id']);
        $this->assertSame(18000, $payload['item_details'][2]['price']);
        $this->assertSame(1, $payload['item_details'][2]['quantity']);

        $sum = 0;
        foreach ($payload['item_details'] as $line) {
            $sum += $line['price'] * $line['quantity'];
        }
        $this->assertSame($payload['transaction_details']['gross_amount'], $sum);

        // customer_details & shipping_address
        $this->assertSame('Raka Pratama', $payload['customer_details']['first_name']);
        $this->assertSame('raka@example.com', $payload['customer_details']['email']);
        $this->assertSame('IDN', $payload['customer_details']['shipping_address']['country_code']);
        $this->assertSame('12730', $payload['customer_details']['shipping_address']['postal_code']);

        // expiry: remaining minutes
        $this->assertSame('minutes', $payload['expiry']['unit']);
        $this->assertSame(12, $payload['expiry']['duration']);
        $this->assertSame(date('Y-m-d H:i:s O', $nowTs), $payload['expiry']['start_time']);

        // Expiry clamps to minimum 1 minute when order is nearly/already expired
        $order['expires_at'] = '2026-12-07 13:55:00';
        $expiredPayload      = $service->buildSnapPayload($order, $orderItems, $user, $nowTs);
        $this->assertSame(1, $expiredPayload['expiry']['duration']);
    }

    public function testBuildSnapPayloadRejectsItemSumMismatch(): void
    {
        $service = new MidtransService('SB-Mid-server-test', 'SB-Mid-client-test', false);

        $this->expectException(\InvalidArgumentException::class);

        $service->buildSnapPayload(
            [
                'order_number' => 'PKT-ORD-2026-0099',
                'subtotal'     => 100000,
                'shipping_fee' => 18000,
                'discount'     => 0,
                'total'        => 999999, // mismatched total
                'expires_at'   => date('Y-m-d H:i:s', time() + 600),
            ],
            [
                ['item_id' => 1, 'item_name' => 'Tee', 'price' => 100000],
            ],
            ['name' => 'Tester', 'email' => 'tester@example.com']
        );
    }

    public function testVerifySignatureUsesRawStringSha512AndHashEquals(): void
    {
        $serverKey = 'SB-Mid-server-SecretKey123';
        $service   = new MidtransService($serverKey, 'SB-Mid-client-test', false);

        $orderId     = 'PKT-ORD-2026-0007';
        $statusCode  = '200';
        $grossAmount = '358000.00';
        $validSig    = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id'      => $orderId,
            'status_code'   => $statusCode,
            'gross_amount'  => $grossAmount,
            'signature_key' => $validSig,
        ];

        $this->assertTrue($service->verifySignature($payload));

        // Tampered gross_amount (even semantically equal integer without .00) MUST fail
        $tamperedFormat                 = $payload;
        $tamperedFormat['gross_amount'] = '358000';
        $this->assertFalse($service->verifySignature($tamperedFormat));

        // Tampered amount
        $tamperedAmount                 = $payload;
        $tamperedAmount['gross_amount'] = '100000.00';
        $this->assertFalse($service->verifySignature($tamperedAmount));

        // Wrong server key
        $otherService = new MidtransService('SB-Mid-server-WRONG', 'SB-Mid-client-test', false);
        $this->assertFalse($otherService->verifySignature($payload));

        // Missing or non-scalar field
        $missing = $payload;
        unset($missing['signature_key']);
        $this->assertFalse($service->verifySignature($missing));

        $arrayInject             = $payload;
        $arrayInject['order_id'] = ['PKT-ORD-2026-0007'];
        $this->assertFalse($service->verifySignature($arrayInject));
    }

    public function testOrderModelPaymentAndTransactionStatusLabels(): void
    {
        $this->assertSame('GoPay', OrderModel::paymentLabel('gopay'));
        $this->assertSame('QRIS', OrderModel::paymentLabel('qris'));
        $this->assertSame('Virtual Account / Transfer Bank', OrderModel::paymentLabel('bank_transfer'));
        $this->assertSame('Transfer Bank BCA (Manual)', OrderModel::paymentLabel(null, 'bca'));
        $this->assertSame('Midtrans Snap', OrderModel::paymentLabel(null, null));

        $this->assertSame('Lunas', OrderModel::transactionStatusLabel('settlement'));
        $this->assertSame('Menunggu Pembayaran', OrderModel::transactionStatusLabel('pending'));
        $this->assertSame('—', OrderModel::transactionStatusLabel(null));
    }
}
