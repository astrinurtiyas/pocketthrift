<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\PaymentNotificationModel;
use App\Services\MidtransService;
use App\Services\PaymentService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Public HTTP webhook endpoint for Midtrans payment notifications.
 * Exempted from global CSRF in app/Config/Filters.php; authenticated via SHA-512 signature_key.
 */
class PaymentNotificationController extends BaseController
{
    public function midtrans(): ResponseInterface
    {
        try {
            $rawBody = (string) $this->request->getBody();
            $payload = json_decode($rawBody, true);

            if (! is_array($payload)) {
                log_message('warning', 'Midtrans webhook received invalid JSON body.');

                return $this->response->setStatusCode(400)->setJSON([
                    'ok'      => false,
                    'message' => 'Invalid JSON payload.',
                ]);
            }

            /** @var MidtransService $midtrans */
            $midtrans    = service('midtrans');
            $orderNumber = trim((string) ($payload['order_id'] ?? ''));
            $txStatus    = strtolower(trim((string) ($payload['transaction_status'] ?? '')));

            if (! $midtrans->verifySignature($payload)) {
                $existingOrder = $orderNumber !== ''
                    ? model(OrderModel::class)->select('id')->where('order_number', $orderNumber)->first()
                    : null;

                $sanitized = PaymentService::sanitizePayloadForAudit($payload);
                $encoded   = json_encode($sanitized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                model(PaymentNotificationModel::class)->insert([
                    'order_id'           => $existingOrder ? (int) $existingOrder['id'] : null,
                    'order_number'       => mb_substr($orderNumber !== '' ? $orderNumber : 'UNKNOWN', 0, 30),
                    'transaction_status' => $txStatus !== '' ? mb_substr($txStatus, 0, 30) : null,
                    'signature_valid'    => 0,
                    'payload'            => $encoded !== false ? $encoded : '{}',
                    'created_at'         => date('Y-m-d H:i:s'),
                ]);

                log_message('warning', sprintf(
                    'Midtrans webhook rejected invalid signature for order_id=%s (tx_status=%s).',
                    $orderNumber !== '' ? $orderNumber : 'UNKNOWN',
                    $txStatus
                ));

                return $this->response->setStatusCode(403)->setJSON([
                    'ok'      => false,
                    'message' => 'Invalid signature.',
                ]);
            }

            $paymentService = new PaymentService(null, null, $midtrans);
            $result         = $paymentService->applyGatewayStatus($orderNumber, $payload, 'webhook', true);

            if (($result['action'] ?? '') === 'error') {
                return $this->response->setStatusCode(500)->setJSON([
                    'ok'      => false,
                    'message' => 'Internal error processing notification.',
                ]);
            }

            return $this->response->setStatusCode(200)->setJSON([
                'ok'     => true,
                'action' => $result['action'] ?? 'ok',
            ]);
        } catch (Throwable $e) {
            log_message('error', 'PaymentNotificationController::midtrans exception: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Server error.',
            ]);
        }
    }
}
