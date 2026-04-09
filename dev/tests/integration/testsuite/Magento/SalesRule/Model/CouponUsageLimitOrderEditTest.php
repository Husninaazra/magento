<?php
/**
 * Copyright 2026 Adobe
 * All Rights Reserved.
 */
declare(strict_types=1);

namespace Magento\SalesRule\Model;

use Magento\Backend\Model\Session\Quote as SessionQuote;
use Magento\Framework\Registry;
use Magento\Sales\Model\AdminOrder\Create;
use Magento\Sales\Model\AdminOrder\EmailSender;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Integration test for cart price rule usage limit handling during admin order edit.
 *
 * @see https://github.com/magento/magento2/issues/40624
 * @magentoAppArea adminhtml
 * @magentoAppIsolation enabled
 * @magentoDbIsolation disabled
 */
class CouponUsageLimitOrderEditTest extends TestCase
{
    /**
     * @var \Magento\Framework\ObjectManagerInterface
     */
    private $objectManager;

    /**
     * @var Create
     */
    private $orderCreateModel;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $emailSenderMock = $this->createMock(EmailSender::class);
        $this->orderCreateModel = $this->objectManager->create(
            Create::class,
            ['emailSender' => $emailSenderMock]
        );
    }

    /**
     * Verify that a rule with usage limit is still applied when editing the order that used it.
     *
     * @magentoDataFixture Magento/SalesRule/_files/order_with_limited_coupon.php
     */
    public function testRuleWithUsageLimitIsPreservedWhenEditingOrder(): void
    {
        /** @var Order $order */
        $order = $this->objectManager->create(Order::class);
        $order->loadByIncrementId('test01');
        $this->assertNotEmpty($order->getId(), 'Order must exist');
        $this->assertNotEmpty($order->getAppliedRuleIds(), 'Order must have applied rules');
        $this->assertEquals('one_usage', $order->getCouponCode());

        $this->objectManager->get(Registry::class)->unregister('rule_data');
        $this->orderCreateModel->initFromOrder($order);

        $quote = $this->orderCreateModel->getQuote();

        $this->assertEquals(
            'one_usage',
            $quote->getCouponCode(),
            'Coupon code should be preserved on the new quote during order edit'
        );
        $this->assertNotEmpty(
            $quote->getAppliedRuleIds(),
            'Applied rule IDs should not be empty — the discount should be preserved during order edit'
        );
    }

    /**
     * Verify that original_order_applied_rule_ids is set on the quote during order edit.
     *
     * @magentoDataFixture Magento/SalesRule/_files/order_with_limited_coupon.php
     */
    public function testOriginalOrderRuleIdsAreSetOnQuoteDuringEdit(): void
    {
        /** @var Order $order */
        $order = $this->objectManager->create(Order::class);
        $order->loadByIncrementId('test01');

        $this->objectManager->get(Registry::class)->unregister('rule_data');
        $this->orderCreateModel->initFromOrder($order);

        $quote = $this->orderCreateModel->getQuote();

        $this->assertEquals(
            $order->getAppliedRuleIds(),
            $quote->getData('original_order_applied_rule_ids'),
            'Quote should carry the original order applied rule IDs for usage limit offset'
        );
    }
}
