<?php

use App\Models\ItemModel;
use App\Models\OrderModel;
use CodeIgniter\Test\CIUnitTestCase;

final class ModelContractsTest extends CIUnitTestCase
{
    public function testOrderStatusLabelsMatchProductRules(): void
    {
        $this->assertSame('Menunggu Pembayaran', OrderModel::statusLabel(OrderModel::STATUS_AWAITING_PAYMENT));
        $this->assertSame('Pesanan Dibuat', OrderModel::statusLabel(OrderModel::STATUS_ORDER_CREATED));
        $this->assertSame('Dikirim', OrderModel::statusLabel(OrderModel::STATUS_SHIPPED));
        $this->assertSame('Selesai', OrderModel::statusLabel(OrderModel::STATUS_COMPLETED));
    }

    public function testItemConditionAndStyleLabels(): void
    {
        $this->assertSame('Pristine 9.5 / 10', ItemModel::conditionLabel(ItemModel::CONDITION_PRISTINE));
        $this->assertSame('Great 9 / 10', ItemModel::conditionLabel(ItemModel::CONDITION_GREAT));
        $this->assertSame('Distressed / Raw Aesthetic', ItemModel::conditionLabel(ItemModel::CONDITION_RAW));
        $this->assertSame('Sporty Casual', ItemModel::styleLabel(ItemModel::STYLE_SPORTY_CASUAL));
    }

    public function testAppTimezoneIsAsiaJakarta(): void
    {
        $config = config('App');
        $this->assertSame('Asia/Jakarta', $config->appTimezone);
    }
}
