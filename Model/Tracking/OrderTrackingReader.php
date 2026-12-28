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

namespace Frenet\Shipping\Model\Tracking;

use Frenet\Shipping\Model\Carrier\Frenet;
use Magento\Framework\App\ResourceConnection;

/**
 * Finds the latest Frenet tracking code of several orders in one query, so order lists never query once per order.
 */
class OrderTrackingReader
{
    /**
     * @var string
     */
    private const CONNECTION = 'sales';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(
        private readonly ResourceConnection $resource
    ) {
    }

    /**
     * Returns the latest Frenet track of each order that has one, keyed by order ID.
     *
     * @param int[] $orderIds
     *
     * @return OrderTracking[]
     */
    public function getByOrderIds(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection(self::CONNECTION);
        $select = $connection->select()
            ->from(
                ['track' => $this->resource->getTableName('sales_shipment_track', self::CONNECTION)],
                ['order_id', 'track_number', 'tracking_url' => ShipmentTrackUrl::COLUMN]
            )
            ->where('track.order_id IN (?)', $orderIds)
            ->where('track.carrier_code = ?', Frenet::CARRIER_CODE)
            ->order('track.entity_id ASC');

        $trackings = [];
        foreach ($connection->fetchAll($select) as $row) {
            $url = $row['tracking_url'] ?? null;
            $trackings[(int) $row['order_id']] = new OrderTracking(
                (string) $row['track_number'],
                $url === null ? null : (string) $url
            );
        }

        return $trackings;
    }
}
