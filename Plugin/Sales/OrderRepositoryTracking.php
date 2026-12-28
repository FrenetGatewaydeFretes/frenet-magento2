<?php
/**
 * Frenet_Shipping
 *
 * @vendor    Frenet
 * @package   Shipping
 *
 * @copyright © 2026 Diego M. Miyabara. All rights reserved.
 * @author    Diego M. Miyabara <diego.miyabara@frenet.com.br>
 */

declare(strict_types=1);

namespace Frenet\Shipping\Plugin\Sales;

use Frenet\Shipping\Model\Tracking\OrderTrackingReader;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Adds the Frenet tracking code and URL to the orders of the REST and SOAP APIs, so ERPs read them from the order.
 */
class OrderRepositoryTracking
{
    /**
     * @param OrderTrackingReader $reader
     * @param OrderExtensionFactory $extensionFactory
     */
    public function __construct(
        private readonly OrderTrackingReader $reader,
        private readonly OrderExtensionFactory $extensionFactory
    ) {
    }

    /**
     * Fills the Frenet tracking attributes of the loaded order.
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $result
     *
     * @return OrderInterface
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $result): OrderInterface
    {
        $this->fill([$result]);

        return $result;
    }

    /**
     * Fills the Frenet tracking attributes of every order in the list with a single query.
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     *
     * @return OrderSearchResultInterface
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $result
    ): OrderSearchResultInterface {
        $this->fill($result->getItems());

        return $result;
    }

    /**
     * Sets the tracking code and URL on the orders that have a Frenet track.
     *
     * @param OrderInterface[] $orders
     *
     * @return void
     */
    private function fill(array $orders): void
    {
        $orderIds = [];
        foreach ($orders as $order) {
            if ((int) $order->getEntityId() > 0) {
                $orderIds[] = (int) $order->getEntityId();
            }
        }

        $trackings = $this->reader->getByOrderIds($orderIds);
        foreach ($orders as $order) {
            $tracking = $trackings[(int) $order->getEntityId()] ?? null;
            if ($tracking === null) {
                continue;
            }

            $extension = $order->getExtensionAttributes() ?? $this->extensionFactory->create();
            $extension->setFrenetTrackingCode($tracking->code);
            if ($tracking->url !== null) {
                $extension->setFrenetTrackingUrl($tracking->url);
            }
            $order->setExtensionAttributes($extension);
        }
    }
}
